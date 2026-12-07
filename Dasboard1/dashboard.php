<?php
require_once __DIR__ . '/../koneksi.php';

/* =========================================
   API DATA DAN PROSES NOMOR ANTREAN
   ========================================= */

if (isset($_GET['aksi']) && $_GET['aksi'] === 'antrian') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $tanggal = date('Y-m-d');

        // Jika ada perintah dari tombol dashboard
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tindakan = $_POST['tindakan'] ?? '';

            mysqli_begin_transaction($conn);

            // Ambil antrean yang sedang dipanggil
            $queryAktif = mysqli_query(
                $conn,
                "SELECT id_antrean, nomor_antrian
                 FROM antrean
                 WHERE tanggal_antre = CURDATE()
                 AND status = 'dipanggil'
                 LIMIT 1
                 FOR UPDATE"
            );

            $aktif = mysqli_fetch_assoc($queryAktif);

            if ($tindakan === 'panggil') {

                if ($aktif) {
                    throw new Exception('Masih ada antrean yang sedang dipanggil.');
                }

            } elseif ($tindakan === 'selesai' || $tindakan === 'lewati') {

                if (!$aktif) {
                    throw new Exception('Tidak ada antrean yang sedang dipanggil.');
                }

                $statusBaru = $tindakan === 'selesai'
                    ? 'selesai'
                    : 'tidak_hadir';

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE antrean
                     SET status = ?
                     WHERE id_antrean = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "si",
                    $statusBaru,
                    $aktif['id_antrean']
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

            } else {
                throw new Exception('Perintah antrean tidak valid.');
            }

            // Panggil antrean berikutnya jika belum ada yang aktif
            $queryAktif = mysqli_query(
                $conn,
                "SELECT id_antrean
                 FROM antrean
                 WHERE tanggal_antre = CURDATE()
                 AND status = 'dipanggil'
                 LIMIT 1
                 FOR UPDATE"
            );

            $aktif = mysqli_fetch_assoc($queryAktif);

            if (!$aktif) {
                $queryBerikutnya = mysqli_query(
                    $conn,
                    "SELECT id_antrean
                     FROM antrean
                     WHERE tanggal_antre = CURDATE()
                     AND status = 'menunggu'
                     ORDER BY urutan ASC
                     LIMIT 1
                     FOR UPDATE"
                );

                $berikutnya = mysqli_fetch_assoc($queryBerikutnya);

                if ($berikutnya) {
                    $id = (int) $berikutnya['id_antrean'];

                    mysqli_query(
                        $conn,
                        "UPDATE antrean
                         SET status = 'dipanggil'
                         WHERE id_antrean = $id"
                    );
                }
            }

            mysqli_commit($conn);
        }

        // Ambil seluruh antrean hari ini
        $result = mysqli_query(
            $conn,
            "SELECT id_antrean, nomor_antrian, nama, status
             FROM antrean
             WHERE tanggal_antre = CURDATE()
             ORDER BY urutan ASC"
        );

        $data = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = [
                'id' => $row['id_antrean'],
                'nomor' => $row['nomor_antrian'],
                'nama' => $row['nama'],
                'status' => $row['status']
            ];
        }

        echo json_encode([
            'success' => true,
            'data' => $data
        ]);

    } catch (Throwable $e) {
        if (isset($conn) && mysqli_errno($conn) !== 0) {
            mysqli_rollback($conn);
        }

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }

    exit;
}

/* =========================================
   API DATA PENDAFTARAN (LIST, UBAH, HAPUS)
   Satu baris antrean = satu pendaftaran (tabel antrean)
   ========================================= */

if (isset($_GET['aksi']) && $_GET['aksi'] === 'pendaftaran') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $peta = [
            'Menunggu Verifikasi' => 'menunggu',
            'Disetujui' => 'disetujui',
            'Ditolak' => 'ditolak'
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tindakan = $_POST['tindakan'] ?? '';
            $id = (int) ($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception('ID pendaftaran tidak valid.');
            }

            if ($tindakan === 'ubah') {
                $nama = trim($_POST['nama'] ?? '');
                $status = $peta[$_POST['status'] ?? ''] ?? null;
                $keterangan = trim($_POST['keterangan'] ?? '');

                if ($nama === '') {
                    throw new Exception('Nama pemohon wajib diisi.');
                }

                if ($status === null) {
                    throw new Exception('Status tidak valid.');
                }

                // Keterangan hanya dipakai untuk alasan penolakan
                if ($status !== 'ditolak') {
                    $keterangan = '';
                }

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE antrean
                     SET nama = ?,
                         status_verifikasi = ?,
                         keterangan = NULLIF(?, ''),
                         tanggal_verifikasi = IF(? = 'menunggu', NULL, NOW())
                     WHERE id_antrean = ?"
                );

                if (!$stmt) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_bind_param($stmt, "ssssi", $nama, $status, $keterangan, $status, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

            } elseif ($tindakan === 'hapus') {
                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM antrean WHERE id_antrean = ?"
                );

                if (!$stmt) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

            } else {
                throw new Exception('Perintah pendaftaran tidak valid.');
            }
        }

        $hasil = mysqli_query(
            $conn,
            "SELECT a.id_antrean AS id,
                    a.nomor_antrian AS antri,
                    a.nama,
                    l.nama_layanan AS layanan,
                    a.tanggal_antre AS tanggal,
                    a.status_verifikasi AS status,
                    a.keterangan
             FROM antrean a
             LEFT JOIN layanan l ON a.id_layanan = l.id_layanan
             ORDER BY a.tanggal_antre DESC, a.urutan DESC"
        );

        if (!$hasil) {
            throw new Exception(mysqli_error($conn));
        }

        $hariIni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT CURDATE() AS t"))['t'];
        $label = [
            'menunggu' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak'
        ];
        $data = [];

        while ($r = mysqli_fetch_assoc($hasil)) {
            $status = $label[$r['status']] ?? 'Menunggu Verifikasi';

            // Menunggu verifikasi yang tanggal antreannya sudah lewat dianggap ditolak
            $lewat = $r['status'] === 'menunggu' && $r['tanggal'] < $hariIni;

            if ($lewat) {
                $status = 'Ditolak';
            }

            $data[] = [
                'id' => (int) $r['id'],
                'kode' => $r['antri'],
                'nama' => $r['nama'],
                'layanan' => $r['layanan'],
                'tanggal' => $r['tanggal'],
                'status' => $status,
                'keterangan' => $r['keterangan'],
                'lewat' => $lewat
            ];
        }

        echo json_encode([
            'success' => true,
            'data' => $data
        ]);

    } catch (Throwable $e) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }

    exit;
}

/* =========================================
   API DATA DASHBOARD
   ========================================= */

