<?php
session_start();
require_once 'config.php';

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Tambah produk ke keranjang
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];

    // Ambil data produk dari database
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        // Cek apakah produk sudah ada di keranjang
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] == $product_id) {
                $item['quantity'] += $quantity;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $_SESSION['cart'][] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity
            ];
        }
    }
}

// Hapus item dari keranjang
if (isset($_GET['remove_from_cart'])) {
    $index = $_GET['remove_from_cart'];
    unset($_SESSION['cart'][$index]);
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    header('Location: index.php');
    exit;
}

// Kosongkan keranjang
if (isset($_POST['clear_cart'])) {
    $_SESSION['cart'] = [];
}

// Proses pembayaran
if (isset($_POST['process_payment'])) {
    $customer_id = $_POST['customer_id'] ?: NULL;
    $cash = $_POST['cash'];
    $total_amount = array_reduce($_SESSION['cart'], function ($sum, $item) {
        return $sum + ($item['price'] * $item['quantity']);
    }, 0);

    if ($cash >= $total_amount) {
        try {
            $pdo->beginTransaction();

            // Simpan transaksi
            $stmt = $pdo->prepare("INSERT INTO transactions (customer_id, total_amount, cash, change_amount) VALUES (?, ?, ?, ?)");
            $stmt->execute([$customer_id, $total_amount, $cash, $cash - $total_amount]);
            $transaction_id = $pdo->lastInsertId();

            // Simpan item transaksi dan update stok
            foreach ($_SESSION['cart'] as $item) {
                // Simpan item transaksi
                $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$transaction_id, $item['id'], $item['quantity'], $item['price']]);

                // Update stok produk
                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['id']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            $_SESSION['success_message'] = "Transaksi berhasil! Kembalian: Rp " . number_format($cash - $total_amount, 0, ',', '.');
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "Terjadi kesalahan: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "Uang tunai tidak mencukupi!";
    }

    header('Location: index.php');
    exit;
}

// Ambil data produk untuk ditampilkan
$products_stmt = $pdo->query("SELECT * FROM products WHERE stock > 0 ORDER BY name");
$products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data pelanggan
$customers_stmt = $pdo->query("SELECT * FROM customers ORDER BY name");
$customers = $customers_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem POS UMKM</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f5f5;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
        }

        .nav-menu {
            display: flex;
            gap: 20px;
        }

        .nav-menu a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .nav-menu a:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .card h2 {
            margin-bottom: 15px;
            color: #444;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            max-height: 400px;
            overflow-y: auto;
            padding: 10px 0;
        }

        .product-item {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid #e0e0e0;
        }

        .product-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .product-name {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .product-price {
            color: #667eea;
            font-weight: bold;
        }

        .product-stock {
            font-size: 12px;
            color: #666;
        }

        .cart-items {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 20px;
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart-total {
            font-size: 18px;
            font-weight: bold;
            text-align: right;
            margin: 15px 0;
            padding-top: 15px;
            border-top: 2px solid #eee;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-success {
            background: #2ecc71;
            color: white;
        }

        .btn-success:hover {
            background: #27ae60;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f0f0f0;
            cursor: pointer;
            border: none;
        }

        .quantity-input {
            width: 50px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 5px;
        }

        .payment-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div class="logo">POS UMKM</div>
                <div class="nav-menu">
                    <a href="index.php">Transaksi</a>
                    <a href="products.php">Produk</a>
                    <a href="customers.php">Pelanggan</a>
                    <a href="reports.php">Laporan</a>
                </div>
            </div>
        </header>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php
                echo $_SESSION['success_message'];
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php
                echo $_SESSION['error_message'];
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="main-content">
            <div class="card">
                <h2>Daftar Produk</h2>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-item" onclick="addToCart(<?php echo $product['id']; ?>)">
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <div class="product-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></div>
                            <div class="product-stock">Stok: <?php echo $product['stock']; ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <h2>Keranjang Belanja</h2>
                <div class="cart-items">
                    <?php if (empty($_SESSION['cart'])): ?>
                        <p>Keranjang kosong</p>
                    <?php else: ?>
                        <?php
                        $total = 0;
                        foreach ($_SESSION['cart'] as $index => $item):
                            $subtotal = $item['price'] * $item['quantity'];
                            $total += $subtotal;
                        ?>
                            <div class="cart-item">
                                <div class="cart-item-details">
                                    <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div class="product-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?> x <?php echo $item['quantity']; ?></div>
                                </div>
                                <div class="cart-item-actions">
                                    <span>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                                    <a href="index.php?remove_from_cart=<?php echo $index; ?>" class="btn btn-danger">Hapus</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if (!empty($_SESSION['cart'])): ?>
                    <div class="cart-total">
                        Total: Rp <?php echo number_format($total, 0, ',', '.'); ?>
                    </div>

                    <form method="post">
                        <div class="form-group">
                            <label for="customer_id">Pelanggan (Opsional)</label>
                            <select name="customer_id" id="customer_id" class="form-control">
                                <option value="">- Pilih Pelanggan -</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['id']; ?>"><?php echo htmlspecialchars($customer['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="payment-section">
                            <div class="form-group">
                                <label for="cash">Uang Tunai</label>
                                <input type="number" name="cash" id="cash" class="form-control" min="<?php echo $total; ?>" required>
                            </div>

                            <div class="form-group">
                                <button type="submit" name="process_payment" class="btn btn-success btn-block">Proses Pembayaran</button>
                            </div>
                        </div>
                    </form>

                    <form method="post">
                        <button type="submit" name="clear_cart" class="btn btn-danger">Kosongkan Keranjang</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function addToCart(productId) {
            const quantity = prompt('Masukkan jumlah:', '1');
            if (quantity && !isNaN(quantity) && quantity > 0) {
                // Buat form dan kirim permintaan POST
                const form = document.createElement('form');
                form.method = 'post';
                form.action = '';

                const productIdInput = document.createElement('input');
                productIdInput.type = 'hidden';
                productIdInput.name = 'product_id';
                productIdInput.value = productId;

                const quantityInput = document.createElement('input');
                quantityInput.type = 'hidden';
                quantityInput.name = 'quantity';
                quantityInput.value = quantity;

                const submitInput = document.createElement('input');
                submitInput.type = 'hidden';
                submitInput.name = 'add_to_cart';
                submitInput.value = '1';

                form.appendChild(productIdInput);
                form.appendChild(quantityInput);
                form.appendChild(submitInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Fokus ke input uang tunai saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const cashInput = document.getElementById('cash');
            if (cashInput) {
                cashInput.focus();
            }
        });
    </script>
</body>

</html>