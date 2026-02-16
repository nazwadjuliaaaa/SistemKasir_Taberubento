<?php
include 'koneksi.php';

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Query utama untuk laporan
$query = "
  SELECT p.Tanggal, pr.Nama_Product, dp.quantity, dp.HargaSatuan, k.nama_kasir AS nama_kasir
  FROM penjualan p
  JOIN detail_penjualan dp ON p.ID_Penjualan = dp.ID_Penjualan
  JOIN product pr ON dp.ID_Product = pr.ID_Product
  JOIN kasir k ON p.ID_Kasir = k.ID_Kasir
  WHERE MONTH(p.Tanggal) = '$bulan' AND YEAR(p.Tanggal) = '$tahun'
  ORDER BY p.Tanggal DESC
";

$result = $conn->query($query);

// Hitung total pendapatan
$queryTotal = "
  SELECT SUM(dp.quantity * dp.HargaSatuan) as TotalPendapatan
  FROM penjualan p
  JOIN detail_penjualan dp ON p.ID_Penjualan = dp.ID_Penjualan
  WHERE MONTH(p.Tanggal) = '$bulan' AND YEAR(p.Tanggal) = '$tahun'
";
$totalResult = mysqli_query($conn, $queryTotal);
$total = mysqli_fetch_assoc($totalResult)['TotalPendapatan'] ?? 0;

// Daftar bulan
$daftar_bulan = [
  '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
  '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
  '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Laporan Bulanan</title>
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

    /* Sidebar */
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
      display: flex;
      flex-direction: column;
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

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 10px;
      border-bottom: 1px solid #ccc;
      text-align: left;
    }

    th {
      background-color: #f4f4f4;
    }

    select, input[type="number"] {
      padding: 6px 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
    }

    button {
      padding: 6px 12px;
      border-radius: 6px;
      border: none;
      cursor: pointer;
    }

    .btn-primary {
      background-color: #3366cc;
      color: white;
    }

    .btn-success {
      background-color: #4CAF50;
      color: white;
    }

    .pagination {
      margin-top: 20px;
      display: flex;
      justify-content: center;
      gap: 6px;
    }

    .pagination button {
      padding: 4px 10px;
      background-color: #eee;
      border: 1px solid #ccc;
    }

    .pagination .active-page {
      background-color: #d0662b;
      color: white;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .container {
        flex-direction: column;
      }

      .sidebar {
        flex-direction: row;
        width: 100%;
        justify-content: space-around;
      }

      .main {
        padding: 10px;
      }
    }
  </style>
</head>
<body>
<div class="container">
  <aside class="sidebar">
    <div>
      <h2>Taberu Bento</h2>
      <div class="nav-section">
        <a href="index.php" class="nav-item">🏠 Dashboard</a>
        <a href="menu.php" class="nav-item">📋 Menu</a>
        <div class="section-label">Barang</div>
        <a href="stokbarang.php" class="nav-item">📦 Stock Barang</a>
        <div class="section-label">Laporan</div>
        <a href="laporan_harian.php" class="nav-item">📝 Laporan Harian</a>
        <a href="laporan_bulanan.php" class="nav-item active">📊 Laporan Bulanan</a>
        <a href="laporan_stokbarang.php" class="nav-item">🗂 Laporan Stok Barang</a>
      </div>
    </div>
  </aside>

  <main class="main">
    <header>
      <h3>Laporan Penjualan Bulanan</h3>
      <a href="profil.php" class="profile-btn"><span>Profil</span> <span>👤</span></a>
    </header>

    <form method="GET" style="display:flex;gap:10px;margin-bottom:20px;">
      <select name="bulan">
        <?php foreach ($daftar_bulan as $key => $nama): ?>
          <option value="<?= $key ?>" <?= $bulan == $key ? 'selected' : '' ?>><?= $nama ?></option>
        <?php endforeach; ?>
      </select>
      <input type="number" name="tahun" value="<?= $tahun ?>" min="2000" max="2100" />
      <button class="btn-primary" type="submit">Tampilkan</button>
      <button class="btn-success" style="margin-left:auto;">📁 Ekspor Excel</button>
    </form>

    <div style="overflow-x:auto; border:1px solid #ddd; border-radius:8px;">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Tanggal Transaksi</th>
            <th>Nama Kasir</th>
            <th>Produk</th>
            <th>Jumlah Beli</th>
            <th>Harga Satuan</th>
            <th>Sub Total</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result && mysqli_num_rows($result) > 0): $no = 1; ?>
            <?php while($row = mysqli_fetch_assoc($result)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= date('d/m/Y', strtotime($row['Tanggal'])) ?></td>
                <td><?= $row['nama_kasir'] ?></td>
                <td><?= $row['Nama_Product'] ?></td>
                <td><?= $row['quantity'] ?></td>
                <td>Rp. <?= number_format($row['HargaSatuan'], 0, ',', '.') ?></td>
                <td>Rp. <?= number_format($row['quantity'] * $row['HargaSatuan'], 0, ',', '.') ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="7" style="text-align:center">Tidak ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div style="text-align:right;margin-top:10px;font-weight:bold;">
      Total Pendapatan Bulan Ini: Rp. <?= number_format($total, 0, ',', '.') ?>
    </div>
  </main>
</div>
</body>
</html>
