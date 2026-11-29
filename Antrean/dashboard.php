<?php
/* =========================================================
   dashboard.php - Dashboard KSOP Kelas III Tanjung Wangi
   File pendamping (taruh di folder yang sama):
     - koneksi.php
     - cek_baru.php
     - dashboard.css
     - dashboard.js
   ========================================================= */

/* ---------------------------------------------------------
   DATA DASHBOARD - diambil dari database db_ksop
   --------------------------------------------------------- */
session_start();
require 'koneksi.php';

/* fungsi kecil: ambil satu angka dari query COUNT */
function hitung($conn, $sql) {
    return (int) mysqli_fetch_row(mysqli_query($conn, $sql))[0];
}

$awalBulan = date('Y-m-01 00:00:00');

/* ---- 4 kartu statistik ---- */
$r = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*)                AS total,
           SUM(status='menunggu')  AS menunggu,
           SUM(status='disetujui') AS disetujui,
           SUM(status='ditolak')   AS ditolak
    FROM pendaftaran
"));

/* ---- tambahan bulan ini (berdasarkan tanggal daftar) ---- */
$b = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*)                AS total,
           SUM(status='menunggu')  AS menunggu,
           SUM(status='disetujui') AS disetujui,
           SUM(status='ditolak')   AS ditolak
    FROM pendaftaran
    WHERE tanggal_daftar >= '$awalBulan'
"));

