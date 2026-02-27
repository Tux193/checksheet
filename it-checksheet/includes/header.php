<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>IT Checksheet</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body>

<div class="topbar">
  <div class="logo">IT CHECKSHEET</div>
  <div class="user">
    <?= $_SESSION['full_name'] ?> |
    <a href="../auth/logout.php">Logout</a>
  </div>
</div>

<div class="wrapper">
