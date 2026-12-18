<?php
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

/* ---------- Session cookie ---------- */
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('famira_sid');
session_set_cookie_params([
    'lifetime' => 0,          // hilang saat browser ditutup
    'path'     => '/',
    'secure'   => $isHttps,   // otomatis aktif bila memakai HTTPS
    'httponly' => true,       // tidak bisa dibaca JavaScript
    'samesite' => 'Lax',      // menahan CSRF dari situs lain
]);
session_start();

/* ---------- Helper ---------- */
function respond(array $data, int $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        respond(['message' => 'Metode tidak diizinkan.'], 405);
    }
}

/** Baca body JSON. Content-Type wajib application/json (form lintas-situs tidak bisa mengirim ini). */
function json_body(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') !== 0) {
        respond(['message' => 'Content-Type harus application/json.'], 415);
    }
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($data)) {
        respond(['message' => 'Body JSON tidak valid.'], 400);
    }
    return $data;
}

/** Teks yang di-trim (nama, email, dll). */
function str_field(array $data, string $key): string
{
    $v = $data[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Teks apa adanya, tanpa trim (untuk password). */
function raw_field(array $data, string $key): string
{
    $v = $data[$key] ?? '';
    return is_string($v) ? $v : '';
}

/** Wajib login sebagai pelanggan. Mengembalikan id_pelanggan. */
function require_login(): int
{
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) respond(['authenticated' => false, 'message' => 'Silakan login terlebih dahulu.', 'redirect' => 'login.html'], 401);
    return (int) $id;
}

/** Untuk endpoint multipart (upload): tolak request dari situs lain. */
function same_origin(): void
{
    $o = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($o !== '' && parse_url($o, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        respond(['message' => 'Permintaan ditolak.'], 403);
    }
}

/** Error tak terduga: catat di log, kirim pesan umum ke klien. */
set_exception_handler(function (Throwable $e): void {
    error_log('[famira] ' . $e);
    respond(['message' => 'Terjadi kesalahan di server. Coba lagi nanti.'], 500);
});
