<?php
session_start();
require_once 'config.php';

// Tambah pelanggan baru
if (isset($_POST['add_customer'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];

    $stmt = $pdo->prepare("INSERT INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$name, $phone, $email, $address])) {
        $_SESSION['success_message'] = "Pelanggan berhasil ditambahkan!";
    } else {
        $_SESSION['error_message'] = "Gagal menambahkan pelanggan!";
    }
    header('Location: customers.php');
    exit;
}

// Update pelanggan
if (isset($_POST['update_customer'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];

    $stmt = $pdo->prepare("UPDATE customers SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?");
    if ($stmt->execute([$name, $phone, $email, $address, $id])) {
        $_SESSION['success_message'] = "Pelanggan berhasil diperbarui!";
    } else {
        $_SESSION['error_message'] = "Gagal memperbarui pelanggan!";
    }
    header('Location: customers.php');
    exit;
}

// Hapus pelanggan
if (isset($_GET['delete_customer'])) {
    $id = $_GET['delete_customer'];

    $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['success_message'] = "Pelanggan berhasil dihapus!";
    } else {
        $_SESSION['error_message'] = "Gagal menghapus pelanggan!";
    }
    header('Location: customers.php');
    exit;
}

// Ambil data pelanggan
$customers_stmt = $pdo->query("SELECT * FROM customers ORDER BY name");
$customers = $customers_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pelanggan - POS UMKM</title>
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
                <h2>Tambah Pelanggan Baru</h2>
                <form method="post">
                    <div class="form-group">
                        <label for="name">Nama Pelanggan</label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Telepon</label>
                        <input type="text" name="phone" id="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" name="email" id="email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="address">Alamat</label>
                        <textarea name="address" id="address" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <button type="submit" name="add_customer" class="btn btn-primary">Tambah Pelanggan</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Daftar Pelanggan</h2>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Telepon</th>
                                <th>Email</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($customer['name']); ?></td>
                                    <td><?php echo $customer['phone']; ?></td>
                                    <td><?php echo $customer['email']; ?></td>
                                    <td>
                                        <button class="btn btn-primary" onclick="editCustomer(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['name']); ?>', '<?php echo $customer['phone']; ?>', '<?php echo $customer['email']; ?>', '<?php echo htmlspecialchars($customer['address']); ?>')">Edit</button>
                                        <a href="customers.php?delete_customer=<?php echo $customer['id']; ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus pelanggan ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Pelanggan -->
    <div id="editModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 10px; width: 500px; max-width: 90%;">
            <h2>Edit Pelanggan</h2>
            <form method="post" id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label for="edit_name">Nama Pelanggan</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_phone">Telepon</label>
                    <input type="text" name="phone" id="edit_phone" class="form-control">
                </div>
                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control">
                </div>
                <div class="form-group">
                    <label for="edit_address">Alamat</label>
                    <textarea name="address" id="edit_address" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group" style="display: flex; gap: 10px;">
                    <button type="submit" name="update_customer" class="btn btn-primary">Update Pelanggan</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editCustomer(id, name, phone, email, address) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_address').value = address;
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