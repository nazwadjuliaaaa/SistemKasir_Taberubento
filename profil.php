<?php
// Halaman profil.php
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Profil - TaberuBento</title>
  <style>
    /* ... (CSS sama seperti yang kamu berikan) ... */
  </style>
</head>
<body>
  <div class="container">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div>
        <h2>TaberuBento</h2>
        <div class="nav-section">
          <a href="index.php" class="nav-item">🏠 Dashboard</a>
          <a href="menu.php" class="nav-item">📋 Menu</a>

          <div class="section-label">Barang</div>
          <a href="stokbarang.php" class="nav-item">📦 Stock Barang</a>

          <div class="section-label">Laporan</div>
          <a href="laporan_harian.php" class="nav-item">📝 Laporan Harian</a>
          <a href="laporan_bulanan.php" class="nav-item">📊 Laporan Bulanan</a>
          <a href="laporan_stokbarang.php" class="nav-item">📊 Laporan Stok Barang</a>
        </div>
      </div>
    </aside>

    <!-- Main -->
    <main class="main">
      <header>
        <h1>Profile</h1>
        <a href="profil.php" class="profile-btn">👤 Profile</a>
      </header>

      <div class="profile-content">
        <!-- Form -->
        <form class="profile-form" action="#" method="POST">
          <div>
            <label for="nama">Nama</label>
            <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" />
          </div>
          <div>
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Masukkan username" />
          </div>
          <div>
            <label for="password">Password Baru</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password baru" />
          </div>
          <div>
            <label for="alamat">Alamat</label>
            <input type="text" id="alamat" name="alamat" placeholder="Masukkan alamat" />
          </div>
          <div>
            <label for="telp">No Telepon</label>
            <input type="text" id="telp" name="telp" placeholder="Masukkan nomor telepon" />
          </div>
          <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="Masukkan email" />
          </div>
          <button class="save-btn" type="submit">Simpan Perubahan</button>
        </form>

        <!-- Foto Profil -->
        <div class="profile-photo">
          <div class="avatar">👤</div>
          <button type="button">Ubah Foto</button>
        </div>
      </div>

      <!-- Tombol Logout -->
      <div>
        <a href="login.php" class="logout-btn">🔒 Logout</a>
      </div>
    </main>
  </div>
</body>
</html>
