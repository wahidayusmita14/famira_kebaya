<?php
declare(strict_types=1);

// Default Laragon: user "root" tanpa password. Ubah sesuai environment.
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'famira_kebaya_new';
const DB_USER = 'root';
const DB_PASS = '';

// Jangan tampilkan error PHP ke browser (merusak JSON); catat ke log saja.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
