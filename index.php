<?php
session_start();

// Jika belum login, redirect ke login.php
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';

// Ambil total stock
$stockResult = $conn->query("SELECT SUM(Stock) AS totalStock FROM product");
$totalStock = $stockResult->fetch_assoc()['totalStock'] ?? 0;

// Ambil total pendapatan
$pendapatanResult = $conn->query("
    SELECT SUM(dp.quantity * dp.HargaSatuan) AS totalPendapatan
    FROM detail_penjualan dp
");
$totalPendapatan = $pendapatanResult->fetch_assoc()['totalPendapatan'] ?? 0;

// Ambil 10 penjualan terbaru + hitung subtotal
$sql = "
SELECT 
    k.nama_kasir,
    pjl.Tanggal,
    pr.Nama_Product,
    dp.quantity,
    dp.HargaSatuan,
    (dp.quantity * dp.HargaSatuan) AS SubTotal
FROM penjualan pjl
JOIN kasir k ON pjl.id_kasir = k.id_kasir
JOIN detail_penjualan dp ON dp.id_penjualan = pjl.id_penjualan
JOIN product pr ON dp.id_product = pr.id_product
ORDER BY pjl.Tanggal DESC, pjl.id_penjualan DESC
LIMIT 10
";

$result = $conn->query($sql);
if ($result === false) {
    error_log("Query gagal: " . $conn->error);
    $result = new \ArrayObject([]);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Dashboard - TaberuBento</title>
<style>
* {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
    }

    body {
      display: flex;
      height: 100vh;
      overflow: hidden;
    }

    .container {
      display: flex;
      width: 100%;
    }

    .sidebar {
      width: 260px;
      background-color: #d0662b;
      color: white;
      padding: 20px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .sidebar h2 {
      margin-bottom: 30px;
    }

    .nav-section {
      display: flex;
      flex-direction: column;
    }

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

    .nav-item:hover,
    .nav-item.active {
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
      padding: 20px;
      overflow-y: auto;
    }

    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    .profile-btn {
      background-color: #d0662b;
      color: white;
      padding: 10px 20px;
      border-radius: 25px;
      font-weight: bold;
      display: flex;
      align-items: center;
      gap: 8px;
      text-decoration: none;
    }

    .card-container {
      display: flex;
      gap: 20px;
      margin-bottom: 30px;
    }

    .card {
      background-color: #d76c2d;
      color: white;
      padding: 20px;
      border-radius: 12px;
      flex: 1;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .card h3 {
      margin-bottom: 10px;
    }

    .card .value {
      font-size: 24px;
      font-weight: bold;
      margin-bottom: 10px;
    }

    .card a {
      color: white;
      font-size: 13px;
      text-decoration: underline;
    }

    .content-row {
      display: flex;
      gap: 20px;
    }

    .table-container {
      flex: 2;
    }

    .table-container h3,
    .chart-container h3 {
      margin-bottom: 10px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background-color: white;
      border-radius: 12px;
      overflow: hidden;
    }

    table th, table td {
      padding: 10px;
      text-align: center;
      border-bottom: 1px solid #ddd;
      font-size: 14px;
    }

    .chart-container {
      flex: 1;
      background-color: white;
      padding: 10px;
      border-radius: 12px;
      text-align: center;
    }

    .chart-placeholder {
      width: 100%;
      height: 150px;
      background-color: #eee;
      border-radius: 8px;
    }
</style>
</head>
<body>
<div class="container">
  <!-- Sidebar tetap sama -->
  <aside class="sidebar">
      <div>
        <h2>Taberu Bento</h2>
        <div class="nav-section">
          <a href="index.php" class="nav-item active">🏠 Dashboard</a>
          <a href="menu.php" class="nav-item">📋 Menu</a>

          <div class="section-label">Barang</div>
          <a href="stokbarang.php" class="nav-item">📦 Stock Barang</a>

          <div class="section-label">Laporan</div>
          <a href="laporan_harian.php" class="nav-item">📝 Laporan Harian</a>
          <a href="laporan_bulanan.php" class="nav-item">📊 Laporan Bulanan</a>
          <a href="laporan_stokbarang.php" class="nav-item">🗂 Laporan Stok Barang</a>
        </div>
      </div>

      <div>
        <a href="logout.php" class="nav-item">🚪 Logout</a>
      </div>
    </aside>

  <!-- Main content -->
  <main class="main">
    <header>
      <h1>Dashboard</h1>
      <a href="profil.php" class="profile-btn">👤 <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?></a>
    </header>

    <!-- Cards -->
    <div class="card-container">
      <div class="card">
        <h3>Total Stock Barang</h3>
        <div class="value"><?= number_format($totalStock, 0, ',', '.'); ?></div>
        <a href="stokbarang.php">Lihat detail</a>
      </div>
      <div class="card">
        <h3>Total Pendapatan</h3>
        <div class="value">Rp.<?= number_format($totalPendapatan, 0, ',', '.'); ?></div>
        <a href="laporan_bulanan.php">Lihat detail</a>
      </div>
    </div>

    <!-- Data Penjualan Terbaru -->
    <div class="content-row">
      <div class="table-container">
        <h3>Data Penjualan Terbaru</h3>
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Kasir</th>
              <th>Tgl Transaksi</th>
              <th>Nama Produk</th>
              <th>Kuantitas</th>
              <th>Harga</th>
              <th>Sub Total</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if ($result && $result->num_rows > 0) {
                $no = 1;
                while($row = $result->fetch_assoc()) {
                    echo "<tr>
                        <td>{$no}</td>
                        <td>" . htmlspecialchars($row['nama_kasir'], ENT_QUOTES, 'UTF-8') . "</td>
                        <td>" . htmlspecialchars($row['Tanggal'], ENT_QUOTES, 'UTF-8') . "</td>
                        <td>" . htmlspecialchars($row['Nama_Product'], ENT_QUOTES, 'UTF-8') . "</td>
                        <td>" . (int)$row['quantity'] . "</td>
                        <td>Rp." . number_format($row['HargaSatuan'], 0, ',', '.') . "</td>
                        <td>Rp." . number_format($row['SubTotal'], 0, ',', '.') . "</td>
                    </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='7'>Belum ada data penjualan.</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
</body>
</html>



