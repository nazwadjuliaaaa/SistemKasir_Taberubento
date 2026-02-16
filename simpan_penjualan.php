<?php
require_once 'koneksi.php';
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');

/**
 * Normalisasi satu item cart menjadi:
 * ['id' => int, 'jumlah' => int, 'harga' => float, 'nama' => string]
 */
function normalize_item(array $it): ?array {
    // kemungkinan nama key yang dipakai di frontend
    $id     = $it['id'] ?? $it['ID_Product'] ?? $it['product_id'] ?? null;
    $qty    = $it['jumlah'] ?? $it['quantity'] ?? $it['qty'] ?? null;
    $harga  = $it['harga'] ?? $it['price'] ?? $it['harga_satuan'] ?? 0;
    $nama   = $it['nama'] ?? $it['name'] ?? '';

    if ($id === null || $qty === null) return null;

    $id = (int)$id; $qty = (int)$qty; $harga = (float)$harga;
    if ($id <= 0 || $qty <= 0) return null;

    return ['id'=>$id,'jumlah'=>$qty,'harga'=>$harga,'nama'=>$nama];
}

/**
 * Ambil keranjang dari berbagai format payload.
 * - JSON: keranjang / cart / items / produk
 * - form-urlencoded: items="id,nama,harga,jumlah"
 */
function get_cart(): array {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    // 1) JSON
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);

        $rawCart = $data['keranjang'] ?? $data['cart'] ?? $data['items'] ?? $data['produk'] ?? null;

        // bisa jadi string JSON di dalam field
        if (is_string($rawCart)) {
            $tmp = json_decode($rawCart, true);
            if (is_array($tmp)) $rawCart = $tmp;
        }

        $cart = [];
        if (is_array($rawCart)) {
            foreach ($rawCart as $it) {
                $n = normalize_item((array)$it);
                if ($n) $cart[] = $n;
            }
        }
        return $cart;
    }

    // 2) x-www-form-urlencoded
    if (stripos($contentType, 'application/x-www-form-urlencoded') !== false) {
        // dukung "items=10,SET1,20000,1"
        if (!empty($_POST['items']) && is_string($_POST['items'])) {
            $p = explode(',', $_POST['items']);
            if (count($p) >= 4) {
                return [[
                    'id'     => (int)$p[0],
                    'nama'   => (string)$p[1],
                    'harga'  => (float)$p[2],
                    'jumlah' => (int)$p[3],
                ]];
            }
        }
        // dukung "cart" / "keranjang" dikirim sebagai JSON string
        foreach (['keranjang','cart','items','produk'] as $k) {
            if (!empty($_POST[$k])) {
                $tmp = json_decode($_POST[$k], true);
                if (is_array($tmp)) {
                    $cart = [];
                    foreach ($tmp as $it) {
                        $n = normalize_item((array)$it);
                        if ($n) $cart[] = $n;
                    }
                    return $cart;
                }
            }
        }
    }

    // 3) fallback: coba baca body sebagai JSON walau header tak sesuai
    $raw = file_get_contents('php://input');
    if ($raw) {
        $data = json_decode($raw, true);
        if (is_array($data)) {
            $rawCart = $data['keranjang'] ?? $data['cart'] ?? $data['items'] ?? $data['produk'] ?? null;
            if (is_array($rawCart)) {
                $cart = [];
                foreach ($rawCart as $it) {
                    $n = normalize_item((array)$it);
                    if ($n) $cart[] = $n;
                }
                return $cart;
            }
        }
    }

    return [];
}

$cart = get_cart();
if (!$cart) {
    echo json_encode(["status"=>"error","message"=>"Data keranjang kosong"]);
    exit;
}