if (isset($_GET['aksi']) && $_GET['aksi'] === 'dashboard') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $ambil = function ($sql) use ($conn) {
            $hasil = mysqli_query($conn, $sql);
            if (!$hasil) {
                throw new Exception(mysqli_error($conn));
            }
            return mysqli_fetch_all($hasil, MYSQLI_ASSOC);
        };

        // Jumlah pendaftaran per tanggal antrean dan per status verifikasi
        $baris = $ambil(
            "SELECT tanggal_antre AS tanggal,
                    status_verifikasi AS status,
                    COUNT(*) AS jumlah
             FROM antrean
             GROUP BY tanggal_antre, status_verifikasi"
        );

        // Antrean hari ini
        $antrian = ['dipanggil' => null, 'menunggu' => 0, 'selesai' => 0, 'total' => 0];

        foreach ($ambil(
            "SELECT nomor_antrian, status FROM antrean
             WHERE tanggal_antre = CURDATE()"
        ) as $a) {
            $antrian['total']++;
            if ($a['status'] === 'dipanggil') {
                $antrian['dipanggil'] = $a['nomor_antrian'];
            } elseif ($a['status'] === 'menunggu') {
                $antrian['menunggu']++;
            } elseif ($a['status'] === 'selesai') {
                $antrian['selesai']++;
            }
        }

        echo json_encode([
            'success' => true,
            'hari_ini' => $ambil("SELECT CURDATE() AS t")[0]['t'],
            'pendaftaran' => $baris,
            'antrian' => $antrian
        ]);

    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

    exit;
}

/* =========================================
   API DATA LAPORAN
   ========================================= */

if (isset($_GET['aksi']) && $_GET['aksi'] === 'laporan') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        // Daftar tahun yang tersedia
        $queryTahun = mysqli_query(
            $conn,
            "SELECT DISTINCT YEAR(tanggal) AS tahun
             FROM antrean
             ORDER BY tahun DESC"
        );

        $daftarTahun = [];

        while ($row = mysqli_fetch_assoc($queryTahun)) {
            $daftarTahun[] = $row['tahun'];
        }

        $bulan = trim($_GET['bulan'] ?? '');
        $tahun = trim($_GET['tahun'] ?? '');
        $cari = trim($_GET['cari'] ?? '');

        $sql = "SELECT
                    a.nomor_antrian,
                    a.nama,
                    l.nama_layanan,
                    DATE(a.tanggal) AS tanggal
                FROM antrean a
                INNER JOIN layanan l
                    ON a.id_layanan = l.id_layanan
                WHERE 1=1";

        $types = "";
        $params = [];

        // Filter bulan dan tahun sebagai satu periode
        if (
            preg_match('/^(0[1-9]|1[0-2])$/', $bulan) &&
            preg_match('/^\d{4}$/', $tahun)
        ) {
            $sql .= " AND MONTH(a.tanggal) = ?
                      AND YEAR(a.tanggal) = ?";

            $types .= "si";
            $params[] = $bulan;
            $params[] = (int)$tahun;
        }

        // Pencarian nama atau nomor antrean
        if ($cari !== '') {
            $sql .= " AND (
                        a.nama LIKE ?
                        OR a.nomor_antrian LIKE ?
                      )";

            $types .= "ss";
            $keyword = "%" . $cari . "%";
            $params[] = $keyword;
            $params[] = $keyword;
        }

        $sql .= " ORDER BY a.tanggal DESC";

        $stmt = mysqli_prepare($conn, $sql);

        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $laporan = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $laporan[] = [
                'nomor' => $row['nomor_antrian'],
                'nama' => $row['nama'],
                'layanan' => $row['nama_layanan'],
                'tanggal' => $row['tanggal']
            ];
        }

        mysqli_stmt_close($stmt);

        echo json_encode([
            'success' => true,
            'tahun' => $daftarTahun,
            'data' => $laporan
        ]);

    } catch (Throwable $e) {
    mysqli_rollback($conn);

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

    exit;
}
?>


