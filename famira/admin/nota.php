<?php
require __DIR__ . '/_init.php';
admin_required();
$html = render_nota(db(), (int) ($_GET['id'] ?? 0));
if ($html === null) { http_response_code(404); exit('Nota tidak ditemukan.'); }
echo $html;
