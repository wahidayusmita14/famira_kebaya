<?php
require_once __DIR__ . '/../config.php';

echo '<pre>';
echo 'SESSION ID: ' . session_id() . PHP_EOL;
print_r($_SESSION);
echo '</pre>';