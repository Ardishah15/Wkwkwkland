<?php
// Alat sementara untuk memeriksa database dan membuat akun admin. HAPUS setelah login berhasil.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    exit("Hanya bisa dibuka dari komputer server.");
}
session_start();
$_SESSION['cek'] = $_SESSION['cek'] ?? bin2hex(random_bytes(16));
function e($t) { return htmlspecialchars((string)$t); }

echo "<meta charset='utf-8'><body style='font-family:sans-serif;line-height:1.7;padding:20px'><h2>Cek database admin</h2>";

$file = __DIR__ . '/../koneksi.php';
if (!is_file($file)) exit("GAGAL: koneksi.php tidak ditemukan di " . e(dirname(__DIR__)));
echo "OK: koneksi.php ditemukan<br>";

try {
    require $file;
    $db = $koneksi ?? $conn ?? null;
    if (!($db instanceof mysqli)) {
        $ada = array_keys(array_filter(get_defined_vars(), 'is_object'));
        exit("GAGAL: koneksi.php harus membuat variabel mysqli bernama \$koneksi atau \$conn. Variabel objek yang ada: " . e(implode(', ', $ada) ?: 'tidak ada'));
    }
    if ($db->connect_error) exit("GAGAL konek: " . e($db->connect_error));

    $nama_db = $db->query("SELECT DATABASE() AS d")->fetch_assoc()['d'];
    echo "OK: tersambung ke database <b>" . e($nama_db) . "</b><br>";
    if ($nama_db !== 'db_ksop') exit("GAGAL: seharusnya db_ksop. Ganti nama database di koneksi.php.");

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['cek'], (string)($_POST['cek'] ?? ''))) {
        $u = trim((string)$_POST['username']);
        $h = password_hash((string)$_POST['password'], PASSWORD_DEFAULT);
        $s = $db->prepare("SELECT id_admin FROM admin WHERE username = ?");
        $s->bind_param("s", $u);
        $s->execute();
        $s->bind_result($id);
        $lama = $s->fetch();
        $s->close();
        if ($lama) {
            $s = $db->prepare("UPDATE admin SET password_hash = ?, aktif = 1 WHERE id_admin = ?");
            $s->bind_param("si", $h, $id);
        } else {
            $s = $db->prepare("INSERT INTO admin (nama, username, password_hash, role, aktif) VALUES (?, ?, ?, 'super_admin', 1)");
            $s->bind_param("sss", $u, $u, $h);
        }
        $s->execute();
        echo "<p style='color:green'><b>Akun " . e($u) . ($lama ? " diperbarui" : " dibuat") . ". Coba login sekarang.</b></p>";
    }

    $hasil = $db->query("SELECT username, aktif, password_hash FROM admin");
    echo "<h3>Isi tabel admin (" . $hasil->num_rows . " akun)</h3><ul>";
    while ($r = $hasil->fetch_assoc()) {
        $benar = password_get_info($r['password_hash'])['algoName'] !== 'unknown' && strlen($r['password_hash']) >= 60;
        echo "<li><b>" . e($r['username']) . "</b>, aktif = " . e($r['aktif']) . ", password_hash: "
           . ($benar ? "format benar" : "<span style='color:red'>SALAH FORMAT (bukan hash)</span>") . "</li>";
    }
    echo "</ul>";
} catch (Throwable $err) {
    exit("GAGAL: " . e($err->getMessage()));
}
?>
<h3>Buat akun atau ganti password</h3>
<form method="post">
    <input type="hidden" name="cek" value="<?= $_SESSION['cek'] ?>">
    <input name="username" placeholder="Username" maxlength="50" required>
    <input type="password" name="password" placeholder="Password baru" required>
    <button>Simpan</button>
</form>
