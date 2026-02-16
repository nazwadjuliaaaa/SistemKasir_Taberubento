<?php
include 'koneksi.php'; // ini memuat $conn

if (!isset($conn) || !$conn) {
    die("Koneksi database tidak tersedia.");
}

$hari = $_GET['hari'] ?? date('j');
$bulan = $_GET['bulan'] ?? date('n');
$tahun = $_GET['tahun'] ?? date('Y');

$tanggalDipilih = sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);

// Ambil data penjualan berdasarkan input
$query = "SELECT 
            p.Tanggal, 
            pr.Nama_Product, 
            dp.quantity, 
            dp.HargaSatuan,
            (dp.quantity * dp.HargaSatuan) AS SubTotal
          FROM penjualan p
          JOIN detail_penjualan dp ON p.ID_Penjualan = dp.ID_Penjualan
          JOIN product pr ON dp.ID_Product = pr.ID_Product
          WHERE DATE(p.Tanggal) = '$tanggalDipilih'
          ORDER BY p.Tanggal DESC";

$result = mysqli_query($conn, $query);

// Total pendapatan
$queryTotal = "SELECT SUM(dp.quantity * dp.HargaSatuan) AS Total
               FROM penjualan p
               JOIN detail_penjualan dp ON p.ID_Penjualan = dp.ID_Penjualan
               WHERE DATE(p.Tanggal) = '$tanggalDipilih'";
$totalResult = mysqli_query($conn, $queryTotal);
$totalRow = mysqli_fetch_assoc($totalResult);
$totalPendapatan = $totalRow['Total'] ?? 0;

function generateOptions($start, $end, $selected) {
  $out = '';
  for ($i = $start; $i <= $end; $i++) {
    $sel = ($i == $selected) ? 'selected' : '';
    $out .= "<option value='$i' $sel>$i</option>";
  }
  return $out;
}
function namaBulan($angka) {
  $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  return $bulan[$angka];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Harian</title>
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
        <a href="laporan_harian.php" class="nav-item active">📝 Laporan Harian</a>
        <a href="laporan_bulanan.php" class="nav-item">📊 Laporan Bulanan</a>
        <a href="laporan_stokbarang.php" class="nav-item">🗂 Laporan Stok Barang</a>
      </div>
    </div>
  </aside>

  <main class="main">
    <header>
      <h3>Data Penjualan Harian</h3>
      <a href="profil.php" class="profile-btn">
        <span>Profile</span> <span>👤</span>
      </a>
    </header>

    <form method="get" style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
      <select name="hari">
        <?= generateOptions(1, 31, $hari); ?>
      </select>
      <select name="bulan">
        <?php for ($i = 1; $i <= 12; $i++): ?>
          <option value="<?= $i ?>" <?= ($i == $bulan ? 'selected' : '') ?>><?= namaBulan($i) ?></option>
        <?php endfor; ?>
      </select>
      <input type="number" name="tahun" value="<?= $tahun ?>" min="2000" max="2100" style="width: 80px;" />
      <button type="submit" class="btn-primary">Tampilkan Laporan</button>
      <button type="button" class="btn-success" style="margin-left: auto;">📁 Ekspor ke Excel</button>
    </form>

    <div style="overflow-x: auto; border: 1px solid #ddd; border-radius: 8px;">
      <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal Transaksi</th>
                <th>Produk</th>
                <th>Jumlah Beli</th>
                <th>Harga Satuan</th>
                <th>Sub Total</th>
            </tr>
        </thead>
        <tbody>
         <?php if (mysqli_num_rows($result) > 0): 
            $no = 1;
            while($row = mysqli_fetch_assoc($result)): ?>
             <tr>
                <td><?= $no++; ?></td>
                <td><?= $row['Tanggal']; ?></td>
                <td><?= $row['Nama_Product']; ?></td>
                <td><?= $row['quantity']; ?></td>
                <td>Rp. <?= number_format($row['HargaSatuan'], 0, ',', '.'); ?></td>
                <td>Rp. <?= number_format($row['SubTotal'], 0, ',', '.'); ?></td>
             </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="6" style="text-align: center;">Tidak ada data tersedia</td></tr>
        <?php endif; ?>
       </tbody>
      </table>
    </div>

    <div style="text-align: right; margin-top: 10px; font-weight: bold;">
      Total Pendapatan: Rp. <?= number_format($totalPendapatan, 0, ',', '.'); ?>
    </div>

    <div class="pagination">
      <button>&lt;</button>
      <button class="active">1</button>
      <button>2</button>
      <button>3</button>
      <button>&gt;</button>
    </div>
  </main>
</div>
</body>
</html>
