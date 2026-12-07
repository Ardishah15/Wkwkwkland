<?php
/* =========================================================
   antrean.php - Ambil nomor antrean online (maritimhub)
   KSOP Kelas III Tanjung Wangi

   File pendamping (satu folder):
     koneksi.php, antrean.css, antrean.js, Images/logo-perhubungan.png
   ========================================================= */

session_start();
require '../koneksi.php';

/* ---------------------------------------------------------
   PENGATURAN
   --------------------------------------------------------- */
const JAM_TUTUP  = 14;   // setelah jam ini, antrean untuk hari kerja berikutnya
const PREFIX_NO  = 'A';  // nomor antrean: A-001, A-002, ...

/* ikon tiap keperluan (berdasarkan id_layanan) */
$IKON = [
    1 => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/><path d="M9 8h7"/>',
    2 => '<path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2z"/><path d="M9 13l2 2 4-4"/>',
    3 => '<circle cx="12" cy="5" r="2"/><path d="M12 7v14"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/>',
    4 => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M12 8v4l3 2"/>',
];

$NAMA_HARI  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$NAMA_BULAN = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

function tgl_indo($tgl) {
    global $NAMA_HARI, $NAMA_BULAN;
    $t = strtotime($tgl);
    return $NAMA_HARI[date('w', $t)] . ', ' . date('j', $t) . ' ' . $NAMA_BULAN[date('n', $t)] . ' ' . date('Y', $t);
}

/* hari layanan: hari ini jika hari kerja & belum jam tutup, selain itu hari kerja berikutnya */
function hari_layanan() {
    $t = new DateTime('now');
    if ((int) $t->format('N') <= 5 && (int) $t->format('G') < JAM_TUTUP) {
        return $t->format('Y-m-d');
    }
    do { $t->modify('+1 day'); } while ((int) $t->format('N') > 5);
    return $t->format('Y-m-d');
}

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/* ---------------------------------------------------------
   DAFTAR KEPERLUAN dari tabel layanan
   --------------------------------------------------------- */
$layanan = [];
$q = mysqli_query($conn, "SELECT id_layanan, nama_layanan FROM layanan ORDER BY urutan_tampil, id_layanan");
while ($r = mysqli_fetch_assoc($q)) {
    $layanan[(int) $r['id_layanan']] = $r['nama_layanan'];
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$hariLayanan = hari_layanan();
$errors = [];
$old = ['nama' => '', 'tanggal_lahir' => '', 'alamat' => '', 'id_layanan' => ''];

/* ---------------------------------------------------------
   PROSES FORM (POST)
   --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama']          = trim(preg_replace('/\s+/', ' ', $_POST['nama'] ?? ''));
    $old['tanggal_lahir'] = trim($_POST['tanggal_lahir'] ?? '');
    $old['alamat']        = trim($_POST['alamat'] ?? '');
    $old['id_layanan']    = (int) ($_POST['id_layanan'] ?? 0);

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errors['umum'] = 'Sesi halaman sudah habis. Silakan kirim ulang form.';
    }

    if (!preg_match("/^[\p{L} .'\-]{3,100}$/u", $old['nama'])) {
        $errors['nama'] = 'Isi nama lengkap (minimal 3 huruf, tanpa angka).';
    }

    $tl = DateTime::createFromFormat('Y-m-d', $old['tanggal_lahir']);
    if (!$tl || $tl->format('Y-m-d') !== $old['tanggal_lahir']) {
        $errors['tanggal_lahir'] = 'Pilih tanggal lahir.';
    } elseif ($tl > new DateTime('today') || (int) $tl->format('Y') < 1900) {
        $errors['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
    }

    $panjangAlamat = mb_strlen($old['alamat']);
    if ($panjangAlamat < 5 || $panjangAlamat > 255) {
        $errors['alamat'] = 'Isi alamat lengkap (5 sampai 255 karakter).';
    }

    if (!isset($layanan[$old['id_layanan']])) {
        $errors['id_layanan'] = 'Pilih salah satu keperluan.';
    }

    /* simpan + buat nomor antrean */
    if (!$errors) {
        $kode = bin2hex(random_bytes(8));        // kode rahasia untuk link tiket
        $berhasil = false;

        for ($coba = 0; $coba < 5 && !$berhasil; $coba++) {
            try {
                mysqli_begin_transaction($conn);

                $st = mysqli_prepare($conn, "SELECT COALESCE(MAX(urutan), 0) + 1 FROM antrean WHERE tanggal_antre = ? FOR UPDATE");
                mysqli_stmt_bind_param($st, 's', $hariLayanan);
                mysqli_stmt_execute($st);
                $urutan = (int) mysqli_fetch_row(mysqli_stmt_get_result($st))[0];
                $nomor  = PREFIX_NO . '-' . str_pad($urutan, 3, '0', STR_PAD_LEFT);

                $st = mysqli_prepare($conn, "INSERT INTO antrean
                    (kode, nomor_antrian, urutan, tanggal_antre, nama, tanggal_lahir, alamat, id_layanan, status, tanggal)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', NOW())");
                mysqli_stmt_bind_param($st, 'ssissssi',
                    $kode, $nomor, $urutan, $hariLayanan,
                    $old['nama'], $old['tanggal_lahir'], $old['alamat'], $old['id_layanan']);
                mysqli_stmt_execute($st);

                mysqli_commit($conn);
                $berhasil = true;
            } catch (mysqli_sql_exception $ex) {
                mysqli_rollback($conn);
                /* 1062 = nomor bentrok, 1213 = deadlock: coba lagi */
                if (!in_array($ex->getCode(), [1062, 1213], true)) {
                    throw $ex;
                }
            }
        }

        if ($berhasil) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            header('Location: antrean.php?tiket=' . $kode . '&baru=1');
            exit;
        }
        $errors['umum'] = 'Antrean sedang ramai. Silakan coba kirim lagi.';
    }
}

