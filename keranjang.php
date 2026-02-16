<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Keranjang - Taberu Bento</title>
  <style>
    body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 1rem; background-color: #fffaf7; }
    h1 { color: #d35400; text-align: center; }
    .cart-item { border-bottom: 1px solid #ccc; padding: 10px 0; display: flex; justify-content: space-between; }
    .cart-summary { margin-top: 20px; text-align: right; font-size: 18px; font-weight: bold; }
    .button { display: block; width: fit-content; margin: 20px auto 10px; background-color: #d35400; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; text-align: center; cursor: pointer; border: none; font-weight: bold; }
    .button.hidden { display: none; }
    .overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 999; }
    .overlay.hidden { display: none; }
    .popup { background-color: white; padding: 30px; border-radius: 12px; text-align: center; max-width: 400px; width: 100%; }
    .payment-options { display: flex; justify-content: center; gap: 16px; margin-top: 20px; margin-bottom: 20px; }
    .payment-option-btn { padding: 10px 20px; border-radius: 8px; border: none; background-color: #d0662b; color: white; cursor: pointer; font-weight: bold; }
    .confirm-btn { background-color: green; color: white; padding: 10px 20px; border-radius: 8px; border: none; font-weight: bold; cursor: pointer; }
    .close-btn { background-color: #ccc; color: #333; padding: 8px 14px; margin-top: 12px; border: none; border-radius: 6px; cursor: pointer; }
    .popup h2 { margin-bottom: 15px; }
  </style>
</head>
<body>
  <h1>Keranjang Anda</h1>
  <div id="cartItems"></div>
  <div class="cart-summary" id="cartTotal"></div>
  <button id="proceedPayment" class="button hidden">Lanjut ke Pembayaran</button>
  <a id="backToMenu" class="button" href="menu.php">Kembali ke Menu</a>

  <!-- Popup Metode Pembayaran -->
  <div class="overlay hidden" id="paymentOverlay">
    <div class="popup">
      <h2>Pilih Metode Pembayaran</h2>
      <div class="payment-options">
        <button class="payment-option-btn" onclick="selectPayment('QRIS')">QRIS</button>
        <button class="payment-option-btn" onclick="selectPayment('Cash')">Cash</button>
      </div>
      <button class="close-btn" onclick="closePopup('paymentOverlay')">Batal</button>
    </div>
  </div>

  <!-- Popup Konfirmasi -->
  <div class="overlay hidden" id="confirmOverlay">
    <div class="popup">
      <h2>Konfirmasi Pembayaran</h2>
      <p>Anda memilih pembayaran via <strong id="selectedMethod">-</strong>.</p>
      <button class="confirm-btn" onclick="finishPayment()">Konfirmasi Pembayaran</button>
      <button class="close-btn" onclick="closePopup('confirmOverlay')">Batal</button>
    </div>
  </div>

  <!-- Popup Selesai -->
  <div class="overlay hidden" id="finishOverlay">
    <div class="popup">
      <h2>Pembayaran Berhasil!</h2>
      <p>Terima kasih telah berbelanja.</p>
      <p>Mengalihkan ke Dashboard...</p>
    </div>
  </div>

  <!-- Form tersembunyi -->
  <form id="paymentForm" action="simpan_penjualan.php" method="POST" style="display: none;">
    <input type="hidden" name="metode" id="formMetode">
    <input type="hidden" name="total" id="formTotal">
    <input type="hidden" name="items" id="formItems">
  </form>

  <script>
    const cart = JSON.parse(localStorage.getItem('keranjang')) || { items: {}, totalItems: 0, totalPrice: 0 };
    let selectedPaymentMethod = '';

    function renderCart() {
      const cartItemsDiv = document.getElementById('cartItems');
      const cartTotalDiv = document.getElementById('cartTotal');
      const proceedBtn = document.getElementById('proceedPayment');

      cartItemsDiv.innerHTML = '';
      let hasItems = false;

      for (let itemName in cart.items) {
        const item = cart.items[itemName];
        if (item.quantity > 0) {
          hasItems = true;
          const div = document.createElement('div');
          div.className = 'cart-item';
          div.innerHTML = `<span>${itemName} x${item.quantity}</span><span>Rp ${(item.quantity * item.price).toLocaleString('id-ID')}</span>`;
          cartItemsDiv.appendChild(div);
        }
      }

      cartTotalDiv.textContent = `Total: Rp ${cart.totalPrice.toLocaleString('id-ID')}`;
      proceedBtn.classList.toggle('hidden', !hasItems);
    }

    function selectPayment(method) {
      selectedPaymentMethod = method;
      document.getElementById('selectedMethod').textContent = method;
      closePopup('paymentOverlay');
      document.getElementById('confirmOverlay').classList.remove('hidden');
    }

    function finishPayment() {
      if (!selectedPaymentMethod) {
        alert("Silakan pilih metode pembayaran terlebih dahulu.");
        return;
      }

      const items = [];
      for (let itemName in cart.items) {
        const item = cart.items[itemName];
        if (item.quantity > 0) {
          items.push(`${item.id},${itemName},${item.price},${item.quantity}`);
        }
      }

      document.getElementById("formMetode").value = selectedPaymentMethod;
      document.getElementById("formTotal").value = cart.totalPrice;
      document.getElementById("formItems").value = items.join(';');

      document.getElementById("paymentForm").submit();
    }

    function closePopup(id) {
      document.getElementById(id).classList.add('hidden');
    }

    document.getElementById('proceedPayment').onclick = () => {
      document.getElementById('paymentOverlay').classList.remove('hidden');
    };

    renderCart();
  </script>
</body>
</html>
