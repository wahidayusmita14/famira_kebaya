<?php
// nota.php - menampilkan nota langsung dari database (tidak ada file nota yang disimpan di server)
require "../config.php";
require "fungsi.php";

if (empty($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}

$html = html_nota($conn, (int)($_GET["id"] ?? 0));
if ($html === null) {
    http_response_code(404);
    echo "Nota tidak ditemukan.";
    exit;
}

header("Content-Type: text/html; charset=UTF-8");
header("Cache-Control: no-store");
echo $html;