<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1, viewport-fit=cover"
    />
    <title>Pelayanan Jasa — KSOP Kelas III Tanjung Wangi</title>
    <link
      rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    />
    <link rel="stylesheet" href="dashboard.css" />
  </head>
  <body>
    <aside id="side">
      <div class="brand">
        <div class="logo">
          <svg
            width="26"
            height="26"
            viewBox="0 0 24 24"
            fill="none"
            stroke="#fff"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <circle cx="12" cy="5" r="2" />
            <path d="M12 7v14M8 12h8M5 15c0 3 3 6 7 6s7-3 7-6" />
          </svg>
        </div>
        <div>
          <b>Pelayanan Jasa</b><small>KSOP Kelas III Tanjung Wangi</small>
        </div>
      </div>
      <nav id="nav">
        <a href="#dashboard"
          ><svg viewBox="0 0 24 24">
            <path d="M3 11l9-8 9 8" />
            <path d="M5 10v10h14V10" />
            <path d="M10 20v-6h4v6" /></svg
          >Dashboard</a
        >
        <a href="#pendaftaran"
          ><svg viewBox="0 0 24 24">
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6" />
            <circle cx="17.5" cy="9" r="2.5" />
            <path d="M17 14c2.5 0 4.5 1.8 4.5 4.5" /></svg
          >Data Pendaftaran</a
        >
        <a href="#antrian"
          ><svg viewBox="0 0 24 24">
            <path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4z" />
            <path d="M14 7v10" stroke-dasharray="2 3" /></svg
          >Nomor Antrian</a
        >
        <a href="#laporan"
          ><svg viewBox="0 0 24 24">
            <path d="M4 20V4M4 20h16M8 16v-5M13 16V8M18 16v-3" /></svg
          >Laporan</a
        >
        <a href="#admin"
          ><svg viewBox="0 0 24 24">
            <path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z" />
            <path d="M9 12l2 2 4-4" /></svg
          >Kelola Admin</a
        >
      </nav>
      <button class="out" id="out">
        <svg viewBox="0 0 24 24">
          <path
            d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4M16 8l4 4-4 4M20 12H9"
          /></svg
        >Keluar
      </button>
    </aside>
    <main>
      <div class="top">
        <button class="ib" id="ham" aria-label="Buka atau tutup menu">
          <svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
        </button>
        <div class="tr">
          <button class="ib" id="bell" aria-label="Notifikasi">
            <svg viewBox="0 0 24 24">
              <path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15zM10 21h4" /></svg
            ><i></i>
          </button>
          <div class="um" id="um">
            <button
              class="who"
              id="who"
              aria-haspopup="menu"
              aria-expanded="false"
            >
              <span class="av">AK</span>Admin KSOP<svg
                class="chev"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path d="M6 9l6 6 6-6" />
              </svg>
            </button>
            <div class="menu" id="menu" role="menu">
              <button role="menuitem" id="mp">
                <svg viewBox="0 0 24 24">
                  <circle cx="12" cy="8" r="4" />
                  <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7" /></svg
                >Profil Admin
              </button>
              <a role="menuitem" href="#admin" id="mk"
                ><svg viewBox="0 0 24 24">
                  <path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z" />
                  <path d="M9 12l2 2 4-4" /></svg
                >Kelola Admin</a
              >
            </div>
          </div>
        </div>
      </div>
      <div id="view"></div>
    </main>
    <dialog id="dlg"></dialog>
    <div class="toast" id="toast" role="status"></div>
    <script>
      var $ = function (s) {
        return document.querySelector(s);
      };
      var esc = function (s) {
        return String(s).replace(/[&<>"]/g, function (c) {
          return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c];
        });
      };
      var LAY = [
        "Pengesahan Kapal",
        "Surat Persetujuan Berlayar",
        "Sertifikat Keselamatan",
        "Pas Perairan",
        "Izin Olah Gerak",
      ];
      var NAMA = [
        "Budi Santoso",
        "Sari Wulandari",
        "Hadi Prakoso",
        "Rina Maharani",
        "Agus Salim",
        "Dewi Lestari",
        "Eko Prasetyo",
        "Fitri Handayani",
        "Joko Susilo",
        "Lia Anggraini",
        "Made Wirawan",
        "Nur Hidayat",
        "Putri Ayu",
        "Rudi Hartono",
        "Siti Aminah",
        "Toni Kurniawan",
        "Umar Fauzi",
        "Vina Oktavia",
        "Wahyu Nugroho",
        "Yanti Rahayu",
      ];
      var MON = [
        "Jan",
        "Feb",
        "Mar",
        "Apr",
        "Mei",
        "Jun",
        "Jul",
        "Agu",
        "Sep",
        "Okt",
        "Nov",
        "Des",
      ];
      var BLN = [
        "Januari",
        "Februari",
        "Maret",
        "April",
        "Mei",
        "Juni",
        "Juli",
        "Agustus",
        "September",
        "Oktober",
        "November",
        "Desember",
      ];
      var HARI = [
        "Minggu",
        "Senin",
        "Selasa",
        "Rabu",
        "Kamis",
        "Jumat",
        "Sabtu",
      ];
      var S,
        timers = [];
      function seed() {
        var reg = [],
          i,
          st;
        for (i = 0; i < 20; i++) {
          st = i % 5 == 3 ? "Ditolak" : "Disetujui";
          reg.push({
            id: "PD-" + ("000" + (i + 1)).slice(-4),
            nama: NAMA[i],
            layanan: LAY[i % 5],
            tgl:
              "2026-" +
              ("0" + (7 + Math.floor(i / 4))).slice(-2) +
              "-" +
              ("0" + (3 + (i % 4) * 6)).slice(-2),
            status: st,
          });
        }
        var que = [];
        for (i = 0; i < 17; i++)
          que.push({
            no: "A-" + ("00" + (i + 1)).slice(-3),
            nama: NAMA[(i + 5) % 20],
            status: i < 11 ? "Selesai" : i == 11 ? "Dilayani" : "Menunggu",
          });
        return {
          reg: reg,
          que: que,
          adm: [
            {
              id: 1,
              nama: "Admin KSOP",
              user: "admin",
              role: "Super Admin",
              aktif: true,
            },
            {
              id: 2,
              nama: "Petugas Loket 1",
              user: "loket1",
              role: "Petugas",
              aktif: true,
            },
            {
              id: 3,
              nama: "Petugas Loket 2",
              user: "loket2",
              role: "Petugas",
              aktif: false,
            },
          ],
        };
      }
      try {
        S = JSON.parse(localStorage.getItem("pj-ksop-2"));
      } catch (e) {
        S = null;
      }
      if (!S || !S.reg) S = seed();
      function save() {
        try {
          localStorage.setItem("pj-ksop-2", JSON.stringify(S));
        } catch (e) {}
      }
      /* Antrian direset tiap hari: nomor kemarin dipindah ke arsip, nomor hari ini mulai lagi dari A-001 */
      function roll() {
        var t = today();
        S.qold = S.qold || [];
        var keep = [];
        S.que.forEach(function (q) {
          if (!q.tgl) q.tgl = t;
          (q.tgl == t ? keep : S.qold).push(q);
        });
        if (keep.length != S.que.length) save();
        S.que = keep;
      }
      roll();
      setInterval(function () {
        var n = S.que.length;
        roll();
        if (S.que.length != n && !$("#dlg").open) route();
      }, 60000);
      /* Halaman: 10 data per halaman */
      var pg = { reg: 1, que: 1 };
      function pager(k, total) {
        var pages = Math.max(1, Math.ceil(total / 10));
        if (pg[k] > pages) pg[k] = pages;
        var p = pg[k],
          last = 0,
          h =
            '<div class="pgr"><span>Menampilkan ' +
            (total ? (p - 1) * 10 + 1 : 0) +
            "–" +
            Math.min(p * 10, total) +
            " dari " +
            total +
            '</span><div><button class="btn g s" data-p="' +
            (p - 1) +
            '"' +
            (p < 2 ? " disabled" : "") +
            ">Sebelumnya</button>";
        for (var i = 1; i <= pages; i++) {
          if (i == 1 || i == pages || Math.abs(i - p) <= 1) {
            if (i - last > 1) h += '<span style="padding:6px 4px">…</span>';
            h +=
              '<button class="btn s pb' +
              (i == p ? "" : " g") +
              '" data-p="' +
              i +
              '">' +
              i +
              "</button>";
            last = i;
          }
        }
        return (
          h +
          '<button class="btn g s" data-p="' +
          (p + 1) +
          '"' +
          (p >= pages ? " disabled" : "") +
          ">Berikutnya</button></div></div>"
        );
      }
      function pgBind(k, fn) {
        $("#view")
          .querySelectorAll("[data-p]")
          .forEach(function (b) {
            b.onclick = function () {
              pg[k] = +b.dataset.p;
              fn();
            };
          });
      }
      function toast(t) {
        var e = $("#toast");
        e.textContent = t;
        e.classList.add("on");
        clearTimeout(toast.t);
        toast.t = setTimeout(function () {
          e.classList.remove("on");
        }, 2400);
      }
      function today() {
        var d = new Date();
        return (
          d.getFullYear() +
          "-" +
          ("0" + (d.getMonth() + 1)).slice(-2) +
          "-" +
          ("0" + d.getDate()).slice(-2)
        );
      }
      function fmt(t) {
        var p = t.split("-");
        return +p[2] + " " + MON[+p[1] - 1] + " " + p[0];
      }
      function tag(s) {
        return '<span class="tag t-' + String(s).split(" ")[0] + '">' + s + "</span>";
      }
      function modal(title, body, onSave, okText) {
        var d = $("#dlg");
        d.innerHTML =
          "<h2>" +
          title +
          "</h2><div>" +
          body +
          '</div><div class="act"><button class="btn g" id="mc">Batal</button><button class="btn" id="ms">' +
          (okText || "Simpan") +
          "</button></div>";
        $("#mc").onclick = function () {
          d.close();
        };
        $("#ms").onclick = function () {
          if (onSave() !== false) d.close();
        };
        d.showModal();
        var f = d.querySelector("input");
        if (f) f.focus();
      }
      function nextNo() {
        roll();
        var n = 0;
        S.que.forEach(function (q) {
          n = Math.max(n, +q.no.slice(2));
        });
        return "A-" + ("00" + (n + 1)).slice(-3);
      }
      function cur() {
        return S.que.filter(function (q) {
          return q.status == "Dilayani";
        })[0];
      }
      function cu(el) {
        var to = +el.dataset.to,
          t0 = null;
        function f(t) {
          if (!t0) t0 = t;
          var p = Math.min((t - t0) / 1000, 1);
          el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3)));
          if (p < 1) requestAnimationFrame(f);
        }
        requestAnimationFrame(f);
      }
      function rows() {
        $("#view")
          .querySelectorAll("tbody tr")
          .forEach(function (r, i) {
            r.style.setProperty("--i", Math.min(i, 14));
          });
      }

      /* Menunggu verifikasi yang sudah lewat harinya dihitung ditolak */
      function statusEfektif(r, hariIni) {
        var st = String(r.status || "menunggu verifikasi").toLowerCase();
        if (st.indexOf("unggu") > -1 && String(r.tanggal) < hariIni) {
          return "ditolak";
        }
        return st;
      }

      /* ===== Dashboard ===== */
      async function vDash() {
        $("#view").innerHTML = '<p class="sub">Memuat data dashboard...</p>';
        var db;
        try {
          var res = await fetch("dashboard.php?aksi=dashboard");
          db = await res.json();
          if (!db.success) throw new Error(db.message);
        } catch (error) {
          if (V[location.hash.slice(1)] && location.hash !== "#dashboard") return;
          $("#view").innerHTML =
            '<h1>Dashboard</h1><div class="card"><div class="empty">Gagal memuat data: ' +
            esc(error.message) +
            "</div></div>";
          return;
        }
        // kalau sudah pindah menu saat menunggu, jangan timpa halamannya
        if (V[location.hash.slice(1)] && location.hash !== "#dashboard") return;
        timers.forEach(clearInterval);
        timers = [];

        var h = new Date().getHours(),
          g =
            h < 11
              ? "Selamat pagi"
              : h < 15
                ? "Selamat siang"
                : h < 19
                  ? "Selamat sore"
                  : "Selamat malam";
        var hariIni = db.hari_ini,
          ym = hariIni.slice(0, 7);
        // jumlah pendaftaran menurut status dan awalan tanggal (hari atau bulan)
        var hitung = function (kata, periode) {
          return db.pendaftaran.reduce(function (n, r) {
            var cocok =
              (!kata || statusEfektif(r, hariIni).indexOf(kata) > -1) &&
              String(r.tanggal).indexOf(periode) === 0;
            return cocok ? n + Number(r.jumlah) : n;
          }, 0);
        };
        var KATA = { Menunggu: "unggu", Disetujui: "setuju", Ditolak: "tolak" };
        var tot = hitung("", hariIni);
        // angka kotak: hari ini
        var c = function (s) {
          return hitung(KATA[s], hariIni);
        };
        // label kecil: bulan berjalan
        var m = function (s) {
          return hitung(s ? KATA[s] : "", ym);
        };
        var cards = [
          [
            "s1",
            "Pendaftaran Hari Ini",
            tot,
            m(),
            '<path d="M3 20c0-3.5 3-6 6-6s6 2.5 6 6"/><circle cx="9" cy="8" r="3.5"/><circle cx="17.5" cy="9" r="2.5"/><path d="M17 14c2.5 0 4.5 1.8 4.5 4.5"/>',
          ],
          [
            "s2",
            "Menunggu Verifikasi",
            c("Menunggu"),
            m("Menunggu"),
            '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
          ],
          [
            "s3",
            "Disetujui",
            c("Disetujui"),
            m("Disetujui"),
            '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
          ],
          [
            "s4",
            "Ditolak",
            c("Ditolak"),
            m("Ditolak"),
            '<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>',
          ],
        ];
        var q = db.antrian.dipanggil ? { no: esc(db.antrian.dipanggil) } : null,
          wait = db.antrian.menunggu,
          done = db.antrian.selesai;
        var wave =
          "M0 150 q26 -16 52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 t52 0 V220 H0Z";
        var out =
          '<div class="hero"><h2><span id="ty"></span><i class="caret"></i></h2><p id="clk"></p><span class="pill">Antrian berjalan: <b id="pq">' +
          (q ? q.no : "—") +
          "</b></span>" +
          '<svg class="scene" viewBox="0 0 440 200" preserveAspectRatio="xMaxYMax meet" aria-hidden="true">' +
          '<circle class="halo" cx="370" cy="50" r="22" fill="#e2b04a"/><circle class="sun" cx="370" cy="50" r="22" fill="#e2b04a"/><circle cx="240" cy="62" r="8" fill="#6a75d6"/><circle cx="300" cy="26" r="1.6" fill="#fff" class="st"/><circle cx="200" cy="20" r="1.4" fill="#fff" class="st"/><circle cx="412" cy="92" r="1.4" fill="#fff" class="st"/><circle cx="110" cy="58" r="1.5" fill="#fff" class="st"/><circle cx="330" cy="84" r="1.2" fill="#fff" class="st"/><ellipse cx="300" cy="72" rx="34" ry="6" fill="#fff" opacity=".09"/><ellipse cx="322" cy="66" rx="20" ry="5" fill="#fff" opacity=".09"/><g transform="translate(168,98)"><circle cx="8" cy="6" r="12" fill="#f9c779" opacity=".28"/><path d="M0 52L4 10H12L16 52Z" fill="#e9ebff"/><rect x="3" y="22" width="10" height="7" fill="#e03e3e"/><rect x="2" y="36" width="12" height="7" fill="#e03e3e"/><rect x="2" y="3" width="12" height="7" rx="1" fill="#f9c779"/></g>' +
          '<g class="birds"><g class="bird" transform="translate(150,34)"><path d="M0 6q8-9 16 0q8-9 16 0" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/></g></g>' +
          '<g transform="translate(278,112)"><g class="ship"><circle class="smoke" cx="7" cy="-28" r="5" fill="#fff"/><circle class="smoke s2" cx="7" cy="-28" r="5" fill="#fff"/>' +
          '<rect x="2" y="-24" width="11" height="13" rx="2" fill="#e03e3e"/><rect x="-6" y="-12" width="34" height="13" rx="3" fill="#fff"/><rect x="-24" y="0" width="58" height="19" rx="3" fill="#fff"/>' +
          '<g fill="#3a46d1"><rect x="-17" y="6" width="7" height="5" rx="1"/><rect x="-6" y="6" width="7" height="5" rx="1"/><rect x="5" y="6" width="7" height="5" rx="1"/><rect x="16" y="6" width="7" height="5" rx="1"/></g>' +
          '<path d="M-48 19H52L42 40H-34z" fill="#17935c"/><path d="M-44 25H48" stroke="#fff" stroke-width="2"/></g></g>' +
          '<g class="wv1"><path d="' +
          wave +
          '" fill="#3a4fc4" transform="translate(0,4)"/></g><g class="wv2"><path d="' +
          wave +
          '" fill="#2c3cae" transform="translate(-30,26)" opacity=".9"/></g></svg></div>' +
          '<div class="grid">' +
          cards
            .map(function (k, i) {
              return (
                '<div class="stat ' +
                k[0] +
                '"><div class="r"><div class="ico"><svg viewBox="0 0 24 24">' +
                k[4] +
                '</svg></div></div><div class="l">' +
                k[1] +
                '</div><b data-to="' +
                k[2] +
                '">0</b><div class="track"><i style="--w:' +
                (tot ? (k[2] / tot) * 100 : 0) +
                '%" data-w="' +
                (tot ? (k[2] / tot) * 100 : 0) +
                '"></i></div></div>'
              );
            })
            .join("") +
          "</div>";
        var tahun = hariIni.slice(0, 4),
          per = [];
        for (var bl = 1; bl <= +ym.slice(5); bl++) {
          var k = tahun + "-" + ("0" + bl).slice(-2);
          per.push({
            k: k,
            a: hitung("setuju", k),
            n: hitung("tolak", k),
            w: hitung("unggu", k),
          });
        }
        var mx = Math.max.apply(
            null,
            per
              .map(function (p) {
                return Math.max(p.a, p.n, p.w);
              })
              .concat([4]),
          ),
          st = mx <= 5 ? 1 : Math.ceil(mx / 4),
          top = Math.ceil(mx / st) * st,
          i;
        var gl = "";
        for (i = 0; i <= top; i += st)
          gl +=
            '<div class="gl" style="bottom:' +
            (i / top) * 100 +
            '%"><span>' +
            i +
            "</span></div>";
        var bar = function (v, col, idx) {
          return v
            ? '<div class="b" style="height:' +
                (v / top) * 100 +
                "%;background:" +
                col +
                ";--i:" +
                idx +
                '">' +
                "<em>" + v + "</em>" +
                "</div>"
            : '<div class="b" style="width:0"></div>';
        };
        out +=
          '<div class="two"><div class="card"><h3>Antrian Hari Ini</h3><p class="sub"><span class="live"><i></i>Sedang dilayani</span></p><div class="big" id="bq">' +
          (q ? q.no : "—") +
          "</div>" +
          '<div class="kv"><span>Sisa antrian</span><b>' +
          wait +
          '</b></div><div class="kv"><span>Selesai hari ini</span><b>' +
          done +
          '</b></div><div class="track" style="background:var(--priBg);color:var(--pri)"><i data-w="' +
          (db.antrian.total ? (done / db.antrian.total) * 100 : 0) +
          '"></i></div></div>' +
          '<div class="card"><h3>Pendaftaran per Bulan</h3><p class="sub">Tahun ' +
          tahun +
          '. Pendaftaran menunggu yang sudah lewat hari dihitung ditolak.</p><div class="plot">' +
          gl +
          '<div class="bars">' +
          per
            .map(function (p, j) {
              return (
                '<div class="grp">' +
                bar(p.a, "#17935c", j) +
                bar(p.n, "#d93636", j) +
                bar(p.w, "#e8940c", j) +
                "</div>"
              );
            })
            .join("") +
          '</div></div><div class="xl">' +
          per
            .map(function (p) {
              return "<span>" + MON[+p.k.slice(5) - 1] + "</span>";
            })
            .join("") +
          "</div>" +
          '<div class="leg"><span><i style="background:#17935c"></i>Disetujui: <b>' +
          hitung("setuju", tahun) +
          '</b></span><span><i style="background:#d93636"></i>Ditolak: <b>' +
          hitung("tolak", tahun) +
          '</b></span><span><i style="background:#e8940c"></i>Menunggu: <b>' +
          hitung("unggu", tahun) +
          "</b></span></div></div></div>";
        $("#view").innerHTML = out;
        $("#view").querySelectorAll("[data-to]").forEach(cu);
        requestAnimationFrame(function () {
          requestAnimationFrame(function () {
            $("#view")
              .querySelectorAll(".track i")
              .forEach(function (e) {
                e.style.width = e.dataset.w + "%";
              });
          });
        });
        var full = g + ", Admin KSOP",
          n = 0,
          ty = $("#ty");
        timers.push(
          setInterval(function () {
            n++;
            ty.textContent = full.slice(0, n);
            if (n >= full.length) clearInterval(timers[0]);
          }, 70),
        );
        var tick = function () {
          var d = new Date(),
            p = function (x) {
              return ("0" + x).slice(-2);
            };
          var c = $("#clk");
          if (c)
            c.textContent =
              HARI[d.getDay()] +
              ", " +
              d.getDate() +
              " " +
              BLN[d.getMonth()] +
              " " +
              d.getFullYear() +
              " pukul " +
              p(d.getHours()) +
              "." +
              p(d.getMinutes()) +
              "." +
              p(d.getSeconds());
        };
        tick();
        timers.push(setInterval(tick, 1000));
      }

      /* ===== Data Pendaftaran (dari database) ===== */
