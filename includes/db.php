<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "chatmart"; // Ganti dengan nama database Anda, misalnya "chatmart"
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>