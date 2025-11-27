<?php
session_start();
require_once 'config.php';

// Ambil parameter tanggal untuk filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Query untuk laporan penjualan
$sales_stmt = $pdo->prepare("
    SELECT t.*, c.name as customer_name 
    FROM transactions t 
    LEFT JOIN customers c ON t.customer_id = c.id 
    WHERE DATE(t.transaction_date) BETWEEN ? AND ? 
    ORDER BY t.transaction_date DESC
");
$sales_stmt->execute([$start_date, $end_date]);
$transactions = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung total penjualan
$total_sales = 0;
foreach ($transactions as $transaction) {
    $total_sales += $transaction['total_amount'];
}

// Query untuk produk terlaris
$popular_products_stmt = $pdo->prepare("
    SELECT p.name, SUM(ti.quantity) as total_sold
    FROM transaction_items ti
    JOIN products p ON ti.product_id = p.id
    JOIN transactions t ON ti.transaction_id = t.id
    WHERE DATE(t.transaction_date) BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 10
");
$popular_products_stmt->execute([$start_date, $end_date]);
$popular_products = $popular_products_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - POS UMKM</title>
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

        <div class="main-content">
            <div class="card">
                <h2>Filter Laporan</h2>
                <form method="get">
                    <div class="form-group">
                        <label for="start_date">Tanggal Mulai</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="form-group">
                        <label for="end_date">Tanggal Akhir</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="<?php echo $end_date; ?>">
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="reports.php" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Ringkasan Penjualan</h2>
                <div class="summary-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <div class="summary-card" style="background: #e8f5e8; padding: 15px; border-radius: 8px; text-align: center;">
                        <h3>Total Transaksi</h3>
                        <p style="font-size: 24px; font-weight: bold; color: #2ecc71;"><?php echo count($transactions); ?></p>
                    </div>
                    <div class="summary-card" style="background: #e8f4fd; padding: 15px; border-radius: 8px; text-align: center;">
                        <h3>Total Penjualan</h3>
                        <p style="font-size: 24px; font-weight: bold; color: #3498db;">Rp <?php echo number_format($total_sales, 0, ',', '.'); ?></p>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>Produk Terlaris</h2>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama Produk</th>
                                <th>Terjual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($popular_products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo $product['total_sold']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h2>Riwayat Transaksi</h2>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Total</th>
                                <th>Tunai</th>
                                <th>Kembalian</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($transaction['transaction_date'])); ?></td>
                                    <td><?php echo $transaction['customer_name'] ?: '-'; ?></td>
                                    <td>Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format($transaction['cash'], 0, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format($transaction['change_amount'], 0, ',', '.'); ?></td>
                                    <td>
                                        <a href="transaction_detail.php?id=<?php echo $transaction['id']; ?>" class="btn btn-primary">Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>

</html>