var fl = { q: "", st: "" };
var regData = [];
var STATUS_REG = ["Menunggu Verifikasi", "Disetujui", "Ditolak"];

async function kirimReg(data) {
  var res = await fetch("dashboard.php?aksi=pendaftaran", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams(data).toString()
  });
  var hasil = await res.json();
  if (!hasil.success) throw new Error(hasil.message || "Proses gagal.");
}

async function vReg(muatUlang) {
  if (muatUlang !== false) {
    $("#view").innerHTML =
      '<h1>Data Pendaftaran</h1><p class="sub">Memuat data pendaftaran...</p>';
    try {
      var res = await fetch("dashboard.php?aksi=pendaftaran");
      var hasil = await res.json();
      if (!hasil.success) throw new Error(hasil.message);
      regData = hasil.data;
    } catch (error) {
      if (location.hash !== "#pendaftaran") return;
      $("#view").innerHTML =
        '<h1>Data Pendaftaran</h1><div class="card"><div class="empty">Gagal memuat data: ' +
        esc(error.message) + "</div></div>";
      return;
    }
    if (location.hash !== "#pendaftaran") return;
  }

  var rs = regData.filter(function (r) {
    return (
      (!fl.st || r.status == fl.st) &&
      (!fl.q ||
        ((r.nama || "") + (r.id || "") + (r.layanan || "") + (r.antri || ""))
          .toLowerCase()
          .indexOf(fl.q.toLowerCase()) > -1)
    );
  });

  var h =
    '<h1>Data Pendaftaran</h1><p class="sub">Kelola permohonan layanan yang masuk dan verifikasi statusnya.</p><div class="card"><div class="bar">' +
    '<input id="q" type="search" placeholder="Cari nama, nomor, atau layanan" value="' +
    esc(fl.q) +
    '" aria-label="Cari pendaftaran">' +
    '<select id="fs" aria-label="Filter status"><option value="">Semua status</option>' +
    STATUS_REG.map(function (s) {
      return "<option" + (fl.st == s ? " selected" : "") + ">" + s + "</option>";
    }).join("") +
    "</select></div>" +
    '<div class="tw"><table><thead><tr><th>No. Antrian</th><th>Nama pemohon</th><th>Layanan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>';

  var pgn = pager("reg", rs.length);

  rs.slice((pg.reg - 1) * 10, pg.reg * 10).forEach(function (r) {
    h +=
      "<tr><td>" + esc(r.kode) +
      "</td><td>" + esc(r.nama) +
      "</td><td>" + esc(r.layanan || "—") +
      "</td><td>" + (r.tanggal ? fmt(r.tanggal) : "—") +
      "</td><td>" + tag(r.status) +
      (r.lewat ? ' <small class="sub">lewat waktu</small>' : "") +
      '</td><td class="a">' +
      '<button class="btn s g" data-a="ed" data-i="' + esc(r.id) + '">Ubah</button>' +
      '<button class="btn s no" data-a="del" data-i="' + esc(r.id) + '">Hapus</button>' +
      "</td></tr>";
  });

  h +=
    "</tbody></table>" +
    (rs.length ? "" : '<div class="empty">Belum ada data yang cocok.</div>') +
    "</div>" + pgn + "</div>";

  $("#view").innerHTML = h;
  rows();
  $("#view").style.animation = "none";

  $("#q").oninput = function (e) {
    fl.q = e.target.value;
    pg.reg = 1;
    var p = e.target.selectionStart;
    vReg(false);
    var n = $("#q");
    n.focus();
    n.setSelectionRange(p, p);
  };
  $("#fs").onchange = function (e) {
    fl.st = e.target.value;
    pg.reg = 1;
    vReg(false);
  };
  pgBind("reg", function () {
    vReg(false);
  });

  $("#view")
    .querySelectorAll("[data-a]")
    .forEach(function (b) {
      b.onclick = function () {
        var r = regData.filter(function (x) {
            return String(x.id) == b.dataset.i;
          })[0],
          a = b.dataset.a;
        if (!r) return;

        if (a == "ed") {
          modal(
            "Ubah pendaftaran " + esc(r.kode),
            '<label for="en">Nama pemohon</label><input id="en" value="' +
              esc(r.nama) +
              '"><label for="es">Status</label><select id="es">' +
              STATUS_REG.map(function (s) {
                return "<option" + (r.status == s ? " selected" : "") + ">" + s + "</option>";
              }).join("") +
              '</select><label for="ek">Keterangan penolakan (opsional)</label><input id="ek" value="' + esc(r.keterangan || "") + '">',
            function () {
              var n = $("#en").value.trim(),
                st = $("#es").value,
                ket = $("#ek").value.trim();
              if (!n) {
                toast("Nama pemohon wajib diisi");
                return false;
              }
              kirimReg({ tindakan: "ubah", id: r.id, nama: n, status: st, keterangan: ket })
                .then(function () {
                  toast("Pendaftaran " + r.kode + " diperbarui");
                  vReg();
                })
                .catch(function (e) {
                  toast(e.message);
                });
            }
          );
        }

        if (a == "del") {
          if (!confirm("Hapus pendaftaran " + r.kode + " atas nama " + r.nama + (r.tanggal ? " (" + fmt(r.tanggal) + ")" : "") + "? Nomor antreannya ikut terhapus.")) return;
          kirimReg({ tindakan: "hapus", id: r.id })
            .then(function () {
              toast("Pendaftaran dihapus");
              vReg();
            })
            .catch(function (e) {
              toast(e.message);
            });
        }
      };
    });
}

