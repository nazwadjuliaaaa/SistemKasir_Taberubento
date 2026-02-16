<?php
include 'koneksi.php'; // Pastikan path sesuai

$berhasil = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = $_POST['nama'];
  $stokBaru = intval($_POST['stok']);

  if (!empty($nama) && $stokBaru > 0) {
    // Cek apakah produk ada
    $stmt = mysqli_prepare($conn, "SELECT ID_Product, Stock FROM product WHERE Nama_Product = ?");
    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) > 0) {
      mysqli_stmt_bind_result($stmt, $id_product, $stokLama);
      mysqli_stmt_fetch($stmt);
      mysqli_stmt_close($stmt);

      $stokTotal = $stokLama + $stokBaru;

      // Update stok baru
      $update = mysqli_prepare($conn, "UPDATE product SET Stock = ? WHERE Nama_Product = ?");
      mysqli_stmt_bind_param($update, "is", $stokTotal, $nama);
      if (mysqli_stmt_execute($update)) {
        // Catat ke log_stok
        $tanggal = date("Y-m-d H:i:s");
        $keterangan = "Tambah stok manual";
        $log = mysqli_prepare($conn, 
          "INSERT INTO log_stok (id_product, perubahan, tanggal, keterangan) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($log, "iiss", $id_product, $stokBaru, $tanggal, $keterangan);
        mysqli_stmt_execute($log);
        mysqli_stmt_close($log);

        $berhasil = true;
      } else {
        error_log("Gagal update: " . mysqli_error($conn));
      }
      mysqli_stmt_close($update);
    } else {
      error_log("Produk tidak ditemukan");
    }
  }
}
?>




<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Tambah Stok - Taberu Bento</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
    body { display: flex; height: 100vh; background-color: #f9f9f9; }
    .container { display: flex; width: 100%; }
    .sidebar {
      width: 260px; background-color: #d0662b; color: white; padding: 20px;
      display: flex; flex-direction: column; justify-content: space-between;
    }
    .sidebar h2 { margin-bottom: 30px; }
    .nav-section { display: flex; flex-direction: column; }
    .nav-item {
      padding: 12px; margin-bottom: 10px; border-radius: 12px;
      text-decoration: none; color: white; font-weight: bold;
      display: block; background-color: transparent; transition: background 0.3s;
    }
    .nav-item:hover, .nav-item.active {
      background-color: #f2ca96; color: #000;
    }
    .section-label {
      font-size: 12px; margin-top: 20px; margin-bottom: 8px; font-weight: bold;
    }
    .main {
      flex: 1; padding: 40px; background-color: #f9f9f9; overflow-y: auto;
    }
    .card {
      max-width: 500px; margin: 0 auto; background: white;
      padding: 30px; border-radius: 10px; box-shadow: 0 1px 10px rgba(0,0,0,0.1);
    }
    h2 { text-align: center; margin-bottom: 20px; }
    label { display: block; margin-bottom: 8px; font-weight: bold; }
    input, select {
      width: 100%; padding: 10px; margin-bottom: 15px;
      border-radius: 5px; border: 1px solid #ccc;
    }
    .actions {
      display: flex; justify-content: space-between;
    }
    .actions a, .actions button {
      padding: 10px 20px; border: none; border-radius: 8px;
      text-decoration: none; font-weight: bold; cursor: pointer;
    }
    .cancel { background-color: #ccc; color: #333; }
    .save { background-color: #28a745; color: white; }
    .modal {
      display: none; position: fixed; z-index: 999;
      left: 0; top: 0; width: 100%; height: 100%;
      background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center;
    }
    .modal-content {
      background-color: white; padding: 30px; border-radius: 10px;
      text-align: center; box-shadow: 0 1px 10px rgba(0,0,0,0.2);
    }
    .modal-content img {
      width: 50px; margin-bottom: 15px;
    }
    .modal-content button {
      background-color: #007BFF; color: white;
      padding: 10px 20px; border: none; border-radius: 8px;
      cursor: pointer; margin-top: 10px;
    }
  </style>
</head>
<body>
  <div class="container">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div>
        <h2>Taberu Bento</h2>
        <div class="nav-section">
          <a href="index.php" class="nav-item">🏠 Dashboard</a>
          <a href="menu.php" class="nav-item">📝 Menu</a>
          <div class="section-label">Barang</div>
          <a href="stokbarang.php" class="nav-item active">📦 Stock Barang</a>
          <div class="section-label">Laporan</div>
          <a href="laporan_harian.php" class="nav-item">📅 Laporan Harian</a>
          <a href="laporan_bulanan.php" class="nav-item">📆 Laporan Bulanan</a>
          <a href="laporan_stokbarang.php" class="nav-item">🗂 Laporan Stok Barang</a>
        </div>
      </div>
    </aside>

    <!-- Main Content -->
    <div class="main">
      <div class="card">
        <h2>Tambah Stok</h2>
        <form id="TambahStokForm" method="POST" action="">
          <label for="nama">Nama Barang</label>
          <select id="nama" name="nama" required>
            <option value="">-- Pilih Barang --</option>
            <option value="Egg Roll">Egg Roll</option>
            <option value="Ebi Furai">Ebi Furai</option>
            <option value="Spicy Chicken">Spicy Chicken</option>
            <option value="Beef Teriyaki">Beef Teriyaki</option>
            <option value="Chicken Teriyaki">Chicken Teriyaki</option>
            <option value="Kaki Naga">Kaki Naga</option>
            <option value="Shrimp Roll">Shrimp Roll</option>
            <option value="Ekado">Ekado</option>
            <option value="Nasi">Nasi</option>
          </select>

          <label for="stok">Jumlah Stok</label>
          <input type="number" id="stok" name="stok" value="0" min="1" required>

          <div class="actions">
            <a href="stokbarang.php" class="cancel">Batal</a>
            <button type="submit" class="save">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal -->
  <div class="modal" id="successModal">
    <div class="modal-content">
      <img src="https://img.icons8.com/color/96/000000/ok--v1.png" alt="Success">
      <p>Stok barang berhasil ditambahkan</p>
      <button onclick="window.location.href='stokbarang.php'">Konfirmasi</button>
    </div>
  </div>

  <script>
    const modal = document.getElementById('successModal');
    <?php if ($berhasil): ?>
      modal.style.display = 'flex';
    <?php endif; ?>
  </script>
</body>
</html>
