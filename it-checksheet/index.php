<?php
session_start();

// jika sudah login
if (isset($_SESSION['user_id'])) {
    header("Location: pages/home.php");
    exit;
}

// jika belum login
header("Location: auth/login.php");
exit;
