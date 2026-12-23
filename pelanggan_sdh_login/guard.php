<?php
require_once __DIR__ . '/../config.php';
if (!pelangganSudahLogin()) { header('Location: ../famira/login.php'); exit; }
