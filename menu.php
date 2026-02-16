<?php
// Koneksi ke database
$host = "localhost";
$user = "root";
$password = "";
$db = "taberu_database";

$conn = new mysqli($host, $user, $password, $db);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil data produk
$sql = "SELECT * FROM product";
$result = $conn->query($sql);

// Simpan hasil ke array untuk digunakan di JavaScript
$products = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Menu - TaberuBento</title>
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
      display: flex;
      flex-direction: column;
    }

    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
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
    }

    .search-bar button {
      background-color: #d0662b;
      color: white;
      padding: 10px 15px;
      border: none;
      border-radius: 0 25px 25px 0;
      cursor: pointer;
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
      cursor: pointer;
    }

    .menu-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
      gap: 16px;
      flex: 1;
      overflow-y: auto;
      max-height: calc(100vh - 180px);
      padding-right: 5px;
    }

    .menu-item {
      background-color: #f4a660;
      padding: 10px;
      border-radius: 12px;
      text-align: center;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      cursor: pointer;
    }

    .menu-item img {
      width: 100%;
      height: 90px;
      object-fit: cover;
      border-radius: 6px;
    }

    .menu-item h4 {
      margin: 8px 0 4px;
      font-size: 14px;
    }

    .menu-item p {
      font-weight: bold;
      font-size: 13px;
    }

    .popup {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background-color: #f4a660;
      border-radius: 20px;
      padding: 30px;
      width: 400px;
      box-shadow: 0 8px 16px rgba(0,0,0,0.2);
      display: none;
      flex-direction: column;
      gap: 16px;
      z-index: 1000;
    }

    .popup h3 {
      font-size: 24px;
      font-weight: bold;
    }

    .popup ul {
      list-style: none;
      font-size: 16px;
    }

    .popup ul li {
      margin: 6px 0;
    }

    .popup-close {
      background: none;
      border: none;
      color: white;
      font-size: 16px;
      align-self: flex-end;
      cursor: pointer;
    }

    .cart-bar {
      margin-top: 16px;
      padding: 12px 20px;
      background-color: #d0662b;
      color: white;
      font-weight: bold;
      border-radius: 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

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

      .menu-grid {
        grid-template-columns: repeat(2, 1fr);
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
          <a href="menu.php" class="nav-item active">📋 Menu</a>

          <div class="section-label">Barang</div>
          <a href="stokbarang.php" class="nav-item">📦 Stock Barang</a>

          <div class="section-label">Laporan</div>
          <a href="laporan_harian.php" class="nav-item">📝 Laporan Harian</a>
          <a href="laporan_bulanan.php" class="nav-item">📊 Laporan Bulanan</a>
          <a href="laporan_stokbarang.php" class="nav-item">🗂 Laporan Stok Barang</a>
        </div>
      </div>
    </aside>

    <main class="main">
      <header>
        <div class="search-bar">
          <input type="text" id="searchInput" placeholder="Cari menu...">
          <button onclick="filterMenu()">Cari</button>
        </div>
        <div class="profile-btn" onclick="location.href='profil.php'">👤 Profil</div>
      </header>

      <section class="menu-grid" id="menuGrid">
        <!-- Menu items akan diisi oleh JavaScript -->
      </section>

      <div class="popup" id="popup">
        <button class="popup-close" onclick="closePopup()">✖</button>
        <h3 id="popupTitle"></h3>
        <ul id="popupList"></ul>
      </div>

      <div class="cart-bar" id="cartBar">
        <span>Total Item: 0</span>
        <span>Total Harga: Rp 0</span>
      </div>
    </main>
  </div>

<script>
  const productData = <?php echo json_encode($products); ?>;
  let cart = JSON.parse(localStorage.getItem("keranjang")) || {
    items: {},
    totalItems: 0,
    totalPrice: 0
  };

  const menuGrid = document.getElementById("menuGrid");

  function renderMenu(products) {
    menuGrid.innerHTML = "";
    products.forEach(product => {
      const div = document.createElement("div");
      div.className = "menu-item";
      div.innerHTML = `
        <img src="images/${product.Nama_Product.toLowerCase().replace(/ /g, "_")}.jpg" onerror="this.src='images/default.jpg'" alt="${product.Nama_Product}">
        <h4>${product.Nama_Product}</h4>
        <p>Rp. ${Number(product.Harga).toLocaleString()}</p>
      `;
      div.onclick = () => showPopup(product);
      menuGrid.appendChild(div);
    });
  }

  function showPopup(product) {
    const popup = document.getElementById("popup");
    const popupTitle = document.getElementById("popupTitle");
    const popupList = document.getElementById("popupList");
    popupTitle.textContent = product.Nama_Product;
    popupList.innerHTML = `<li>Harga: Rp. ${Number(product.Harga).toLocaleString()}</li>`;

    popup.querySelectorAll("div.popup-controls").forEach(el => el.remove());

    const controlWrapper = document.createElement("div");
    controlWrapper.className = "popup-controls";
    controlWrapper.style.display = "flex";
    controlWrapper.style.gap = "10px";

    const addButton = document.createElement("button");
    addButton.textContent = "+";
    addButton.style = "padding:10px;border-radius:12px;border:none;background-color:#d0662b;color:white;cursor:pointer";
    addButton.onclick = () => {
      addToCart(product.Nama_Product, product.Harga, product.ID_Product);
      closePopup();
    };

    const removeButton = document.createElement("button");
    removeButton.textContent = "−";
    removeButton.style = "padding:10px;border-radius:12px;border:none;background-color:#a04020;color:white;cursor:pointer";
    removeButton.onclick = () => {
      removeFromCart(product.Nama_Product);
      closePopup();
    };

    controlWrapper.appendChild(addButton);
    controlWrapper.appendChild(removeButton);
    popup.appendChild(controlWrapper);

    popup.style.display = "flex";
  }

  function closePopup() {
    const popup = document.getElementById("popup");
    popup.style.display = "none";
  }

  function addToCart(name, price, id) {
    price = parseInt(price);
    if (!cart.items[name]) {
      cart.items[name] = {
        id: id, // Tambahkan ID produk
        quantity: 1,
        price: price
      };
    } else {
      cart.items[name].quantity += 1;
    }
    cart.totalItems += 1;
    cart.totalPrice += price;
    updateCartBar();
  }

  function removeFromCart(name) {
    if (cart.items[name]) {
      cart.totalItems -= 1;
      cart.totalPrice -= cart.items[name].price;
      cart.items[name].quantity -= 1;
      if (cart.items[name].quantity <= 0) {
        delete cart.items[name];
      }
      updateCartBar();
    }
  }

  function updateCartBar() {
    const cartBar = document.getElementById("cartBar");

    cartBar.innerHTML = `
      <span>Total Item: ${cart.totalItems}</span>
      <button 
        onclick="lihatKeranjang()" 
        style="
          margin-left: 10px; 
          padding: 6px 12px; 
          background-color: white; 
          color: #d0662b; 
          border: 1px solid #d0662b; 
          border-radius: 8px; 
          font-weight: bold; 
          cursor: pointer;">
        Lihat Keranjang
      </button>
      <span>Total Harga: Rp ${cart.totalPrice.toLocaleString()}</span>
    `;

    localStorage.setItem("keranjang", JSON.stringify(cart));
  }

  function lihatKeranjang() {
    localStorage.setItem("keranjang", JSON.stringify(cart));
    window.location.href = "keranjang.php";
  }

  function filterMenu() {
    const keyword = document.getElementById("searchInput").value.toLowerCase();
    const filtered = productData.filter(p => p.Nama_Product.toLowerCase().includes(keyword));
    renderMenu(filtered);
  }

  renderMenu(productData);
  updateCartBar();
</script>

</body>
</html>
