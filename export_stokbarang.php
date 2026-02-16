<?php
include 'koneksi.php';

// Ambil bulan & tahun dari GET atau default ke sekarang
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

// Nama bulan untuk judul
function namaBulan($angka) {
    $bulan = [
        1=>'Januari','Februari','Maret','April','Mei','Juni',
        'Juli','Agustus','September','Oktober','November','Desember'
    ];
    return $bulan[$angka];
}

// Atur header agar browser mendownload sebagai Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Stok_Barang_" . namaBulan($bulan) . "_{$tahun}.xls");
header("Pragma: no-cache");
header("Expires: 0");

// Ambil data produk
$queryProduk = "SELECT ID_Product, Nama_Product, Stock FROM product ORDER BY Nama_Product ASC";
$resultProduk = mysqli_query($conn, $queryProduk) or die("Query produk gagal: " . mysqli_error($conn));

$dataLaporan = [];
$totalKeluarSemua = 0;

while ($produk = mysqli_fetch_assoc($resultProduk)) {
    $idProduct = (int)$produk['ID_Product'];
    $namaProduct = $produk['Nama_Product'];
    $currentStock = (int)$produk['Stock'];

    // Barang masuk
    $barangMasukQuery = "
        SELECT IFNULL(SUM(perubahan), 0) AS masuk
        FROM log_stok
        WHERE id_product = $idProduct
        AND perubahan > 0
        AND MONTH(tanggal) = $bulan
        AND YEAR(tanggal) = $tahun
    ";
    $barangMasuk = (int) mysqli_fetch_assoc(mysqli_query($conn, $barangMasukQuery))['masuk'];

    // Barang keluar langsung
    $queryLangsung = "
        SELECT IFNULL(SUM(dp.quantity), 0) AS keluar
        FROM detail_penjualan dp
        JOIN penjualan p ON dp.ID_Penjualan = p.ID_Penjualan
        WHERE dp.ID_Product = $idProduct
          AND MONTH(p.Tanggal) = $bulan
          AND YEAR(p.Tanggal) = $tahun
    ";
    $keluarLangsung = (int) mysqli_fetch_assoc(mysqli_query($conn, $queryLangsung))['keluar'];

    // Barang keluar dari paket
    $queryIsiPaket = "
        SELECT COALESCE(SUM(dp.quantity * ip.Quantity), 0) AS keluar
        FROM detail_penjualan dp
        INNER JOIN penjualan p ON dp.ID_Penjualan = p.ID_Penjualan
        INNER JOIN isi_paket ip ON dp.ID_Product = ip.ID_Paket
        WHERE ip.ID_Product = $idProduct
          AND MONTH(p.Tanggal) = $bulan
          AND YEAR(p.Tanggal) = $tahun
    ";
    $keluarDariPaket = (int) mysqli_fetch_assoc(mysqli_query($conn, $queryIsiPaket))['keluar'];

    $barangKeluar = $keluarLangsung + $keluarDariPaket;
    $stokAwal = $currentStock + $barangKeluar - $barangMasuk;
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

// Cetak ke format tabel Excel
echo "<table border='1'>";
echo "<tr>
        <th colspan='6'>Laporan Stok Barang Bulan " . namaBulan($bulan) . " {$tahun}</th>
      </tr>";
echo "<tr>
        <th>No</th>
        <th>Nama Produk</th>
        <th>Stok Awal</th>
        <th>Barang Masuk</th>
        <th>Barang Keluar</th>
        <th>Stok Akhir</th>
      </tr>";

$no = 1;
foreach ($dataLaporan as $row) {
    echo "<tr>
            <td>{$no}</td>
            <td>{$row['nama']}</td>
            <td>{$row['stok_awal']}</td>
            <td>{$row['masuk']}</td>
            <td>{$row['keluar']}</td>
            <td>{$row['akhir']}</td>
          </tr>";
    $no++;
}

echo "<tr style='font-weight:bold; background:#f4f4f4;'>
        <td colspan='4' style='text-align:right;'>Total Barang Keluar:</td>
        <td colspan='2'>{$totalKeluarSemua}</td>
      </tr>";
echo "</table>";