/* ===== Nomor Antrian dari Database ===== */

async function vQue() {
  $("#view").innerHTML =
    '<h1>Nomor Antrian</h1>' +
    '<p class="sub">Memuat data antrean hari ini...</p>';

  try {
    const response = await fetch("dashboard.php?aksi=antrian");
    const hasil = await response.json();

    if (!hasil.success) {
      throw new Error(hasil.message || "Gagal mengambil data antrean.");
    }

    // Data langsung dari database
    var antrean = hasil.data;

    var c = antrean.find(function (q) {
      return q.status === "dipanggil";
    });

    var wait = antrean.filter(function (q) {
      return q.status === "menunggu";
    }).length;

    var done = antrean.filter(function (q) {
      return q.status === "selesai";
    }).length;

    var statusNama = {
      menunggu: "Menunggu",
      dipanggil: "Dilayani",
      selesai: "Selesai",
      tidak_hadir: "Tidak Hadir"
    };

    var h =
      '<h1>Nomor Antrian</h1>' +
      '<p class="sub">Panggil pemohon berikutnya dan pantau antrean hari ini.</p>' +

      '<div class="grid">' +
      '<div class="stat s1"><div class="l">Sisa antrian</div><b>' +
      wait +
      '</b></div>' +

      '<div class="stat s3"><div class="l">Selesai hari ini</div><b>' +
      done +
      '</b></div>' +

      '<div class="stat s2"><div class="l">Total nomor</div><b>' +
      antrean.length +
      '</b></div>' +
      '</div>' +

      '<div class="card now">' +
      '<span class="live"><i></i>Sedang dilayani</span>' +
      '<div class="no2" id="cn">' +
      (c ? esc(c.nomor) : "—") +
      '</div>' +

      '<div class="nm">' +
      (c ? esc(c.nama) : "Belum ada yang dipanggil") +
      '</div>' +

      '<button class="btn" id="nx"' +
      (wait || c ? "" : " disabled") +
      '>' +
      (c ? "Selesai dan panggil berikutnya" : "Panggil berikutnya") +
      '</button> ' +

      '<button class="btn g" id="skip"' +
      (c ? "" : " disabled") +
      '>Lewati</button>' +
      '</div>' +

      '<div class="card" style="margin-top:18px">' +
      '<div class="tw"><table>' +
      '<thead><tr><th>Nomor</th><th>Nama pemohon</th><th>Status</th></tr></thead>' +
      '<tbody>';

    var pgn = pager("que", antrean.length);

    antrean
      .slice()
      .reverse()
      .slice((pg.que - 1) * 10, pg.que * 10)
      .forEach(function (q) {
        h +=
          "<tr><td><b>" +
          esc(q.nomor) +
          "</b></td><td>" +
          esc(q.nama) +
          "</td><td>" +
          tag(statusNama[q.status] || q.status) +
          "</td></tr>";
      });

    h +=
      "</tbody></table></div>" +
      pgn +
      "</div>";

    $("#view").innerHTML = h;

    rows();
    $("#view").style.animation = "none";
    $("#cn").style.animation = "pop .5s";

    pgBind("que", vQue);

    // Fungsi mengirim perintah ke database
    async function prosesAntrian(tindakan) {
      try {
        var data = new URLSearchParams();
        data.set("tindakan", tindakan);

        const hasilResponse = await fetch(
          "dashboard.php?aksi=antrian",
          {
            method: "POST",
            headers: {
              "Content-Type": "application/x-www-form-urlencoded"
            },
            body: data.toString()
          }
        );

        const hasilProses = await hasilResponse.json();

        if (!hasilProses.success) {
          throw new Error(hasilProses.message || "Proses gagal.");
        }

        if (tindakan === "selesai") {
          toast(c.nomor + " selesai dilayani.");
        } else if (tindakan === "lewati") {
          toast(c.nomor + " berhasil dilewati.");
        } else {
          toast("Memanggil antrean berikutnya.");
        }

        vQue();

      } catch (error) {
        toast(error.message);
      }
    }

    // Tombol panggil atau selesai
    $("#nx").onclick = function () {
      if (c) {
        prosesAntrian("selesai");
      } else {
        prosesAntrian("panggil");
      }
    };

    // Tombol lewati
    $("#skip").onclick = function () {
      if (!c) return;

      if (
        !confirm(
          "Lewati nomor antrean " +
          c.nomor +
          " karena pemohon tidak hadir?"
        )
      ) {
        return;
      }

      prosesAntrian("lewati");
    };

  } catch (error) {
    console.error("Kesalahan antrean:", error);

    $("#view").innerHTML =
      '<h1>Nomor Antrian</h1>' +
      '<div class="card"><div class="empty">' +
      esc(error.message) +
      '</div></div>';

    toast("Gagal mengambil data antrean");
  }
}



      