/* ---- antrian hari ini ---- */
$q = mysqli_query($conn, "
    SELECT nomor_antrian FROM antrean
    WHERE tanggal_antre = CURDATE() AND status = 'dipanggil'
    ORDER BY urutan DESC LIMIT 1
");
$row = mysqli_fetch_assoc($q);
$antrianSekarang = $row ? $row['nomor_antrian'] : '-';
$antrianSisa     = hitung($conn, "SELECT COUNT(*) FROM antrean WHERE tanggal_antre = CURDATE() AND status = 'menunggu'");
$antrianSelesai  = hitung($conn, "SELECT COUNT(*) FROM antrean WHERE tanggal_antre = CURDATE() AND status = 'selesai'");

/* ---- grafik: 6 bulan terakhir (bulan kosong tetap tampil 0) ---- */
$grafik = [];
for ($i = 5; $i >= 0; $i--) {
    $ts  = strtotime("first day of -$i month");
    $key = date('Y-n', $ts);
    $grafik[$key] = ['tahun' => (int) date('Y', $ts), 'bulan' => (int) date('n', $ts), 'disetujui' => 0, 'ditolak' => 0];
}
$awalGrafik = date('Y-m-01 00:00:00', strtotime('first day of -5 month'));
$q = mysqli_query($conn, "
    SELECT YEAR(tanggal_daftar)    AS th,
           MONTH(tanggal_daftar)   AS bl,
           SUM(status='disetujui') AS disetujui,
           SUM(status='ditolak')   AS ditolak
    FROM pendaftaran
    WHERE tanggal_daftar >= '$awalGrafik'
    GROUP BY th, bl
");
while ($g = mysqli_fetch_assoc($q)) {
    $key = $g['th'] . '-' . $g['bl'];
    if (isset($grafik[$key])) {
        $grafik[$key]['disetujui'] = (int) $g['disetujui'];
        $grafik[$key]['ditolak']   = (int) $g['ditolak'];
    }
}

/* ---- susun data untuk dikirim ke dashboard.js ---- */
$data = [
    'namaAdmin' => $_SESSION['nama_admin'] ?? 'Admin KSOP',
    'kartu' => [
        'total'     => ['nilai' => (int) $r['total'],     'bulanIni' => (int) $b['total']],
        'menunggu'  => ['nilai' => (int) $r['menunggu'],  'bulanIni' => (int) $b['menunggu']],
        'disetujui' => ['nilai' => (int) $r['disetujui'], 'bulanIni' => (int) $b['disetujui']],
        'ditolak'   => ['nilai' => (int) $r['ditolak'],   'bulanIni' => (int) $b['ditolak']],
    ],
    'antrian' => ['sekarang' => $antrianSekarang, 'sisa' => $antrianSisa, 'selesai' => $antrianSelesai],
    'grafik'  => array_values($grafik),
];

/* inisial avatar, misal "Admin KSOP" -> "AK" */
$inisial = '';
foreach (array_slice(explode(' ', trim($data['namaAdmin'])), 0, 2) as $kata) {
    $inisial .= strtoupper(substr($kata, 0, 1));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - KSOP Kelas III Tanjung Wangi</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="dashboard.css">
</head>
<body>


<!-- =========================================================
     SIDEBAR
     ========================================================= -->
<aside class="sidebar" id="sidebar">
  <div class="brand">
    <div class="brand-logo">
      <svg class="ikon" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><path d="M12 7v14"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/></svg>
    </div>
    <div>
      <b>Pelayanan Jasa</b>
      <small>KSOP Kelas III Tanjung Wangi</small>
    </div>
  </div>

  <ul class="menu">
    <li><a href="dashboard.php" class="aktif">
      <svg class="ikon" viewBox="0 0 24 24"><path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg>Dashboard</a></li>
    <li><a href="data-pendaftaran.php">
      <svg class="ikon" viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0-3-3.85"/></svg>Data Pendaftaran</a></li>
    <li><a href="nomor-antrian.php">
      <svg class="ikon" viewBox="0 0 24 24"><path d="M3 7h18v4a2 2 0 0 0 0 4v4H3v-4a2 2 0 0 0 0-4z"/><path d="M9 7v12"/></svg>Nomor Antrian</a></li>
    <li><a href="laporan.php">
      <svg class="ikon" viewBox="0 0 24 24"><path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-8"/><path d="M22 20H2"/></svg>Laporan</a></li>
    <li><a href="kelola-admin.php">
      <svg class="ikon" viewBox="0 0 24 24"><path d="M12 3l8 4v5c0 5-3.5 8.5-8 9-4.5-.5-8-4-8-9V7z"/><path d="M9 12l2 2 4-4"/></svg>Kelola Admin</a></li>
  </ul>

  <a href="login.php" class="keluar">
    <svg class="ikon" viewBox="0 0 24 24"><path d="M14 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2v-2"/><path d="M9 12h12l-3-3"/><path d="M18 15l3-3"/></svg>Keluar</a>
</aside>

<!-- =========================================================
     KONTEN UTAMA
     ========================================================= -->
<main class="main">

  <!-- Topbar -->
  <div class="topbar">
    <button class="btn-menu" id="btn-menu" aria-label="Buka menu">
      <svg class="ikon" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="topbar-kanan">
      <a href="data-pendaftaran.php" class="notif-bell" id="notif-bell" title="Pendaftaran menunggu verifikasi">
        <svg class="ikon" viewBox="0 0 24 24"><path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3H4a4 4 0 0 0 2-3v-3a7 7 0 0 1 4-6"/><path d="M9 17v1a3 3 0 0 0 6 0v-1"/></svg>
        <span class="notif-badge" id="notif-badge">0</span>
      </a>
      <div class="admin-pill">
        <div class="avatar"><?= htmlspecialchars($inisial) ?></div>
        <span class="nama"><?= htmlspecialchars($data['namaAdmin']) ?></span>
        <svg class="ikon" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M6 9l6 6 6-6"/></svg>
      </div>
    </div>
  </div>

  <!-- Banner sapaan + kapal -->
  <section class="banner">
    <div class="banner-teks">
      <h1 class="sapaan"><span id="sapaan"></span><span class="kursor"></span></h1>
      <div class="jam" id="jam"></div>
      <div class="pill">Antrian berjalan: <b id="pill-antrian">-</b></div>
    </div>
    <svg class="kapal-svg" viewBox="0 0 320 150" aria-hidden="true">
      <circle cx="270" cy="40" r="16" fill="#f5c451" opacity=".9"/>
      <g class="camar"><path d="M60 35 q5 -6 10 0 q5 -6 10 0" stroke="#c5c8f0" stroke-width="2" fill="none"/></g>
      <g class="asap"><circle cx="196" cy="58" r="6" fill="#c5c8f0"/></g>
      <g class="asap asap2"><circle cx="196" cy="58" r="6" fill="#c5c8f0"/></g>
      <g class="kapal">
        <rect x="186" y="62" width="14" height="22" rx="2" fill="#cf3b3b"/>
        <rect x="186" y="66" width="14" height="4" fill="#fff"/>
        <rect x="150" y="80" width="80" height="18" rx="3" fill="#fff"/>
        <rect x="160" y="85" width="8" height="6" rx="1" fill="#1b1f6b"/>
        <rect x="174" y="85" width="8" height="6" rx="1" fill="#1b1f6b"/>
        <rect x="188" y="85" width="8" height="6" rx="1" fill="#1b1f6b"/>
        <rect x="202" y="85" width="8" height="6" rx="1" fill="#1b1f6b"/>
        <path d="M120 98 L262 98 L246 124 L136 124 Z" fill="#1a8a5a"/>
        <path d="M128 108 L256 108" stroke="#fff" stroke-width="3"/>
      </g>
      <g class="ombak2" opacity=".5"><path d="M0 122 q15 -8 30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 V150 H0 Z" fill="#3a5bd0"/></g>
      <g class="ombak1"><path d="M0 130 q15 -8 30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 t30 0 V150 H0 Z" fill="#2c46b8"/></g>
    </svg>
  </section>

  <!-- 4 kartu statistik -->
  <section class="kartu-grid">
    <div class="stat-card k-biru" data-stat="total">
      <div class="kartu-atas">
        <div class="stat-icon"><svg class="ikon" viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0-3-3.85"/></svg></div>
        <span class="badge" data-badge="total"></span>
      </div>
      <div class="stat-label">Total Pendaftaran</div>
      <div class="stat-number">0</div>
      <div class="stat-progress"><span></span></div>
    </div>

    <div class="stat-card k-kuning" data-stat="menunggu">
      <div class="kartu-atas">
        <div class="stat-icon"><svg class="ikon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
        <span class="badge" data-badge="menunggu"></span>
      </div>
      <div class="stat-label">Menunggu Verifikasi</div>
      <div class="stat-number">0</div>
      <div class="stat-progress"><span></span></div>
    </div>

    <div class="stat-card k-hijau" data-stat="disetujui">
      <div class="kartu-atas">
        <div class="stat-icon"><svg class="ikon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-5"/></svg></div>
        <span class="badge" data-badge="disetujui"></span>
      </div>
      <div class="stat-label">Disetujui</div>
      <div class="stat-number">0</div>
      <div class="stat-progress"><span></span></div>
    </div>

    <div class="stat-card k-merah" data-stat="ditolak">
      <div class="kartu-atas">
        <div class="stat-icon"><svg class="ikon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/></svg></div>
        <span class="badge" data-badge="ditolak"></span>
      </div>
      <div class="stat-label">Ditolak</div>
      <div class="stat-number">0</div>
      <div class="stat-progress"><span></span></div>
    </div>
  </section>

  <!-- Antrian hari ini + grafik batang -->
  <section class="baris-bawah">
    <div class="card stat-card">
      <h3>Antrian Hari Ini</h3>
      <div class="antrian-label">Sedang dilayani</div>
      <div class="antrian-nomor" id="antrian-nomor">-</div>
      <div class="antrian-info">
        Sisa antrian <b id="antrian-sisa">0</b><br>
        Selesai hari ini <b id="antrian-selesai">0</b>
      </div>
    </div>

    <div class="card stat-card">
      <h3>Pendaftaran per Bulan</h3>
      <div class="sub" id="periode-grafik"></div>
      <div class="chart-wrap"><canvas id="grafikBatang"></canvas></div>
    </div>
  </section>

</main>

<!-- Kirim data PHP ke JavaScript -->
<script>
window.DASHBOARD_DATA = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="dashboard.js"></script>
</body>
</html>
