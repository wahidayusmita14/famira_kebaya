<?php
header("Content-Type: application/json");

function balas($status, $success, $message)
{
    http_response_code($status);
    echo json_encode(["success" => $success, "message" => $message]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || stripos($_SERVER["CONTENT_TYPE"] ?? "", "application/json") !== 0) {
    balas(405, false, "Metode tidak diizinkan.");
}

$input = json_decode(file_get_contents("php://input"), true);
$ambil = fn($k) => is_string($input[$k] ?? null) ? $input[$k] : "";

$username   = trim($ambil("username"));
$no_hp      = trim($ambil("no_hp"));
$password   = $ambil("password");
$konfirmasi = $ambil("konfirmasi");

if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
    balas(400, false, "Username 3-50 karakter: huruf, angka, titik, atau _.");
}
if ($no_hp !== "" && !preg_match('/^(?=.{8,15}$)\+?[0-9]+$/', $no_hp)) {
    balas(400, false, "No. HP tidak valid (8-15 karakter).");
}
if (strlen($password) < 8 || strlen($password) > 72) {
    balas(400, false, "Password harus 8-72 karakter.");
}
if ($password !== $konfirmasi) {
    balas(400, false, "Konfirmasi password tidak sama.");
}

try {
    require_once __DIR__ . "/../config.php"; // koneksi + session
    require_once __DIR__ . "/soft_delete.php";
    pastikan_kolom_soft_delete($conn);

    if (!belum_ada_admin($conn)) {
        balas(403, false, "Akun admin baru hanya bisa dibuat oleh super admin.");
    }

    // Akun yang sudah dihapus (soft delete) tetap memegang username-nya
    $stmt = $conn->prepare("SELECT id_admin FROM admin WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) {
        balas(409, false, "Username sudah dipakai.");
    }

    // Disimpan sebagai "admin" dulu (role tidak diambil dari form)
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $hp   = $no_hp === "" ? null : $no_hp;
    $stmt = $conn->prepare("INSERT INTO admin (username, password, no_hp, role) VALUES (?, ?, ?, 'admin')");
    $stmt->bind_param("sss", $username, $hash, $hp);
    $stmt->execute();

    // Kalau ini pendaftar pertama, otomatis menjadi super admin
    pastikan_satu_super_admin($conn);
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        balas(409, false, "Username sudah dipakai.");
    }
    balas(500, false, "Database bermasalah.");
}

balas(201, true, "Akun berhasil dibuat. Mengalihkan ke login...");