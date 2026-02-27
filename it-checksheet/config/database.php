<?php
$host = "10.42.21.100:3306";
$user = "homeassistant";
$pass = "Musashi1268";
$db   = "checksheet";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>