<?php
// ============================================
// BLACK CUP CAFE - DASHBOARD
// ============================================

session_start();
require_once 'koneksi.php';
require_once 'includes/auth.php';

$current_page = 'dashboard';
$role = $_SESSION['user_role'];

// Stats
$total_menu      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM menu WHERE tersedia=1"))[0];
$total_transaksi = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM transaksi"))[0];
$total_users     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users"))[0];
$total_orders    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders"))[0];
$pending_orders  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status='pending'"))[0];

// Revenue hari ini
$rev_q = mysqli_query($conn, "SELECT COALESCE(SUM(total_bayar),0) as rev FROM transaksi WHERE DATE(created_at)=CURDATE()");
$revenue_today = mysqli_fetch_assoc($rev_q)['rev'];

// Orders terbaru
$orders_q = mysqli_query($conn, "
    SELECT o.*, u.nama as kasir_nama
    FROM orders o
    LEFT JOIN transaksi t ON t.order_id = o.id
    LEFT JOIN users u ON u.id = t.kasir_id
    ORDER BY o.created_at DESC LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — Black Cup</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="page-title">Dashboard</div>
                <div class="page-subtitle"><?= date('l, d F Y') ?></div>
            </div>
            <?php if ($role === 'admin'): ?>
            <a href="menu.php?action=add" class="btn btn-primary">+ Tambah Menu</a>
            <?php else: ?>
            <a href="kasir.php" class="btn btn-primary">🧾 Buka Kasir</a>
            <?php endif; ?>
        </div>
        <div class="content">

            <?php if ($role === 'admin'): ?>
            <!-- ADMIN STATS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Menu</div>
                    <div class="stat-value"><?= $total_menu ?></div>
                    <div class="stat-icon">☕</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Transaksi</div>
                    <div class="stat-value"><?= $total_transaksi ?></div>
                    <div class="stat-icon">💰</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total User</div>
                    <div class="stat-value"><?= $total_users ?></div>
                    <div class="stat-icon">👤</div>
                </div>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Revenue Hari Ini</div>
                    <div class="stat-value" style="font-size:18px"><?= formatRupiah($revenue_today) ?></div>
                    <div class="stat-icon">📈</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Orders</div>
                    <div class="stat-value"><?= $total_orders ?></div>
                    <div class="stat-icon">📋</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Order Pending</div>
                    <div class="stat-value" style="color:var(--caramel)"><?= $pending_orders ?></div>
                    <div class="stat-icon">⏳</div>
                </div>
            </div>

            <?php else: ?>
            <!-- KASIR STATS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Order Hari Ini</div>
                    <?php
                    $o_today = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()"))[0];
                    ?>
                    <div class="stat-value"><?= $o_today ?></div>
                    <div class="stat-icon">📋</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Menunggu Proses</div>
                    <div class="stat-value" style="color:var(--caramel)"><?= $pending_orders ?></div>
                    <div class="stat-icon">⏳</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Revenue Hari Ini</div>
                    <div class="stat-value" style="font-size:18px"><?= formatRupiah($revenue_today) ?></div>
                    <div class="stat-icon">💰</div>
                </div>
            </div>
            <div style="margin-bottom:16px;">
                <a href="kasir.php" class="btn btn-primary" style="margin-right:8px;">🧾 Proses Order</a>
                <a href="order.php" class="btn btn-secondary">📋 Lihat Semua Order</a>
            </div>
            <?php endif; ?>

            <!-- RECENT ORDERS -->
            <div class="card">
                <div class="card-title">// Order Terbaru</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Order</th>
                                <th>Pelanggan</th>
                                <th>Tipe</th>
                                <th>Pembayaran</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $has_data = false;
                        while ($row = mysqli_fetch_assoc($orders_q)):
                            $has_data = true;
                        ?>
                            <tr>
                                <td class="font-mono text-accent"><?= htmlspecialchars($row['kode_order']) ?></td>
                                <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                                <td><?= $row['tipe_pesanan'] ?></td>
                                <td><?= $row['metode_pembayaran'] ?></td>
                                <td class="font-mono"><?= formatRupiah($row['total_harga']) ?></td>
                                <td><span class="badge badge-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                                <td class="text-gray"><?= date('H:i', strtotime($row['created_at'])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                        <?php if (!$has_data): ?>
                            <tr><td colspan="7" class="empty-state">Belum ada order.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
</body>
</html>
