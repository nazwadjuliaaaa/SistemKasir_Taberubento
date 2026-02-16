<?php
$host = "localhost";
$user = "root";
$password = ""; // kosongkan jika tidak pakai password MySQL
$database = "taberu_database";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>