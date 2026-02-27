<?php
session_start();
include '../config/database.php';

$username = $_POST['username'];
$password = md5($_POST['password']);

$query = $conn->prepare(
  "SELECT * FROM users WHERE username=? AND password=? AND is_active=1"
);
$query->bind_param("ss", $username, $password);
$query->execute();
$result = $query->get_result();

if ($result->num_rows == 1) {
  $user = $result->fetch_assoc();

  $_SESSION['user_id'] = $user['id'];
  $_SESSION['username'] = $user['username'];
  $_SESSION['full_name'] = $user['full_name'];
  $_SESSION['role'] = $user['role'];

  header("Location: ../pages/home.php");
} else {
  header("Location: login.php?error=1");
}
