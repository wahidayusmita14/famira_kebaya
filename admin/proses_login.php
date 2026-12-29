<?php
header("Content-Type: application/json");

function balas($status, $data)
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    balas(405, ["success" => false, "message" => "Metode tidak diizinkan."]);
}

// Ambil data yang dikirim login.html
$input    = json_decode(file_get_contents("php://input"), true);
$username = trim($input["username"] ?? "");
$password = $input["password"] ?? "";

if ($username === "" || $password === "") {
    balas(400, ["success" => false, "message" => "Username dan password wajib diisi."]);
}

try {
    require_once __DIR__ . "/../config.php"; // koneksi + session
    require_once __DIR__ . "/soft_delete.php";
    pastikan_kolom_soft_delete($conn);

    pastikan_satu_super_admin($conn);   // untuk akun yang sudah terdaftar sebelumnya

    $stmt = $conn->prepare("SELECT id_admin, username, password FROM admin WHERE username = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
} catch (mysqli_sql_exception $e) {
    balas(500, ["success" => false, "message" => "Database bermasalah."]);
}

if (!$admin || !password_verify($password, $admin["password"])) {
    balas(401, ["success" => false, "message" => "Username atau password salah."]);
}

session_regenerate_id(true);
$_SESSION["admin"] = $admin["username"];
$_SESSION["id_admin"] = (int) $admin["id_admin"];

balas(200, ["success" => true, "redirect" => "dashboard.php"]);