/* ---------------------------------------------------------
   MODE TIKET (GET ?tiket=kode)
   --------------------------------------------------------- */
$tiket = null;
$tiketTidakAda = false;
if (isset($_GET['tiket'])) {
    $kode = preg_replace('/[^a-f0-9]/', '', $_GET['tiket']);
    $st = mysqli_prepare($conn, "SELECT a.*, l.nama_layanan
                                 FROM antrean a JOIN layanan l ON l.id_layanan = a.id_layanan
                                 WHERE a.kode = ? LIMIT 1");
    mysqli_stmt_bind_param($st, 's', $kode);
    mysqli_stmt_execute($st);
    $tiket = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    if ($tiket) {
        $st = mysqli_prepare($conn, "SELECT COUNT(*) FROM antrean
                                     WHERE tanggal_antre = ? AND status = 'menunggu' AND urutan < ?");
        mysqli_stmt_bind_param($st, 'si', $tiket['tanggal_antre'], $tiket['urutan']);
        mysqli_stmt_execute($st);
        $tiket['sebelum'] = (int) mysqli_fetch_row(mysqli_stmt_get_result($st))[0];
    } else {
        $tiketTidakAda = true;
    }
}

/* ---------------------------------------------------------
   INFO ANTREAN untuk hari layanan
   --------------------------------------------------------- */
$st = mysqli_prepare($conn, "SELECT
        SUM(status = 'menunggu') AS menunggu,
        MAX(CASE WHEN status = 'dipanggil' THEN nomor_antrian END) AS dipanggil
     FROM antrean WHERE tanggal_antre = ?");
mysqli_stmt_bind_param($st, 's', $hariLayanan);
mysqli_stmt_execute($st);
$info = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
$infoMenunggu  = (int) $info['menunggu'];
$infoDipanggil = $info['dipanggil'] ?: '-';
$bukanHariIni  = $hariLayanan !== date('Y-m-d');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $tiket ? 'Tiket ' . e($tiket['nomor_antrian']) : 'Ambil Antrean' ?> - maritimhub</title>
<link rel="icon" href="../beranda/Images/logo-perhubungan.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="antrean.css">
</head>
<body>

<!-- latar: kemudi kapal & kompas samar -->
<div class="latar" aria-hidden="true">
  <svg class="kemudi" viewBox="0 0 200 200"><g fill="none" stroke="currentColor" stroke-width="6"><circle cx="100" cy="100" r="62"/><circle cx="100" cy="100" r="18"/><path d="M100 10v172M10 100h172M36 36l128 128M164 36L36 164"/></g><g fill="currentColor"><circle cx="100" cy="8" r="9"/><circle cx="100" cy="192" r="9"/><circle cx="8" cy="100" r="9"/><circle cx="192" cy="100" r="9"/><circle cx="35" cy="35" r="9"/><circle cx="165" cy="165" r="9"/><circle cx="165" cy="35" r="9"/><circle cx="35" cy="165" r="9"/></g></svg>
  <svg class="kompas" viewBox="0 0 100 100"><g fill="none" stroke="currentColor" stroke-width="2"><circle cx="50" cy="50" r="46"/><circle cx="50" cy="50" r="38"/></g><path d="M50 8l7 42-7 42-7-42z" fill="currentColor"/><path d="M8 50l42-6 42 6-42 6z" fill="currentColor" opacity=".6"/></svg>
  <div class="ombak"><i></i><i></i><i></i></div>
</div>

<header class="atas">
  <a href="index.php" class="brand">
    <img src="../beranda/Images/logo-perhubungan.png" alt="Logo Perhubungan">
    <span><b>maritim</b><em>hub</em></span>
  </a>
  <a href="../beranda/index.php" class="kembali">
    <svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>Beranda
  </a>
</header>

<main class="wadah">

<?php if ($tiket): ?>
  <!-- =====================================================
       TIKET ANTREAN
       ===================================================== -->
  <section class="tiket-area" data-baru="<?= isset($_GET['baru']) ? '1' : '0' ?>">
    <?php if (isset($_GET['baru'])): ?>
      <div class="sukses">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M8 12l3 3 5-5"/></svg>
        Nomor antrean berhasil diambil. Simpan atau cetak tiket ini.
      </div>
    <?php endif; ?>

    <div class="printer"><span></span></div>

    <article class="tiket" id="tiket">
      <div class="tiket-utama">
        <div class="tiket-kepala">
          <img src="../beranda/Images/pelaut.png" alt="">
          <div>
            <small>TIKET ANTREAN</small>
            <b>KSOP Kelas III Tanjung Wangi</b>
          </div>
        </div>

        <dl class="tiket-data">
          <div><dt>Nama</dt><dd><?= e($tiket['nama']) ?></dd></div>
          <div><dt>Keperluan</dt><dd><?= e($tiket['nama_layanan']) ?></dd></div>
          <div><dt>Tanggal datang</dt><dd><?= tgl_indo($tiket['tanggal_antre']) ?></dd></div>
          <div><dt>Jam layanan</dt><dd>08.00 - 14.00 WIB</dd></div>
        </dl>

        <div class="tiket-status status-<?= e($tiket['status']) ?>">
          <?php if ($tiket['status'] === 'menunggu'): ?>
            <?= $tiket['sebelum'] > 0 ? '<b>' . $tiket['sebelum'] . '</b> antrean sebelum kamu' : 'Kamu antrean berikutnya' ?>
          <?php elseif ($tiket['status'] === 'dipanggil'): ?>
            Nomor kamu sedang dipanggil, silakan ke loket
          <?php else: ?>
            Layanan selesai. Terima kasih
          <?php endif; ?>
        </div>
      </div>

      <div class="tiket-sobek" aria-hidden="true"></div>

      <div class="tiket-potongan">
        <small>NOMOR ANTREAN</small>
        <div class="nomor" data-nomor="<?= e($tiket['nomor_antrian']) ?>"><?= e($tiket['nomor_antrian']) ?></div>
        <svg class="jangkar" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><path d="M12 7v14"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/></svg>
        <small class="kecil"><?= date('d/m/Y', strtotime($tiket['tanggal_antre'])) ?></small>
      </div>
    </article>

    <div class="aksi">
      <button type="button" class="btn btn-emas" id="btnSimpan">
        <svg viewBox="0 0 24 24"><path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M5 21h14"/></svg>Simpan gambar
      </button>
      <button type="button" class="btn btn-garis" onclick="window.print()">
        <svg viewBox="0 0 24 24"><path d="M6 9V3h12v6"/><rect x="4" y="9" width="16" height="8" rx="2"/><path d="M8 14h8v7H8z"/></svg>Cetak
      </button>
      <a href="antrean.php" class="btn btn-teks">Ambil antrean lain</a>
    </div>

    <p class="catatan">
      Tunjukkan tiket ini ke petugas saat datang. Halaman ini bisa dibuka lagi kapan saja
      lewat link yang sama, jadi simpan atau tandai halaman ini.
    </p>
  </section>

<?php else: ?>
  <!-- =====================================================
       FORM AMBIL ANTREAN
       ===================================================== -->
  <section class="form-area">
    <div class="judul">
      <span class="label">ANTREAN ONLINE</span>
      <h1>Ambil nomor antrean</h1>
      <p>Isi data di bawah. Nomor antrean langsung keluar setelah form dikirim.</p>
    </div>

    <div class="info-antrean">
      <div>
        <small>Antrean untuk</small>
        <b><?= tgl_indo($hariLayanan) ?></b>
      </div>
      <?php if (!$bukanHariIni): ?>
      <div>
        <small>Sedang dilayani</small>
        <b><span class="titik"></span><?= e($infoDipanggil) ?></b>
      </div>
      <?php endif; ?>
      <div>
        <small>Menunggu</small>
        <b><?= $infoMenunggu ?> orang</b>
      </div>
    </div>
    <?php if ($bukanHariIni): ?>
      <p class="info-tutup">Layanan hari ini sudah tutup (jam layanan 08.00 - 14.00 WIB, Senin sampai Jumat), jadi nomor antrean kamu berlaku untuk hari kerja berikutnya.</p>
    <?php endif; ?>
    <?php if ($tiketTidakAda): ?>
      <p class="info-galat">Tiket tidak ditemukan. Periksa kembali link tiket kamu.</p>
    <?php endif; ?>

    <form method="post" action="antrean.php" class="kartu-form" id="formAntrean" novalidate>
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

      <?php if (isset($errors['umum'])): ?>
        <p class="info-galat"><?= e($errors['umum']) ?></p>
      <?php endif; ?>

      <div class="baris-2">
        <div class="field <?= isset($errors['nama']) ? 'galat' : '' ?>">
          <label for="nama">Nama lengkap</label>
          <div class="input-ikon">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg>
            <input type="text" id="nama" name="nama" maxlength="100" placeholder="Sesuai KTP" value="<?= e($old['nama']) ?>" autocomplete="name">
          </div>
          <span class="pesan"><?= e($errors['nama'] ?? '') ?></span>
        </div>

        <div class="field <?= isset($errors['tanggal_lahir']) ? 'galat' : '' ?>">
          <label for="tanggal_lahir">Tanggal lahir</label>
          <div class="input-ikon">
            <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
            <input type="date" id="tanggal_lahir" name="tanggal_lahir" max="<?= date('Y-m-d') ?>" min="1900-01-01" value="<?= e($old['tanggal_lahir']) ?>" autocomplete="bday">
          </div>
          <span class="pesan"><?= e($errors['tanggal_lahir'] ?? '') ?></span>
        </div>
      </div>

      <div class="field <?= isset($errors['alamat']) ? 'galat' : '' ?>">
        <label for="alamat">Alamat</label>
        <div class="input-ikon atas-kiri">
          <svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <textarea id="alamat" name="alamat" rows="2" maxlength="255" placeholder="Jalan, desa/kelurahan, kecamatan, kota"><?= e($old['alamat']) ?></textarea>
        </div>
        <span class="pesan"><?= e($errors['alamat'] ?? '') ?></span>
      </div>

      <fieldset class="field <?= isset($errors['id_layanan']) ? 'galat' : '' ?>">
        <legend>Keperluan</legend>
        <div class="keperluan">
          <?php foreach ($layanan as $id => $nama): ?>
            <label class="opsi">
              <input type="radio" name="id_layanan" value="<?= $id ?>" <?= (int) $old['id_layanan'] === $id ? 'checked' : '' ?>>
              <span class="opsi-isi">
                <span class="opsi-ikon"><svg viewBox="0 0 24 24"><?= $IKON[$id] ?? $IKON[3] ?></svg></span>
                <span class="opsi-nama"><?= e($nama) ?></span>
                <span class="opsi-cek"><svg viewBox="0 0 24 24"><path d="M5 12l5 5L20 7"/></svg></span>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
        <span class="pesan"><?= e($errors['id_layanan'] ?? '') ?></span>
      </fieldset>

      <button type="submit" class="btn btn-emas btn-penuh" id="btnKirim">
        <svg viewBox="0 0 24 24"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2z"/><path d="M13 5v2M13 11v2M13 17v2"/></svg>
        <span>Ambil nomor antrean</span>
      </button>
      <p class="privasi">Data hanya dipakai untuk keperluan layanan di KSOP Kelas III Tanjung Wangi.</p>
    </form>
  </section>
<?php endif; ?>

</main>

<?php if ($tiket): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<?php endif; ?>
<script src="antrean.js"></script>
</body>
</html>
