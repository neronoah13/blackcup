<?php
// ============================================
// BLACK CUP CAFE - TRANSAKSI
// ============================================

session_start();
require_once 'koneksi.php';
require_once 'includes/auth.php';

$current_page = 'transaksi';

// Filter tanggal
$tgl_dari = sanitize($conn, $_GET['dari'] ?? date('Y-m-01'));
$tgl_sampai = sanitize($conn, $_GET['sampai'] ?? date('Y-m-d'));
$search = sanitize($conn, $_GET['q'] ?? '');

$where = ["DATE(t.created_at) BETWEEN '$tgl_dari' AND '$tgl_sampai'"];
if ($search) $where[] = "(o.kode_order LIKE '%$search%' OR o.nama_pelanggan LIKE '%$search%')";

// Kasir hanya lihat transaksinya sendiri (opsional, sekarang semua bisa lihat)
$where_sql = 'WHERE ' . implode(' AND ', $where);

$trx_q = mysqli_query($conn, "
    SELECT t.*, o.kode_order, o.nama_pelanggan, o.tipe_pesanan, o.metode_pembayaran, o.total_harga,
           u.nama as kasir_nama
    FROM transaksi t
    JOIN orders o ON o.id = t.order_id
    JOIN users u ON u.id = t.kasir_id
    $where_sql
    ORDER BY t.created_at DESC
");

// Total revenue periode
$rev_q = mysqli_query($conn, "
    SELECT COALESCE(SUM(t.total_bayar),0) as total, COUNT(*) as cnt
    FROM transaksi t
    JOIN orders o ON o.id = t.order_id
    $where_sql
");
$rev = mysqli_fetch_assoc($rev_q);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Transaksi — Black Cup</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="page-title">Riwayat Transaksi</div>
                <div class="page-subtitle">Laporan keuangan cafe</div>
            </div>
        </div>
        <div class="content">

            <!-- FILTER -->
            <form method="GET">
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;align-items:center;">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Cari kode / nama..."
                        style="padding:8px 12px;background:var(--darker);border:1px solid var(--border);border-radius:6px;color:var(--white);font-size:13px;">
                    <input type="date" name="dari" value="<?= $tgl_dari ?>"
                        style="padding:8px 12px;background:var(--darker);border:1px solid var(--border);border-radius:6px;color:var(--white);font-size:13px;">
                    <span style="color:var(--gray);font-size:13px;">s/d</span>
                    <input type="date" name="sampai" value="<?= $tgl_sampai ?>"
                        style="padding:8px 12px;background:var(--darker);border:1px solid var(--border);border-radius:6px;color:var(--white);font-size:13px;">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                    <a href="transaksi.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>

            <!-- SUMMARY -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">
                <div class="stat-card">
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value" style="font-size:20px;"><?= formatRupiah($rev['total']) ?></div>
                    <div class="stat-icon">💰</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Jumlah Transaksi</div>
                    <div class="stat-value"><?= $rev['cnt'] ?></div>
                    <div class="stat-icon">🧾</div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">// Daftar Transaksi</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Kode Order</th>
                                <th>Pelanggan</th>
                                <th>Tipe</th>
                                <th>Metode</th>
                                <th>Total</th>
                                <th>Dibayar</th>
                                <th>Kembalian</th>
                                <th>Kasir</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $no = 1; $has = false;
                        while ($row = mysqli_fetch_assoc($trx_q)):
                            $has = true;
                        ?>
                            <tr>
                                <td class="text-gray"><?= $no++ ?></td>
                                <td class="font-mono text-accent"><?= htmlspecialchars($row['kode_order']) ?></td>
                                <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                                <td><?= $row['tipe_pesanan'] ?></td>
                                <td><?= $row['metode_pembayaran'] ?></td>
                                <td class="font-mono"><?= formatRupiah($row['total_harga']) ?></td>
                                <td class="font-mono"><?= formatRupiah($row['uang_bayar']) ?></td>
                                <td class="font-mono text-success">
                                    <?= $row['kembalian'] > 0 ? formatRupiah($row['kembalian']) : '-' ?>
                                </td>
                                <td><?= htmlspecialchars($row['kasir_nama']) ?></td>
                                <td class="text-gray"><?= date('d/m H:i', strtotime($row['created_at'])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                        <?php if (!$has): ?>
                            <tr><td colspan="10" class="empty-state">Tidak ada transaksi pada periode ini.</td></tr>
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
