<?php
include 'koneksi.php';

// Pastikan koneksi berhasil
if (!isset($conn) || !$conn || mysqli_connect_errno()) {
    die("Koneksi database tidak tersedia: " . mysqli_connect_error());
}

// Ambil bulan & tahun dari GET atau default ke sekarang
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

// Ambil data semua produk
$queryProduk = "SELECT ID_Product, Nama_Product, Stock FROM product ORDER BY Nama_Product ASC";
$resultProduk = mysqli_query($conn, $queryProduk) or die("Query produk gagal: " . mysqli_error($conn));

$dataLaporan = [];
$totalKeluarSemua = 0;

while ($produk = mysqli_fetch_assoc($resultProduk)) {
    $idProduct = (int)$produk['ID_Product'];
    $namaProduct = $produk['Nama_Product'];
    $currentStock = (int)$produk['Stock'];

    // Barang masuk bulan ini
    $barangMasukQuery = "
        SELECT IFNULL(SUM(perubahan), 0) AS masuk
        FROM log_stok
        WHERE id_product = $idProduct
        AND perubahan > 0
        AND MONTH(tanggal) = $bulan
        AND YEAR(tanggal) = $tahun
    ";
    $barangMasuk = (int) mysqli_fetch_assoc(mysqli_query($conn, $barangMasukQuery))['masuk'];

    // Barang keluar bulan ini (penjualan langsung, termasuk paket dan ala carte)
    $queryLangsung = "
        SELECT IFNULL(SUM(dp.quantity), 0) AS keluar
        FROM detail_penjualan dp
        JOIN penjualan p ON dp.ID_Penjualan = p.ID_Penjualan
        WHERE dp.ID_Product = $idProduct
          AND MONTH(p.Tanggal) = $bulan
          AND YEAR(p.Tanggal) = $tahun
    ";
    $keluarLangsung = (int) mysqli_fetch_assoc(mysqli_query($conn, $queryLangsung))['keluar'];

    // Barang keluar karena isi paket yang terjual (hanya untuk ala carte)
    $queryIsiPaket = "
        SELECT COALESCE(SUM(dp.quantity * ip.Quantity), 0) AS keluar
        FROM detail_penjualan dp
        INNER JOIN penjualan p ON dp.ID_Penjualan = p.ID_Penjualan
        INNER JOIN isi_paket ip ON dp.ID_Product = ip.ID_Paket
        WHERE ip.ID_Product = $idProduct
          AND MONTH(p.Tanggal) = $bulan
          AND YEAR(p.Tanggal) = $tahun
    ";
    $resultIsiPaket = mysqli_query($conn, $queryIsiPaket) or die("Query isi paket gagal: " . mysqli_error($conn));
    $rowIsiPaket = mysqli_fetch_assoc($resultIsiPaket);
    $keluarDariPaket = isset($rowIsiPaket['keluar']) ? (int)$rowIsiPaket['keluar'] : 0;

    // Total barang keluar
    $barangKeluar = $keluarLangsung + $keluarDariPaket;

    // Hitung stok awal: stok saat ini + keluar - masuk
    $stokAwal = $currentStock + $barangKeluar - $barangMasuk;

    // Stok akhir
    $stokAkhir = $stokAwal + $barangMasuk - $barangKeluar;

    $totalKeluarSemua += $barangKeluar;

    $dataLaporan[] = [
        'nama' => $namaProduct,
        'stok_awal' => $stokAwal,
        'masuk' => $barangMasuk,
        'keluar' => $barangKeluar,
        'akhir' => $stokAkhir
    ];
}

function namaBulan($angka) {
    $bulan = [
        1=>'Januari','Februari','Maret','April','Mei','Juni',
        'Juli','Agustus','September','Oktober','November','Desember'
    ];
    return $bulan[$angka];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Stok Barang Bulanan</title>
<style>
/* CSS internal */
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
<link rel="stylesheet" href="style_dashboard.css">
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
        <a href="laporan_bulanan.php" class="nav-item">📊 Laporan Bulanan</a>
        <a href="laporan_stokbarang.php" class="nav-item active">🗂 Laporan Stok Barang</a>
      </div>
    </div>
  </aside>

  <main class="main">
    <header>
      <h3>Laporan Stok Barang Bulan <?= namaBulan($bulan) ?> <?= $tahun ?></h3>
      <a href="profil.php" class="profile-btn">
        <span>Profile</span> <span>👤</span>
      </a>
    </header>

    <form method="get" style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
      <select name="bulan">
        <?php for ($i = 1; $i <= 12; $i++): ?>
          <option value="<?= $i ?>" <?= ($i == $bulan ? 'selected' : '') ?>><?= namaBulan($i) ?></option>
        <?php endfor; ?>
      </select>
      <input type="number" name="tahun" value="<?= $tahun ?>" min="2000" max="2100" style="width: 80px;" />
      <button type="submit" class="btn-primary">Tampilkan</button>
      <a href="export_laporan_stokbarang.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn-success" style="margin-left: auto; text-decoration:none; padding:6px 12px; border-radius:6px; display:inline-block;">📁 Ekspor ke Excel</a>
    </form>

    <div style="overflow-x: auto; border: 1px solid #ddd; border-radius: 8px;">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Produk</th>
            <th>Stok Awal</th>
            <th>Barang Masuk</th>
            <th>Barang Keluar</th>
            <th>Stok Akhir</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($dataLaporan) > 0): $no = 1; ?>
            <?php foreach ($dataLaporan as $row): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= $row['nama'] ?></td>
                <td><?= $row['stok_awal'] ?></td>
                <td><?= $row['masuk'] ?></td>
                <td><?= $row['keluar'] ?></td>
                <td><?= $row['akhir'] ?></td>
              </tr>
            <?php endforeach; ?>
            <tr style="font-weight:bold; background:#f4f4f4;">
              <td colspan="4" style="text-align:right;">Total Barang Keluar:</td>
              <td colspan="2"><?= $totalKeluarSemua ?></td>
            </tr>
          <?php else: ?>
            <tr><td colspan="6" style="text-align: center;">Tidak ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
</body>
</html>

