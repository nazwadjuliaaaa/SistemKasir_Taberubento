<?php
session_start();

// Koneksi database
$host = "localhost";
$user = "root";
$pass = "";
$db   = "taberu_database"; // nama database kamu

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Ambil data dari form login
$username = mysqli_real_escape_string($conn, $_POST['username']);
$password = mysqli_real_escape_string($conn, $_POST['password']);

// Cek user di tabel kasir (pakai nama_kasir dan KataSandi)
$query = "SELECT * FROM kasir WHERE username='$username' AND KataSandi='$password'";
$result = mysqli_query($conn, $query);

// Jika user ditemukan
if (mysqli_num_rows($result) === 1) {
    $data = mysqli_fetch_assoc($result);
    $_SESSION['username'] = $data['nama_kasir'];
    $_SESSION['id_kasir'] = $data['ID_Kasir']; // tambahan: kalau mau dipakai di dashboard

    header("Location: index.php"); // redirect ke dashboard
    exit();
} else {
    // Jika gagal login
    echo "<script>
        alert('Nama Kasir atau Password salah!');
        window.location.href = 'login.php';
    </script>";
}
?>
