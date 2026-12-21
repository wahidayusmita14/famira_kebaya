<?php
declare(strict_types=1);
/** Inisialisasi panel admin: session terpisah dari pelanggan, CSRF, layout. */
require_once __DIR__ . '/../api/lib.php';

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('famira_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

set_exception_handler(function (Throwable $e): void {
    error_log('[famira-admin] ' . $e);
    http_response_code(500);
    exit('Terjadi kesalahan di server. Periksa log PHP.');
});

function redirect(string $url): never { header('Location: ' . $url); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf() . '">'; }
function admin(): ?array { return $_SESSION['admin'] ?? null; }

function admin_required(bool $superOnly = false): array
{
    $a = admin();
    if (!$a) redirect('login.php');
    if ($superOnly && $a['role'] !== 'super_admin') { http_response_code(403); exit('Hanya super admin.'); }
    return $a;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !hash_equals(csrf(), (string) ($_POST['_csrf'] ?? ''))) {
    http_response_code(403);
    exit('Token keamanan tidak valid. Muat ulang halaman.');
}

function badge(string $s): string
{
    $c = ['Lunas' => 'g', 'Selesai' => 'g', 'DP 50%' => 'y', 'Berlangsung' => 'y', 'Belum Lunas' => 'r', 'Belum Bayar' => 'r', 'Belum Diambil' => 'n'][$s] ?? 'n';
    return '<span class="b ' . $c . '">' . esc($s) . '</span>';
}

function page_head(string $title, string $active = ''): void
{
    $a = admin();
    $menu = ['index.php' => 'Dashboard', 'pemesanan.php' => 'Pemesanan', 'produk.php' => 'Produk', 'pelanggan.php' => 'Pelanggan', 'akun.php' => 'Akun'];
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc($title) . ' · Famira Admin</title><style>
    :root{--c:#8c4a5a;--bg:#faf6f4}*{box-sizing:border-box}body{margin:0;font:14px/1.5 system-ui,sans-serif;background:var(--bg);color:#2a2326}
    nav{background:var(--c);color:#fff;display:flex;gap:4px;align-items:center;padding:0 16px;flex-wrap:wrap}nav b{margin-right:16px;letter-spacing:1px}
    nav a{color:#fff;text-decoration:none;padding:12px 12px;opacity:.85}nav a.on,nav a:hover{opacity:1;background:#0002}nav form{margin-left:auto}
    main{max-width:1100px;margin:20px auto;padding:0 16px}h1{font-size:22px;margin:0 0 14px}h2{font-size:16px;margin:22px 0 8px}
    table{width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 1px 3px #0001}
    th,td{padding:9px 12px;text-align:left;border-bottom:1px solid #eee;vertical-align:top}th{background:#f3ebe8;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
    .card{background:#fff;padding:14px 16px;border-radius:8px;box-shadow:0 1px 3px #0001;margin-bottom:14px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:16px}
    .grid .card{margin:0}.grid strong{display:block;font-size:26px}.grid a{color:inherit;text-decoration:none}
    input,select,button,.btn{font:inherit;padding:7px 10px;border:1px solid #cdbfc2;border-radius:6px;background:#fff}
    button,.btn{background:var(--c);color:#fff;border-color:var(--c);cursor:pointer;text-decoration:none;display:inline-block}button.s,.btn.s{background:#fff;color:var(--c)}button.d{background:#b3261e;border-color:#b3261e}
    form.row{display:flex;gap:8px;flex-wrap:wrap;align-items:end}form.row label{display:grid;gap:2px;font-size:12px;color:#665}
    .b{padding:2px 9px;border-radius:99px;font-size:12px;white-space:nowrap}.g{background:#dff3e3;color:#17642a}.y{background:#fff0c9;color:#7a5600}.r{background:#fde0de;color:#a1241c}.n{background:#eee;color:#555}
    .msg{padding:9px 14px;border-radius:6px;margin-bottom:10px}.msg.ok{background:#dff3e3}.msg.err{background:#fde0de}.r2{text-align:right}.muted{color:#867}
    a{color:var(--c)}img.th{width:56px;height:70px;object-fit:cover;border-radius:6px}</style>';
    echo '<nav><b>FAMIRA ADMIN</b>';
    if ($a) {
        foreach ($menu as $u => $t) echo '<a href="' . $u . '"' . ($active === $u ? ' class="on"' : '') . '>' . $t . '</a>';
        echo '<form method="post" action="logout.php">' . csrf_field() . '<span style="opacity:.8">' . esc($a['username']) . ' (' . esc($a['role']) . ')</span> <button class="s">Keluar</button></form>';
    }
    echo '</nav><main>';
    foreach (($_SESSION['flash'] ?? []) as [$t, $m]) echo '<div class="msg ' . $t . '">' . esc($m) . '</div>';
    $_SESSION['flash'] = [];
    echo '<h1>' . esc($title) . '</h1>';
}
function page_foot(): void { echo '</main></html>'; }
