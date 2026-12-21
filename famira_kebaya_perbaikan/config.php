<?php
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Jakarta');
$pdo = new PDO('mysql:host=localhost;dbname=famira_kebaya;charset=utf8mb4','root','',[
  PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function uang($n){ return 'Rp '.number_format((float)$n,0,',','.'); }
function q($sql,$p=[]){ global $pdo; $s=$pdo->prepare($sql); $s->execute($p); return $s; }
function csrf(){ return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function cek_csrf(){ if(!hash_equals(csrf(), $_POST['csrf'] ?? '')) exit('Sesi kedaluwarsa, muat ulang halaman.'); }
function wajib_login(){ if(empty($_SESSION['id_pelanggan'])){ header('Location: ../login.php'); exit; } }
