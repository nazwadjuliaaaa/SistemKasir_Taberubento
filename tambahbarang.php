<?php
include 'koneksi.php'; // koneksi ke database

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $nama = $_POST['nama'];
  $stok = $_POST['stok'];
  $harga = $_POST['harga'];
  $status = $_POST['status']; // status tidak disimpan, tapi tetap diterima

  $query = "INSERT INTO product (Nama_Product, Stock, Harga) VALUES ('$nama', '$stok', '$harga')";
  $result = mysqli_query($conn, $query);

  if ($result) {
    echo "<script>
            alert('Barang berhasil ditambahkan');
            window.location.href='stokbarang.php';
          </script>";
    exit();
  } else {
    echo "<script>
            alert('Gagal menambahkan barang');
            window.history.back();
          </script>";
    exit();
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Tambah Barang - Taberu Bento</title>
  <style>
    /* Semua style tetap sesuai permintaan */
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
    }
    body {
      display: flex;
      height: 100vh;
      background-color: #f9f9f9;
    }
    .container { display: flex; width: 100%; }
    .sidebar {
      width: 260px;
      background-color: #d0662b;
      color: white;
      padding: 20px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .sidebar h2 { margin-bottom: 30px; }
    .nav-section { display: flex; flex-direction: column; }
    .nav-item {
      padding: 12px;
      margin-bottom: 10px;
      border-radius: 12px;
      text-decoration: none;
      color: white;
      font-weight: bold;
      display: block;
      background-color: transparent;
      transition: background 0.3s;
    }
    .nav-item:hover, .nav-item.active {
      background-color: #f2ca96;
      color: #000;
    }
    .section-label {
      font-size: 12px;
      margin-top: 20px;
      margin-bottom: 8px;
      font-weight: bold;
    }
    .main {
      flex: 1;
      padding: 40px;
      background-color: #f9f9f9;
      overflow-y: auto;
    }
    .card {
      max-width: 500px;
      margin: 0 auto;
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 1px 10px rgba(0,0,0,0.1);
    }
    h2 { text-align: center; margin-bottom: 20px; }
    label {
      display: block;
      margin-bottom: 8px;
      font-weight: bold;
    }
    input, select {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border-radius: 5px;
      border: 1px solid #ccc;
    }
    .actions {
      display: flex;
      justify-content: space-between;
    }
    .actions a, .actions button {
      padding: 10px 20px;
      border: none;
      border-radius: 8px;
      text-decoration: none;
      font-weight: bold;
      cursor: pointer;
    }
    .cancel {
      background-color: #ccc;
      color: #333;
    }
    .save {
      background-color: #28a745;
      color: white;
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
          <a href="menu.php" class="nav-item">📋 Menu</a>
          <div class="section-label">Barang</div>
          <a href="stokbarang.php" class="nav-item active">📦 Stock Barang</a>
          <div class="section-label">Laporan</div>
          <a href="laporan_harian.php" class="nav-item">📝 Laporan Harian</a>
          <a href="laporan_bulanan.php" class="nav-item">📊 Laporan Bulanan</a>
          <a href="laporan_stokbarang.php" class="nav-item">🗂 Laporan Stok Barang</a>
        </div>
      </div>
    </aside>

    <!-- Main -->
    <div class="main">
      <div class="card">
        <h2>Tambah Barang</h2>
        <form id="TambahBarang" method="POST" action="">
          <label for="nama">Nama Barang</label>
          <input type="text" id="nama" name="nama" placeholder="Contoh: Nasi" required>

          <label for="stok">Jumlah Stok</label>
          <input type="number" id="stok" name="stok" placeholder="Contoh: 100" required>

          <label for="harga">Harga</label>
          <input type="number" id="harga" name="harga" placeholder="Contoh: 3000" required>

          <label for="status">Status</label>
          <select id="status" name="status">
            <option>Tersedia</option>
            <option>Hampir habis</option>
            <option>Habis</option>
          </select>

          <div class="actions">
            <a href="stokbarang.php" class="cancel">Batal</a>
            <button type="submit" class="save">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