/* ===== Laporan dari Database ===== */

var laporanBulan = "";
var laporanTahun = "";
var laporanCari = "";

async function vRep(mode = "semua") {

  $("#view").innerHTML =
    '<h1>Laporan</h1>' +
    '<p class="sub">Memuat data laporan antrean...</p>';

  try {
    var parameter = new URLSearchParams();

    if (mode === "periode") {
      parameter.set("bulan", laporanBulan);
      parameter.set("tahun", laporanTahun);
    }

    if (mode === "cari") {
      parameter.set("cari", laporanCari);
    }

    const response = await fetch(
      "dashboard.php?aksi=laporan&" + parameter.toString()
    );

    if (!response.ok) {
      throw new Error("Gagal menghubungi server.");
    }

    const hasil = await response.json();

    if (!hasil.success) {
      throw new Error(hasil.message || "Gagal mengambil laporan.");
    }

    const rs = hasil.data;
    const ts = hasil.tahun;

    var daftarBulan = [
      "Januari", "Februari", "Maret", "April",
      "Mei", "Juni", "Juli", "Agustus",
      "September", "Oktober", "November", "Desember"
    ];

    var h =
      '<h1>Laporan</h1>' +
      '<p class="sub">Rekap data antrean berdasarkan periode pendaftaran.</p>' +

      '<div class="bar">' +

      '<select id="laporanBulan">' +
      '<option value="">Pilih Bulan</option>' +

      daftarBulan.map(function (b, i) {
        var nomorBulan = String(i + 1).padStart(2, "0");

        return (
          '<option value="' + nomorBulan + '"' +
          (laporanBulan === nomorBulan ? " selected" : "") +
          '>' + b + '</option>'
        );
      }).join("") +

      '</select>' +

      '<select id="laporanTahun">' +
      '<option value="">Pilih Tahun</option>' +

      ts.map(function (t) {
        return (
          '<option value="' + t + '"' +
          (String(laporanTahun) === String(t) ? " selected" : "") +
          '>' + t + '</option>'
        );
      }).join("") +

      '</select>' +

      '<input type="text" id="laporanCari" ' +
      'placeholder="Cari nama atau nomor antrean..." ' +
      'value="' + esc(laporanCari) + '">' +

      '<button class="btn" id="csv">Unduh CSV</button>' +

      '</div>' +

      '<div class="card">' +
      '<div class="tw">' +
      '<table>' +
      '<thead><tr>' +
      '<th>Nomor Antrean</th>' +
      '<th>Nama</th>' +
      '<th>Layanan</th>' +
      '<th>Tanggal Daftar Antrean</th>' +
      '</tr></thead>' +
      '<tbody>';

    rs.forEach(function (r) {
      h +=
        "<tr>" +
        "<td>" + esc(r.nomor) + "</td>" +
        "<td>" + esc(r.nama) + "</td>" +
        "<td>" + esc(r.layanan) + "</td>" +
        "<td>" + fmt(r.tanggal) + "</td>" +
        "</tr>";
    });

    h +=
      "</tbody></table>" +
      (rs.length
        ? ""
        : '<div class="empty">Belum ada data antrean.</div>') +
      "</div></div>";

    $("#view").innerHTML = h;

    rows();

    // Filter bulan
    $("#laporanBulan").onchange = function () {
      laporanBulan = this.value;
      laporanCari = "";

      if (laporanBulan && laporanTahun) {
        vRep("periode");
      }
    };

    // Filter tahun
    $("#laporanTahun").onchange = function () {
      laporanTahun = this.value;
      laporanCari = "";

      if (laporanBulan && laporanTahun) {
        vRep("periode");
      }
    };

    // Cari nama atau nomor antrean
    $("#laporanCari").onchange = function () {
      laporanCari = this.value.trim();
      vRep("cari");
    };

    // Unduh CSV
    $("#csv").onclick = function () {
      var t =
        "Nomor Antrean,Nama,Layanan,Tanggal Daftar Antrean\n" +
        rs.map(function (r) {
          return [
            r.nomor,
            r.nama,
            r.layanan,
            r.tanggal
          ].map(function (v) {
            return '"' + String(v ?? "").replace(/"/g, '""') + '"';
          }).join(",");
        }).join("\n");

      var blob = new Blob(
        ["\uFEFF" + t],
        { type: "text/csv;charset=utf-8;" }
      );

      var a = document.createElement("a");
      var url = URL.createObjectURL(blob);

      a.href = url;
      a.download = "laporan-antrean.csv";
      a.click();

      URL.revokeObjectURL(url);

      toast("Laporan berhasil diunduh");
    };

  } catch (error) {
    console.error("Kesalahan laporan:", error);

    $("#view").innerHTML =
      '<h1>Laporan</h1>' +
      '<div class="card">' +
      '<div class="empty">' + esc(error.message) + '</div>' +
      '</div>';

    toast("Gagal mengambil data laporan");
  }
}




      /* ===== Kelola Admin ===== */
      function admForm(a) {
        return (
          '<label for="an">Nama lengkap</label><input id="an" value="' +
          esc(a ? a.nama : "") +
          '"><label for="au">Nama pengguna</label><input id="au" value="' +
          esc(a ? a.user : "") +
          '" autocomplete="off"><label for="ar">Peran</label><select id="ar">' +
          ["Petugas", "Super Admin"]
            .map(function (r) {
              return (
                "<option" +
                (a && a.role == r ? " selected" : "") +
                ">" +
                r +
                "</option>"
              );
            })
            .join("") +
          "</select>"
        );
      }
      function vAdm() {
        var h =
          '<h1>Kelola Admin</h1><p class="sub">Atur akun yang dapat masuk ke sistem.</p><div class="card"><div class="bar"><span class="sp"></span><button class="btn" id="add">Tambah admin</button></div><div class="tw"><table><thead><tr><th>Nama</th><th>Nama pengguna</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>';
        S.adm.forEach(function (a) {
          h +=
            "<tr><td>" +
            esc(a.nama) +
            "</td><td>" +
            esc(a.user) +
            "</td><td>" +
            a.role +
            "</td><td>" +
            tag(a.aktif ? "Aktif" : "Nonaktif") +
            '</td><td class="a"><button class="btn s g" data-a="ed" data-i="' +
            a.id +
            '">Ubah</button>' +
            (a.id == 1
              ? ""
              : '<button class="btn s g" data-a="tg" data-i="' +
                a.id +
                '">' +
                (a.aktif ? "Nonaktifkan" : "Aktifkan") +
                '</button><button class="btn s no" data-a="del" data-i="' +
                a.id +
                '">Hapus</button>') +
            "</td></tr>";
        });
        h += "</tbody></table></div></div>";
        $("#view").innerHTML = h;
        rows();
        $("#view").style.animation = "none";
        $("#add").onclick = function () {
          modal("Tambah admin", admForm(), function () {
            var n = $("#an").value.trim(),
              u = $("#au").value.trim();
            if (!n || !u) {
              toast("Nama dan nama pengguna wajib diisi");
              return false;
            }
            if (
              S.adm.some(function (x) {
                return x.user == u;
              })
            ) {
              toast("Nama pengguna sudah dipakai");
              return false;
            }
            S.adm.push({
              id: Date.now(),
              nama: n,
              user: u,
              role: $("#ar").value,
              aktif: true,
            });
            save();
            toast("Admin ditambahkan");
            vAdm();
          });
        };
        $("#view")
          .querySelectorAll("[data-a]")
          .forEach(function (b) {
            b.onclick = function () {
              var a = S.adm.filter(function (x) {
                  return x.id == b.dataset.i;
                })[0],
                k = b.dataset.a;
              if (k == "tg") {
                a.aktif = !a.aktif;
                save();
                toast(a.aktif ? "Akun diaktifkan" : "Akun dinonaktifkan");
                vAdm();
              }
              if (k == "del") {
                if (!confirm("Hapus admin " + a.nama + "?")) return;
                S.adm.splice(S.adm.indexOf(a), 1);
                save();
                toast("Admin dihapus");
                vAdm();
              }
              if (k == "ed")
                modal("Ubah admin", admForm(a), function () {
                  var n = $("#an").value.trim(),
                    u = $("#au").value.trim();
                  if (!n || !u) {
                    toast("Nama dan nama pengguna wajib diisi");
                    return false;
                  }
                  if (
                    S.adm.some(function (x) {
                      return x.user == u && x !== a;
                    })
                  ) {
                    toast("Nama pengguna sudah dipakai");
                    return false;
                  }
                  a.nama = n;
                  a.user = u;
                  a.role = $("#ar").value;
                  save();
                  toast("Perubahan disimpan");
                  vAdm();
                });
            };
          });
      }

      /* ===== Routing ===== */
      var V = {
        dashboard: vDash,
        pendaftaran: vReg,
        antrian: vQue,
        laporan: vRep,
        admin: vAdm,
      };
      function route() {
        timers.forEach(clearInterval);
        timers = [];
        var k = location.hash.slice(1);
        if (!V[k]) k = "dashboard";
        document.querySelectorAll("#nav a").forEach(function (a) {
          if (a.getAttribute("href") == "#" + k)
            a.setAttribute("aria-current", "page");
          else a.removeAttribute("aria-current");
        });
        V[k]();
        var v = $("#view");
        v.style.animation = "none";
        void v.offsetWidth;
        v.style.animation = "";
        document.body.classList.remove("open");
        window.scrollTo(0, 0);
      }
      window.addEventListener("hashchange", route);
      $("#ham").onclick = function () {
        if (innerWidth > 860) document.body.classList.toggle("min");
        else document.body.classList.toggle("open");
      };
      $("#bell").onclick = function () {
        var c = cur();
        toast(
          "Antrian berjalan: " +
            (c ? c.no : "belum ada") +
            ", sisa " +
            S.que.filter(function (q) {
              return q.status == "Menunggu";
            }).length,
        );
      };
      $("#out").onclick = function () {
    if (confirm("Apakah Anda yakin ingin keluar dari sistem?")) {
        window.location.href = "../login/login.php?logout=1";
    }
};
      function menuClose() {
        $("#um").classList.remove("open");
        $("#who").setAttribute("aria-expanded", "false");
      }
      $("#who").onclick = function (e) {
        e.stopPropagation();
        var o = $("#um").classList.toggle("open");
        this.setAttribute("aria-expanded", o);
      };
      document.addEventListener("click", function (e) {
        if (!$("#um").contains(e.target)) menuClose();
      });
      document.addEventListener("keydown", function (e) {
        if (e.key == "Escape") menuClose();
      });
      $("#mk").onclick = menuClose;
      $("#mp").onclick = function () {
        menuClose();
        profil();
      };
      function profil() {
        var a =
            S.adm.filter(function (x) {
              return x.id == 1;
            })[0] || S.adm[0],
          d = $("#dlg"),
          ini = a.nama
            .split(" ")
            .slice(0, 2)
            .map(function (w) {
              return w.charAt(0);
            })
            .join("")
            .toUpperCase();
        d.innerHTML =
          '<h2>Profil Admin</h2><div class="pf"><span class="av big">' +
          esc(ini) +
          "</span><h3>" +
          esc(a.nama) +
          '</h3><div class="rl">' +
          esc(a.role) +
          "</div><dl>" +
          "<div><dt>Nama pengguna</dt><dd>" +
          esc(a.user) +
          "</dd></div><div><dt>Peran</dt><dd>" +
          esc(a.role) +
          "</dd></div><div><dt>Status akun</dt><dd>" +
          tag(a.aktif ? "Aktif" : "Nonaktif") +
          "</dd></div><div><dt>Instansi</dt><dd>KSOP Kelas III Tanjung Wangi</dd></div></dl>" +
          '<p>Admin ini dapat mengelola data pendaftaran, nomor antrian, laporan, dan akun admin lainnya.</p></div><div class="act"><button class="btn" id="mc">Kembali</button></div>';
        $("#mc").onclick = function () {
          d.close();
        };
        d.showModal();
        $("#mc").focus();
      }
      route();
    </script>
  </body>
</html>