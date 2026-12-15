<?php
require_once __DIR__ . "/../config.php";

if (empty($_SESSION["admin"])) {
    header("Location: login.php");
    exit;
}
?>
<h1>Berhasil login</h1>
<p>Halo, <?= htmlspecialchars($_SESSION["admin"]) ?>.</p>