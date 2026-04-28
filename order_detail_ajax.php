<?php
// ============================================
// BLACK CUP CAFE - ORDER DETAIL AJAX
// ============================================

session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    echo '<div class="empty-state">Unauthorized</div>';
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo '<div class="empty-state">ID tidak valid.</div>'; exit; }

$q = mysqli_query($conn, "SELECT * FROM orders WHERE id=$id LIMIT 1");
$order = mysqli_fetch_assoc($q);
if (!$order) { echo '<div class="empty-state">Order tidak ditemukan.</div>'; exit; }

$items_q = mysqli_query($conn, "SELECT * FROM order_detail WHERE order_id=$id");
$items = [];
while ($row = mysqli_fetch_assoc($items_q)) $items[] = $row;
?>
<div class="detail-info-grid">
    <div class="info-item">
        <div class="info-key">Kode Order</div>
        <div class="info-val font-mono text-accent"><?= htmlspecialchars($order['kode_order']) ?></div>
    </div>
    <div class="info-item">
        <div class="info-key">Pelanggan</div>
        <div class="info-val"><?= htmlspecialchars($order['nama_pelanggan']) ?></div>
    </div>
    <div class="info-item">
        <div class="info-key">Tipe Pesanan</div>
        <div class="info-val"><?= $order['tipe_pesanan'] ?></div>
    </div>
    <div class="info-item">
        <div class="info-key">Pembayaran</div>
        <div class="info-val"><?= $order['metode_pembayaran'] ?></div>
    </div>
    <div class="info-item">
        <div class="info-key">Status</div>
        <div class="info-val"><span class="badge badge-<?= $order['status'] ?>"><?= $order['status'] ?></span></div>
    </div>
    <div class="info-item">
        <div class="info-key">Waktu</div>
        <div class="info-val"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></div>
    </div>
</div>

<div style="font-size:12px;color:var(--gray);text-transform:uppercase;letter-spacing:1px;margin-bottom:10px;">Item Pesanan</div>
<?php foreach ($items as $item): ?>
<div class="item-row">
    <span><?= htmlspecialchars($item['nama_menu']) ?> <span style="color:var(--gray)">x<?= $item['qty'] ?></span></span>
    <span class="font-mono text-accent"><?= formatRupiah($item['subtotal']) ?></span>
</div>
<?php endforeach; ?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;padding-top:12px;border-top:1px solid var(--border);">
    <span style="font-size:13px;color:var(--gray);">Total Harga</span>
    <span class="font-mono" style="font-size:20px;font-weight:700;color:var(--white);"><?= formatRupiah($order['total_harga']) ?></span>
</div>
<?php if ($order['status'] === 'pending'): ?>
<div style="margin-top:16px;">
    <a href="kasir.php" class="btn btn-primary" style="width:100%;justify-content:center;">
        🧾 Proses di Kasir
    </a>
</div>
<?php endif; ?>
