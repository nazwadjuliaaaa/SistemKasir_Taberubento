<?php
// koneksi ke database
$host = "localhost";
$user = "root";
$pass = "";
$db   = "taberu_database"; // sudah disesuaikan

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Taberu Bento</title>
  <style>
    * {
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      margin: 0;
      background: #d76c2d;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .container {
      background: linear-gradient(to right, #fff 50%, #eeb875 50%);
      width: 900px;
      height: 500px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .login-box {
      background-color: #d76c2d;
      border-radius: 10px;
      width: 85%;
      height: 80%;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 40px;
      box-shadow: 0px 4px 6px rgba(0,0,0,0.2);
    }

    .logo {
      width: 50%;
      text-align: center;
    }

    .logo img {
      max-width: 80%;
    }

    .form {
      width: 40%;
      display: flex;
      flex-direction: column;
      gap: 15px;
      color: #fff;
    }

    .form label {
      font-weight: bold;
    }

    .form input[type="text"],
    .form input[type="password"] {
      padding: 10px;
      border: none;
      border-radius: 5px;
      width: 100%;
    }

    .form .remember {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 12px;
    }

    .form button {
      background-color: #f0ad4e;
      border: none;
      padding: 10px;
      border-radius: 5px;
      font-weight: bold;
      color: white;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    .form button:hover {
      background-color: #ec9f30;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="login-box">
      <div class="logo">
        <img src="logo.png" alt="Taberu Bento">
      </div>
      <form class="form" action="proses_login.php" method="POST">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <div class="remember">
          <input type="checkbox" id="remember" name="remember">
          <label for="remember" style="color: #fff; font-size: 12px;">Remember password</label>
        </div>

        <button type="submit">Login</button>
      </form>
    </div>
  </div>
</body>
</html>


