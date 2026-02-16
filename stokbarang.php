<?php
require_once 'koneksi.php';

/*
 Tampilkan semua baris di tabel product.
 Jika sebuah baris adalah PAKET (punya komposisi di isi_paket),
 maka 'stok' yang ditampilkan = jumlah paket maksimal yang bisa dibuat:
   MIN( product.Stock DIV isi_paket.quantity ) untuk semua komponen.
 Jika bukan paket (ala carte), pakai product.Stock apa adanya.
*/

$sql = "
SELECT
  p.ID_Product,
  p.Nama_Product,
  p.Harga,
  CASE
    WHEN EXISTS (SELECT 1 FROM isi_paket ip WHERE ip.ID_Paket = p.ID_Product)
    THEN COALESCE((
        SELECT MIN(pr.Stock DIV ip.quantity)
        FROM isi_paket ip
        JOIN product pr ON pr.ID_Product = ip.ID_Product
        WHERE ip.ID_Paket = p.ID_Product
    ), 0)
    ELSE COALESCE(p.Stock, 0)
  END AS stok_tersedia
FROM product p
ORDER BY p.Nama_Product ASC
";

$result = $conn->query($sql);
if (!$result) {
    die("Query gagal: " . $conn->error);
}

$produk_list = [];
while ($r = $result->fetch_assoc()) {
    $stokFinal = max(0, (int)$r['stok_tersedia']);

    if ($stokFinal <= 0) {
        $status = "Habis";
        $statusClass = "habis";
    } elseif ($stokFinal <= 10) {
        $status = "Hampir habis";
        $statusClass = "hampir-habis";
    } else {
        $status = "Tersedia";
        $statusClass = "tersedia";
    }

    $produk_list[] = [
        'id'          => (int)$r['ID_Product'],
        'nama'        => $r['Nama_Product'],
        'harga'       => (int)$r['Harga'],
        'stok'        => $stokFinal,
        'status'      => $status,
        'statusClass' => $statusClass,
    ];
}

