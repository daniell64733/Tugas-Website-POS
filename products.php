<?php
session_start();
require_once 'config.php';

// Tambah produk baru
if (isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $barcode = $_POST['barcode'];

    $stmt = $pdo->prepare("INSERT INTO products (name, price, stock, barcode) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$name, $price, $stock, $barcode])) {
        $_SESSION['success_message'] = "Produk berhasil ditambahkan!";
    } else {
        $_SESSION['error_message'] = "Gagal menambahkan produk!";
    }
    header('Location: products.php');
    exit;
}

// Update produk
if (isset($_POST['update_product'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $barcode = $_POST['barcode'];

    $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ?, barcode = ? WHERE id = ?");
    if ($stmt->execute([$name, $price, $stock, $barcode, $id])) {
        $_SESSION['success_message'] = "Produk berhasil diperbarui!";
    } else {
        $_SESSION['error_message'] = "Gagal memperbarui produk!";
    }
    header('Location: products.php');
    exit;
}

// Hapus produk
if (isset($_GET['delete_product'])) {
    $id = $_GET['delete_product'];

    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['success_message'] = "Produk berhasil dihapus!";
    } else {
        $_SESSION['error_message'] = "Gagal menghapus produk!";
    }
    header('Location: products.php');
    exit;
}

// Ambil data produk
$products_stmt = $pdo->query("SELECT * FROM products ORDER BY name");
$products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - POS UMKM</title>
    <link rel="stylesheet" href="style.css">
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
                <h2>Tambah Produk Baru</h2>
                <form method="post">
                    <div class="form-group">
                        <label for="name">Nama Produk</label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="price">Harga</label>
                        <input type="number" name="price" id="price" class="form-control" min="0" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="stock">Stok</label>
                        <input type="number" name="stock" id="stock" class="form-control" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="barcode">Barcode (Opsional)</label>
                        <input type="text" name="barcode" id="barcode" class="form-control">
                    </div>
                    <div class="form-group">
                        <button type="submit" name="add_product" class="btn btn-primary">Tambah Produk</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Daftar Produk</h2>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Barcode</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></td>
                                    <td><?php echo $product['stock']; ?></td>
                                    <td><?php echo $product['barcode']; ?></td>
                                    <td>
                                        <button class="btn btn-primary" onclick="editProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo $product['stock']; ?>, '<?php echo $product['barcode']; ?>')">Edit</button>
                                        <a href="products.php?delete_product=<?php echo $product['id']; ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus produk ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Produk -->
    <div id="editModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 10px; width: 500px; max-width: 90%;">
            <h2>Edit Produk</h2>
            <form method="post" id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label for="edit_name">Nama Produk</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_price">Harga</label>
                    <input type="number" name="price" id="edit_price" class="form-control" min="0" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="edit_stock">Stok</label>
                    <input type="number" name="stock" id="edit_stock" class="form-control" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit_barcode">Barcode</label>
                    <input type="text" name="barcode" id="edit_barcode" class="form-control">
                </div>
                <div class="form-group" style="display: flex; gap: 10px;">
                    <button type="submit" name="update_product" class="btn btn-primary">Update Produk</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editProduct(id, name, price, stock, barcode) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_stock').value = stock;
            document.getElementById('edit_barcode').value = barcode;
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Tutup modal saat klik di luar konten modal
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>

</html>