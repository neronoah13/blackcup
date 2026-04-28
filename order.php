<?php
// ============================================
// BLACK CUP CAFE - DAFTAR ORDER
// ============================================

session_start();
require_once 'koneksi.php';
require_once 'includes/auth.php';

$current_page = 'order';
$pesan = '';
$error = '';

// ---- BATALKAN ORDER ----
if (isset($_GET['action']) && $_GET['action'] === 'batal' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $q  = mysqli_query($conn, "SELECT status FROM orders WHERE id=$id LIMIT 1");
    $row = mysqli_fetch_assoc($q);
    if (!$row) {
        $error = 'Order tidak ditemukan.';
    } elseif ($row['status'] === 'selesai') {
        $error = 'Order yang sudah selesai tidak dapat dibatalkan.';
    } else {
        mysqli_query($conn, "UPDATE orders SET status='dibatalkan' WHERE id=$id");
        $pesan = 'Order berhasil dibatalkan.';
    }
}

// Filter
$filter_status = sanitize($conn, $_GET['status'] ?? '');
$filter_tipe   = sanitize($conn, $_GET['tipe'] ?? '');
$search        = sanitize($conn, $_GET['q'] ?? '');

$where = [];
if ($filter_status) $where[] = "o.status='$filter_status'";
if ($filter_tipe)   $where[] = "o.tipe_pesanan='$filter_tipe'";
if ($search)        $where[] = "(o.kode_order LIKE '%$search%' OR o.nama_pelanggan LIKE '%$search%')";
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$orders_q = mysqli_query($conn, "
    SELECT o.*,
           t.id as transaksi_id, t.kasir_id,
           u.nama as kasir_nama
    FROM orders o
    LEFT JOIN transaksi t ON t.order_id = o.id
    LEFT JOIN users u ON u.id = t.kasir_id
    $where_sql
    ORDER BY o.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Orders — Black Cup</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.filter-bar{
    display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;
    align-items:center;
}
.filter-bar select,.filter-bar input{
    padding:8px 12px;
    background:var(--darker);border:1px solid var(--border);
    border-radius:6px;color:var(--white);font-size:13px;
    font-family:'DM Sans',sans-serif;
}
.filter-bar select:focus,.filter-bar input:focus{outline:none;border-color:var(--caramel);}
.filter-bar select option{background:var(--darker);}

/* ORDER MODAL */
.detail-overlay{
    display:none;position:fixed;inset:0;
    background:rgba(0,0,0,0.75);backdrop-filter:blur(4px);
    z-index:200;align-items:center;justify-content:center;
}
.detail-overlay.show{display:flex;}
.detail-box{
    background:var(--card);border:1px solid var(--border);
    border-radius:12px;width:100%;max-width:480px;
    max-height:80vh;overflow-y:auto;
}
.detail-header{
    padding:20px 24px;border-bottom:1px solid var(--border);
    display:flex;justify-content:space-between;align-items:center;
}
.detail-body{padding:20px 24px;}
.detail-info-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;}
.info-item .info-key{font-size:11px;color:var(--gray);text-transform:uppercase;letter-spacing:1px;}
.info-item .info-val{font-size:14px;font-weight:500;margin-top:2px;}
.item-row{
    display:flex;justify-content:space-between;padding:8px 0;
    border-bottom:1px solid var(--border);font-size:13px;
}
.item-row:last-child{border-bottom:none;}
</style>
</head>
<body>
<div class="layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="page-title">Daftar Order</div>
                <div class="page-subtitle">Semua order pelanggan</div>
            </div>
            <?php if ($_SESSION['user_role'] === 'kasir'): ?>
            <a href="kasir.php" class="btn btn-primary">🧾 Proses Kasir</a>
            <?php endif; ?>
        </div>
        <div class="content">

            <?php if ($pesan): ?>
                <div class="alert alert-success"><?= htmlspecialchars($pesan) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="GET">
                <div class="filter-bar">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Cari kode order / nama pelanggan..." style="width:240px;">
                    <select name="status">
                        <option value="">Semua Status</option>
                        <option value="pending" <?= $filter_status==='pending'?'selected':'' ?>>Pending</option>
                        <option value="diproses" <?= $filter_status==='diproses'?'selected':'' ?>>Diproses</option>
                        <option value="selesai" <?= $filter_status==='selesai'?'selected':'' ?>>Selesai</option>
                        <option value="dibatalkan" <?= $filter_status==='dibatalkan'?'selected':'' ?>>Dibatalkan</option>
                    </select>
                    <select name="tipe">
                        <option value="">Semua Tipe</option>
                        <option value="Dine In" <?= $filter_tipe==='Dine In'?'selected':'' ?>>Dine In</option>
                        <option value="Take Away" <?= $filter_tipe==='Take Away'?'selected':'' ?>>Take Away</option>
                    </select>
                    <button type="submit" class="btn btn-secondary">Filter</button>
                    <a href="order.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>

            <div class="card">
                <div class="card-title">// Order List</div>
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
                                <th>Kasir</th>
                                <th>Waktu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $has = false;
                        while ($row = mysqli_fetch_assoc($orders_q)):
                            $has = true;
                        ?>
                            <tr>
                                <td class="font-mono text-accent"><?= htmlspecialchars($row['kode_order']) ?></td>
                                <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                                <td><?= $row['tipe_pesanan'] ?></td>
                                <td><?= $row['metode_pembayaran'] ?></td>
                                <td class="font-mono"><?= formatRupiah($row['total_harga']) ?></td>
                                <td><span class="badge badge-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                                <td class="text-gray"><?= $row['kasir_nama'] ? htmlspecialchars($row['kasir_nama']) : '-' ?></td>
                                <td class="text-gray"><?= date('d/m H:i', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-secondary btn-sm"
                                        onclick="loadDetail(<?= $row['id'] ?>)">Detail</button>
                                    <?php if ($row['status'] === 'pending'): ?>
                                    <a href="kasir.php?kode=<?= urlencode($row['kode_order']) ?>"
                                        class="btn btn-primary btn-sm">Proses</a>
                                    <?php endif; ?>
                                    <?php if (in_array($row['status'], ['pending', 'diproses'])): ?>
                                    <a href="?action=batal&id=<?= $row['id'] ?><?= $filter_status ? '&status='.$filter_status : '' ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Batalkan order <?= htmlspecialchars($row['kode_order']) ?>?\nTindakan ini tidak dapat diurungkan.')">
                                        ✕ Batal
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <?php if (!$has): ?>
                            <tr><td colspan="9" class="empty-state">Tidak ada order.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- DETAIL MODAL -->
<div class="detail-overlay" id="detailModal">
    <div class="detail-box">
        <div class="detail-header">
            <div style="font-family:'Space Mono',monospace;font-size:14px;color:var(--caramel);">
                // Detail Order
            </div>
            <button onclick="closeDetail()" class="btn btn-secondary btn-sm">✕ Tutup</button>
        </div>
        <div class="detail-body" id="detailContent">
            <div class="empty-state">Memuat...</div>
        </div>
    </div>
</div>

<script>
function loadDetail(orderId) {
    document.getElementById('detailModal').classList.add('show');
    document.getElementById('detailContent').innerHTML = '<div class="empty-state">Memuat...</div>';

    fetch('order_detail_ajax.php?id=' + orderId)
        .then(r => r.text())
        .then(html => {
            document.getElementById('detailContent').innerHTML = html;
        });
}
function closeDetail() {
    document.getElementById('detailModal').classList.remove('show');
}
document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) closeDetail();
});
</script>
</body>
</html>
