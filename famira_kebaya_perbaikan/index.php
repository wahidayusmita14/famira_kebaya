<?php require 'config.php'; header('Location: '.(empty($_SESSION['id_pelanggan'])?'login.php':'pelanggan_sdh_login/beranda.php'));