// Urutkan: Habis → Hampir habis → Tersedia → lalu alfabet
usort($produk_list, function ($a, $b) {
    $prio = ['Habis' => 1, 'Hampir habis' => 2, 'Tersedia' => 3];
    if ($prio[$a['status']] === $prio[$b['status']]) {
        return strcasecmp($a['nama'], $b['nama']);
    }
    return $prio[$a['status']] - $prio[$b['status']];
});
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Stock Barang - TaberuBento</title>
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
      background-color: transparent;
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 16px;
      cursor: pointer;
      transition: background-color 0.3s, color 0.3s;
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
      letter-spacing: 1px;
    }

    .main {
      flex: 1;
      padding: 20px;
      display: flex;
      flex-direction: column;
      background-color: #fafafa;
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
      text-decoration: none;
    }

    .top-actions {
      display: flex;
      justify-content: space-between;
      margin-bottom: 15px;
      flex-wrap: wrap;
      gap: 10px;
    }

    .top-actions button {
      padding: 8px 14px;
      border: none;
      border-radius: 8px;
      color: white;
      font-weight: bold;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .btn-add {
      background-color: #27ae60;
    }

    .btn-add:hover {
      background-color: #219150;
    }

    .btn-stock {
      background-color: #2980b9;
    }

    .btn-stock:hover {
      background-color: #20608b;
    }

    .search-bar {
      display: flex;
      width: 300px;
    }

    .search-bar input {
      flex: 1;
      padding: 10px 15px;
      border: 1px solid #ccc;
      border-right: none;
      border-radius: 25px 0 0 25px;
      font-size: 14px;
    }

    .search-bar button {
      background-color: #d0662b;
      color: white;
      padding: 10px 15px;
      border: none;
      border-radius: 0 25px 25px 0;
      cursor: pointer;
      font-size: 16px;
      transition: background-color 0.3s;
    }

    .search-bar button:hover {
      background-color: #b35c23;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background-color: #fff;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 2px 8px rgb(0 0 0 / 0.1);
    }

    th, td {
      padding: 12px 16px;
      border-bottom: 1px solid #eee;
      text-align: left;
    }

    th {
      background-color: #f6f6f6;
    }

    .status.tersedia { color: green; font-weight: bold; }
    .status.hampir-habis { color: orange; font-weight: bold; }
    .status.habis { color: red; font-weight: bold; }

    .action-buttons button {
      padding: 6px 12px;
      margin-right: 6px;
      border: none;
      border-radius: 6px;
      font-weight: bold;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .edit-btn {
      background-color: #3498db;
      color: white;
    }

    .edit-btn:hover {
      background-color: #2874a6;
    }

    .delete-btn {
      background-color: #e74c3c;
      color: white;
    }

    .delete-btn:hover {
      background-color: #c0392b;
    }

    .save-btn {
      background-color: #2ecc71;
      color: white;
    }

    .pagination {
      display: flex;
      justify-content: flex-end;
      margin-top: 15px;
      gap: 5px;
    }

    .pagination button {
      padding: 6px 10px;
      border: 1px solid #ccc;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .pagination button.active {
      background-color: #d0662b;
      color: white;
      border: none;
    }

    @media (max-width: 768px) {
      body {
        flex-direction: column;
      }

      .sidebar {
        flex-direction: row;
        width: 100%;
        justify-content: space-around;
        padding: 10px 0;
      }

      .container {
        flex-direction: column;
        height: auto;
      }

      .main {
        padding: 10px;
        height: auto;
      }

      .search-bar {
        width: 100%;
      }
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

    <!-- Main Content -->
    <main class="main">
      <header>
        <h1>Dashboard</h1>
        <a href="profil.php" class="profile-btn">👤 Profile</a>
      </header>

      <div class="top-actions">
        <div>
          <button class="btn-add" onclick="window.location.href='tambahbarang.php'">+ Tambah Barang</button>
          <button class="btn-stock" onclick="window.location.href='tambahstok.php'">+ Tambah Stok</button>
        </div>
        <div class="search-bar">
          <input type="text" placeholder="Cari barang..." oninput="filterTable(this.value)" />
          <button>🔍</button>
        </div>
      </div>

      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Barang</th>
            <th>Status</th>
            <th>Stok</th>
            <th>Harga</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody id="tableBody">
          <?php
          $no = 1;
          foreach ($produk_list as $row) {
              echo "<tr>
                      <td>{$no}</td>
                      <td class='nama'>".htmlspecialchars($row['nama'])."</td>
                      <td><span class='status {$row['statusClass']}'>".$row['status']."</span></td>
                      <td>".$row['stok']."</td>
                      <td>".number_format($row['harga'], 0, ',', '.')."</td>
                      <td class='action-buttons'>
                        <button class='edit-btn' onclick='editRow(this)'>Edit</button>
                      </td>
                    </tr>";
              $no++;
          }
          ?>
        </tbody>
      </table>
    </main>
  </div>

  <script>
    function editRow(button) {
      const row = button.closest("tr");
      const namaCell = row.querySelector(".nama");
      if (button.textContent === "Edit") {
        const currentText = namaCell.textContent;
        namaCell.innerHTML = `<input type="text" value="${currentText}" style="width:100%; padding:4px;">`;
        button.textContent = "Simpan";
        button.classList.remove("edit-btn");
        button.classList.add("save-btn");
      } else {
        const input = namaCell.querySelector("input");
        namaCell.textContent = input.value;
        button.textContent = "Edit";
        button.classList.remove("save-btn");
        button.classList.add("edit-btn");
      }
    }

    function filterTable(keyword) {
      keyword = (keyword || '').toLowerCase();
      document.querySelectorAll('#tableBody tr').forEach(tr => {
        const nama = tr.querySelector('.nama')?.textContent.toLowerCase() || '';
        tr.style.display = nama.includes(keyword) ? '' : 'none';
      });
    }
  </script>
</body>
</html>