try {
    $conn->begin_transaction();

    // === Simpan header penjualan (minimal Tanggal) ===
    $tanggal = date('Y-m-d');
    $stmtPenj = $conn->prepare("INSERT INTO penjualan (Tanggal) VALUES (?)");
    $stmtPenj->bind_param("s", $tanggal);
    if (!$stmtPenj->execute()) {
        throw new Exception("Gagal menyimpan penjualan: ".$conn->error);
    }
    $idPenjualan = $conn->insert_id;
    $stmtPenj->close();

    // siapkan statement yang akan dipakai berulang
    $stmtDetail   = $conn->prepare("INSERT INTO detail_penjualan (ID_Penjualan, ID_Product, quantity, HargaSatuan) VALUES (?,?,?,?)");
    $stmtSelStok  = $conn->prepare("SELECT Stock FROM product WHERE ID_Product = ? FOR UPDATE");
    $stmtUpdStok  = $conn->prepare("UPDATE product SET Stock = Stock - ? WHERE ID_Product = ?");
    $stmtIsiPaket = $conn->prepare("
        SELECT ip.ID_Product AS ID_Komponen, ip.quantity AS QtyPerPaket, pr.Nama_Product, pr.Stock
        FROM isi_paket ip
        JOIN product pr ON pr.ID_Product = ip.ID_Product
        WHERE ip.ID_Paket = ?
        FOR UPDATE
    ");

    foreach ($cart as $item) {
        $idProduct   = (int)$item['id'];
        $jumlahBeli  = (int)$item['jumlah'];
        $hargaSatuan = (float)$item['harga'];

        // 1) simpan detail
        $stmtDetail->bind_param("iiid", $idPenjualan, $idProduct, $jumlahBeli, $hargaSatuan);
        if (!$stmtDetail->execute()) {
            throw new Exception("Gagal menyimpan detail penjualan: ".$conn->error);
        }

        // 2) cek apakah ini PAKET (ada komponen di isi_paket)
        $stmtIsiPaket->bind_param("i", $idProduct);
        $stmtIsiPaket->execute();
        $resIsi = $stmtIsiPaket->get_result();

        if ($resIsi && $resIsi->num_rows > 0) {
            // ===== PAKET =====
            // (opsional) kurangi stok "produk paket" kalau memang kalian memelihara stok paket
            // - jika stok paket kalian selalu 0 dan dihitung dari komponen, baris berikut bisa dikomentari.
            $stmtSelStok->bind_param("i", $idProduct);
            $stmtSelStok->execute();
            $rP = $stmtSelStok->get_result();
            if ($rP && $rP->num_rows) {
                $stokPaket = (int)$rP->fetch_assoc()['Stock'];
                if ($stokPaket < $jumlahBeli) {
                    // tidak cukup stok paket (jika memang dikelola), boleh dijadikan warning tapi kita utamakan validasi komponen
                    // throw new Exception("Stok paket tidak cukup untuk ID $idProduct");
                }
                // Kurangi stok paket (hapus jika tidak ingin mengelola stok paket)
                $stmtUpdStok->bind_param("ii", $jumlahBeli, $idProduct);
                $stmtUpdStok->execute();
            }

            // Validasi semua komponen cukup
            $komponen = [];
            while ($row = $resIsi->fetch_assoc()) {
                $idKomp   = (int)$row['ID_Komponen'];
                $qtyPer   = (int)$row['QtyPerPaket'];
                $need     = $qtyPer * $jumlahBeli;

                // lock & cek stok komponen
                $stmtSelStok->bind_param("i", $idKomp);
                $stmtSelStok->execute();
                $rs = $stmtSelStok->get_result();
                if (!$rs || $rs->num_rows === 0) {
                    throw new Exception("Komponen paket tidak ditemukan (ID=$idKomp).");
                }
                $stokKomp = (int)$rs->fetch_assoc()['Stock'];
                if ($stokKomp < $need) {
                    throw new Exception("Stok tidak cukup untuk komponen paket: {$row['Nama_Product']} (butuh $need, tersedia $stokKomp).");
                }

                $komponen[] = ['id'=>$idKomp,'need'=>$need];
            }

            // Kurangi stok setiap komponen
            foreach ($komponen as $k) {
                $stmtUpdStok->bind_param("ii", $k['need'], $k['id']);
                if (!$stmtUpdStok->execute()) {
                    throw new Exception("Gagal mengurangi stok komponen paket (ID={$k['id']}): ".$conn->error);
                }
            }
        } else {
            // ===== ALA CARTE =====
            // lock & cek stok
            $stmtSelStok->bind_param("i", $idProduct);
            $stmtSelStok->execute();
            $rs = $stmtSelStok->get_result();
            if (!$rs || $rs->num_rows === 0) {
                throw new Exception("Produk tidak ditemukan (ID=$idProduct).");
            }
            $stokNow = (int)$rs->fetch_assoc()['Stock'];
            if ($stokNow < $jumlahBeli) {
                throw new Exception("Stok tidak cukup untuk produk (ID=$idProduct).");
            }
            // kurangi stok
            $stmtUpdStok->bind_param("ii", $jumlahBeli, $idProduct);
            if (!$stmtUpdStok->execute()) {
                throw new Exception("Gagal mengurangi stok produk (ID=$idProduct): ".$conn->error);
            }
        }
    }

    // commit
    $conn->commit();

    // Jika request dari form, redirect; kalau dari fetch, balas JSON.
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/x-www-form-urlencoded') !== false) {
        header("Location: menu.php");
        exit;
    } else {
        echo json_encode(["status"=>"success","message"=>"Transaksi berhasil. Stok diperbarui."]);
    }

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
} finally {
    $conn->close();
}
