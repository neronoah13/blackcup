<?php
// ============================================
// BLACK CUP CAFE - KASIR
// ============================================

session_start();
require_once 'koneksi.php';
require_once 'includes/auth.php';

$current_page = 'kasir';
$pesan = '';
$error = '';
$order = null;
$order_items = [];

// ---- CARI ORDER ----
$kode_cari = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cari') {
    $kode_cari = sanitize($conn, $_POST['kode_order'] ?? '');
    if ($kode_cari) {
        $q = mysqli_query($conn, "SELECT * FROM orders WHERE kode_order='$kode_cari' LIMIT 1");
        $order = mysqli_fetch_assoc($q);
        if (!$order) $error = "Order dengan kode <strong>$kode_cari</strong> tidak ditemukan.";
        elseif ($order['status'] === 'selesai') $error = "Order ini sudah selesai diproses.";
        else {
            $di = mysqli_query($conn, "SELECT * FROM order_detail WHERE order_id={$order['id']}");
            while ($row = mysqli_fetch_assoc($di)) $order_items[] = $row;
        }
    }
}

// ---- PROSES TRANSAKSI ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bayar') {
    $order_id  = (int)$_POST['order_id'];
    $kasir_id  = (int)$_SESSION['user_id'];
    $uang      = (float)str_replace(['.', ','], ['', '.'], $_POST['uang_bayar'] ?? 0);
    $total     = (float)$_POST['total_harga'];
    $metode    = sanitize($conn, $_POST['metode'] ?? '');

    if ($metode === 'Tunai' && $uang < $total) {
        $error = 'Uang bayar kurang dari total harga.';
        // Re-fetch order
        $q = mysqli_query($conn, "SELECT * FROM orders WHERE id=$order_id LIMIT 1");
        $order = mysqli_fetch_assoc($q);
        $kode_cari = $order['kode_order'];
        $di = mysqli_query($conn, "SELECT * FROM order_detail WHERE order_id=$order_id");
        while ($row = mysqli_fetch_assoc($di)) $order_items[] = $row;
    } else {
        $kembalian = $metode === 'Tunai' ? max(0, $uang - $total) : 0;
        $uang_bayar = $metode === 'Tunai' ? $uang : $total;

        mysqli_query($conn, "INSERT INTO transaksi (order_id, kasir_id, total_bayar, uang_bayar, kembalian)
            VALUES ($order_id, $kasir_id, $total, $uang_bayar, $kembalian)");
        mysqli_query($conn, "UPDATE orders SET status='selesai' WHERE id=$order_id");

        // Fetch order lagi untuk struk
        $q = mysqli_query($conn, "SELECT * FROM orders WHERE id=$order_id LIMIT 1");
        $order_selesai = mysqli_fetch_assoc($q);
        $di = mysqli_query($conn, "SELECT * FROM order_detail WHERE order_id=$order_id");
        $items_selesai = [];
        while ($r = mysqli_fetch_assoc($di)) $items_selesai[] = $r;

        $pesan = 'selesai';
        $kembalian_info = $kembalian;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kasir — Black Cup</title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsQR/1.4.0/jsQR.min.js"></script>
<style>
.kasir-grid{display:grid;grid-template-columns:1fr 400px;gap:24px;}
.order-detail-card{
    background:var(--card);border:1px solid var(--border);
    border-radius:8px;overflow:hidden;
}
.order-header{
    background:var(--darker);padding:16px 20px;
    border-bottom:1px solid var(--border);
}
.order-meta{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;}
.meta-item{}
.meta-key{font-size:11px;color:var(--gray);text-transform:uppercase;letter-spacing:1px;}
.meta-val{font-size:14px;font-weight:500;margin-top:2px;}
.items-list{padding:16px 20px;}
.detail-row{
    display:flex;align-items:center;
    padding:8px 0;border-bottom:1px solid var(--border);
    gap:10px;
}
.detail-row:last-child{border-bottom:none;}
.detail-qty{
    width:28px;height:28px;background:var(--darker);
    border-radius:4px;display:flex;align-items:center;justify-content:center;
    font-family:'Space Mono',monospace;font-size:12px;font-weight:700;
    color:var(--caramel);flex-shrink:0;
}
.detail-name{flex:1;font-size:13px;}
.detail-price{font-family:'Space Mono',monospace;font-size:13px;color:var(--caramel);}
.total-section{
    padding:16px 20px;
    background:var(--darker);
    border-top:1px solid var(--border);
}
.total-row{
    display:flex;justify-content:space-between;align-items:center;
}
.total-label{font-size:12px;color:var(--gray);}
.total-amount{
    font-family:'Space Mono',monospace;font-size:22px;
    font-weight:700;color:var(--white);
}
.payment-card{
    background:var(--card);border:1px solid var(--border);
    border-radius:8px;padding:24px;
}
.uang-input{
    font-family:'Space Mono',monospace;
    font-size:22px;font-weight:700;
    padding:14px 16px;
}
.kembalian-display{
    background:rgba(82,201,122,0.1);
    border:1px solid rgba(82,201,122,0.2);
    border-radius:8px;padding:16px;margin-top:16px;
    text-align:center;
}
.kembalian-label{font-size:11px;color:var(--success);text-transform:uppercase;letter-spacing:2px;}
.kembalian-amount{
    font-family:'Space Mono',monospace;
    font-size:28px;font-weight:700;color:var(--success);
    margin-top:4px;
}

/* QR SCAN MODAL */
.qr-scan-overlay{
    display:none;position:fixed;inset:0;
    background:rgba(0,0,0,0.92);backdrop-filter:blur(6px);
    z-index:300;align-items:center;justify-content:center;
    flex-direction:column;gap:20px;
}
.qr-scan-overlay.show{display:flex;}
.qr-scan-box{
    background:var(--card);border:1px solid var(--border);
    border-radius:16px;padding:28px;
    width:100%;max-width:420px;text-align:center;
}
.qr-scan-title{
    font-family:'Space Mono',monospace;font-size:14px;
    font-weight:700;color:var(--caramel);
    text-transform:uppercase;letter-spacing:2px;
    margin-bottom:6px;
}
.qr-scan-sub{font-size:12px;color:var(--gray);margin-bottom:20px;}
.qr-video-wrap{
    position:relative;width:100%;
    border-radius:10px;overflow:hidden;
    background:#000;aspect-ratio:1;
    margin-bottom:16px;
}
#qrVideo{width:100%;height:100%;object-fit:cover;display:block;}
.qr-scan-frame{
    position:absolute;inset:0;
    display:flex;align-items:center;justify-content:center;
    pointer-events:none;
}
.qr-scan-frame::before{
    content:'';
    width:60%;height:60%;
    border:2px solid var(--accent);
    border-radius:8px;
    box-shadow:0 0 0 9999px rgba(0,0,0,0.4);
    animation: scanPulse 2s ease-in-out infinite;
}
@keyframes scanPulse{
    0%,100%{border-color:var(--caramel);box-shadow:0 0 0 9999px rgba(0,0,0,0.4),0 0 12px rgba(232,201,126,0.3);}
    50%{border-color:var(--accent-dim);box-shadow:0 0 0 9999px rgba(0,0,0,0.4),0 0 24px rgba(232,201,126,0.6);}
}
.qr-scan-line{
    position:absolute;
    left:20%;right:20%;
    height:2px;
    background:linear-gradient(to right, transparent, var(--accent), transparent);
    animation: scanLine 1.8s ease-in-out infinite;
    top:20%;
}
@keyframes scanLine{
    0%{top:20%;}
    50%{top:78%;}
    100%{top:20%;}
}
.qr-status{
    font-size:13px;color:var(--gray);
    min-height:20px;margin-bottom:12px;
}
.qr-status.success{color:var(--success);font-weight:600;}
.qr-status.error{color:var(--danger);}
.qr-cam-select{
    width:100%;padding:8px 12px;margin-bottom:12px;
    background:var(--darker);border:1px solid var(--border);
    border-radius:6px;color:var(--white);font-size:12px;
    font-family:'DM Sans',sans-serif;
}
.btn-scan-toggle{
    display:inline-flex;align-items:center;gap:6px;
    padding:9px 16px;
    background:rgba(232,201,126,0.1);
    border:1px solid rgba(232,201,126,0.3);
    color:var(--caramel);border-radius:8px;
    font-size:13px;font-weight:600;cursor:pointer;
    transition:all 0.15s;font-family:'DM Sans',sans-serif;
}
.btn-scan-toggle:hover{background:rgba(232,201,126,0.2);}

/* STRUK */
.struk-overlay{
    display:none;position:fixed;inset:0;
    background:rgba(0,0,0,0.8);backdrop-filter:blur(4px);
    z-index:200;align-items:center;justify-content:center;
}
.struk-overlay.show{display:flex;}
.struk-box{
    background:var(--card);border:1px solid var(--border);
    border-radius:12px;padding:0;
    width:100%;max-width:360px;overflow:hidden;
}
.struk-header{
    background:var(--black);padding:24px;text-align:center;
    border-bottom:1px dashed var(--border);
}
.struk-brand{
    font-family:'Space Mono',monospace;font-size:20px;
    font-weight:700;color:var(--caramel);
}
.struk-sub{font-size:11px;color:var(--gray);margin-top:4px;letter-spacing:2px;}
.struk-body{padding:20px 24px;}
.struk-row{
    display:flex;justify-content:space-between;
    font-size:12px;padding:4px 0;color:var(--light-gray);
}
.struk-row strong{color:var(--white);}
.struk-divider-dot{
    text-align:center;color:var(--border);
    letter-spacing:4px;margin:8px 0;font-size:10px;
}
.struk-item{display:flex;justify-content:space-between;padding:4px 0;font-size:12px;}
.struk-total{
    font-family:'Space Mono',monospace;
    display:flex;justify-content:space-between;
    font-size:16px;font-weight:700;
    color:var(--caramel);margin-top:8px;padding-top:10px;
    border-top:1px solid var(--border);
}
.struk-kembalian{
    text-align:center;margin-top:12px;
    font-family:'Space Mono',monospace;
    font-size:14px;color:var(--success);
}
.struk-footer{
    text-align:center;padding:16px 24px;
    border-top:1px dashed var(--border);
    font-size:11px;color:var(--gray);
}
.struk-actions{
    display:flex;gap:10px;padding:0 24px 20px;
}
</style>
</head>
<body>
<div class="layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="page-title">Kasir</div>
                <div class="page-subtitle">Proses pembayaran pelanggan</div>
            </div>
        </div>
        <div class="content">

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <!-- CARI ORDER -->
            <div class="card">
                <div class="card-title">// Input Kode Order</div>
                <form method="POST" id="formCariOrder">
                    <input type="hidden" name="action" value="cari">
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
                        <div style="flex:1;min-width:200px;">
                            <label class="form-label">Kode Order</label>
                            <input type="text" name="kode_order" id="kodeOrderInput"
                                class="form-control"
                                value="<?= htmlspecialchars($kode_cari) ?>"
                                placeholder="Contoh: BC-A1B2C3"
                                style="font-family:'Space Mono',monospace;font-size:16px;letter-spacing:2px;text-transform:uppercase;"
                                oninput="this.value=this.value.toUpperCase()">
                        </div>
                        <button type="submit" class="btn btn-primary" style="height:44px;">🔍 Cari Order</button>
                        <button type="button" class="btn-scan-toggle" style="height:44px;" onclick="openQrScanner()">
                            📷 Scan QR
                        </button>
                    </div>
                </form>
            </div>

            <?php if ($order && empty($order_items) === false): ?>
            <!-- ORDER DETAIL -->
            <div class="kasir-grid">
                <div>
                    <div class="order-detail-card">
                        <div class="order-header">
                            <div class="order-meta">
                                <div class="meta-item">
                                    <div class="meta-key">Kode Order</div>
                                    <div class="meta-val font-mono text-accent"><?= htmlspecialchars($order['kode_order']) ?></div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-key">Pelanggan</div>
                                    <div class="meta-val"><?= htmlspecialchars($order['nama_pelanggan']) ?></div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-key">Tipe</div>
                                    <div class="meta-val"><?= $order['tipe_pesanan'] ?></div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-key">Waktu</div>
                                    <div class="meta-val"><?= date('H:i', strtotime($order['created_at'])) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="items-list">
                            <?php foreach ($order_items as $item): ?>
                            <div class="detail-row">
                                <div class="detail-qty"><?= $item['qty'] ?></div>
                                <div class="detail-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                                <div class="detail-price"><?= formatRupiah($item['subtotal']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="total-section">
                            <div class="total-row">
                                <div class="total-label">Total Pembayaran</div>
                                <div class="total-amount"><?= formatRupiah($order['total_harga']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PAYMENT FORM -->
                <div class="payment-card">
                    <div class="card-title" style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border);">// Pembayaran</div>

                    <form method="POST" id="formBayar">
                        <input type="hidden" name="action" value="bayar">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <input type="hidden" name="total_harga" value="<?= $order['total_harga'] ?>">
                        <input type="hidden" name="metode" value="<?= $order['metode_pembayaran'] ?>">

                        <div class="form-group">
                            <label class="form-label">Metode Pembayaran</label>
                            <div style="font-size:16px;font-weight:600;padding:10px 0;">
                                <span class="badge <?= $order['metode_pembayaran']==='Tunai' ? 'badge-pending' : 'badge-diproses' ?>">
                                    <?= $order['metode_pembayaran'] ?>
                                </span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Total Tagihan</label>
                            <div class="font-mono" style="font-size:24px;font-weight:700;color:var(--caramel);padding:8px 0;">
                                <?= formatRupiah($order['total_harga']) ?>
                            </div>
                        </div>

                        <?php if ($order['metode_pembayaran'] === 'Tunai'): ?>
                        <div class="form-group">
                            <label class="form-label">Uang Bayar (Rp)</label>
                            <input type="number" name="uang_bayar" id="uangBayar"
                                class="form-control uang-input"
                                min="<?= $order['total_harga'] ?>"
                                placeholder="0"
                                oninput="hitungKembalian(this.value)">
                        </div>
                        <div class="kembalian-display" id="kembalianBox" style="display:none;">
                            <div class="kembalian-label">Kembalian</div>
                            <div class="kembalian-amount" id="kembalianAmount">Rp 0</div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info" style="background:rgba(82,168,201,0.1);color:var(--info);border-color:var(--info);">
                            Pembayaran Non Tunai — tidak perlu input uang bayar.
                        </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:20px;padding:12px;justify-content:center;font-size:14px;">
                            ✓ Proses Pembayaran
                        </button>
                    </form>
                </div>
            </div>
            <?php elseif (empty($kode_cari) && !$order): ?>
            <div class="card">
                <div class="empty-state" style="padding:60px;">
                    <div style="font-size:48px;margin-bottom:16px;">🧾</div>
                    <div style="font-size:16px;color:var(--light-gray);margin-bottom:8px;">Siap Memproses Order</div>
                    <div style="font-size:13px;color:var(--gray);">Masukkan kode order pelanggan di atas</div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php if ($pesan === 'selesai' && isset($order_selesai)): ?>
<!-- STRUK MODAL -->
<div class="struk-overlay show" id="strukModal">
    <div class="struk-box">
        <div class="struk-header">
            <div class="struk-brand">☕ Black Cup</div>
            <div class="struk-sub">CAFE</div>
            <div style="font-size:11px;color:var(--gray);margin-top:8px;"><?= date('d/m/Y H:i:s') ?></div>
        </div>
        <div class="struk-body">
            <div class="struk-row"><span>Kode Order</span><strong><?= htmlspecialchars($order_selesai['kode_order']) ?></strong></div>
            <div class="struk-row"><span>Pelanggan</span><strong><?= htmlspecialchars($order_selesai['nama_pelanggan']) ?></strong></div>
            <div class="struk-row"><span>Tipe</span><strong><?= $order_selesai['tipe_pesanan'] ?></strong></div>
            <div class="struk-row"><span>Kasir</span><strong><?= htmlspecialchars($_SESSION['user_nama']) ?></strong></div>
            <div class="struk-divider-dot">- - - - - - - - - - - - - - - -</div>
            <?php foreach ($items_selesai as $it): ?>
            <div class="struk-item">
                <span><?= htmlspecialchars($it['nama_menu']) ?> x<?= $it['qty'] ?></span>
                <span><?= formatRupiah($it['subtotal']) ?></span>
            </div>
            <?php endforeach; ?>
            <div class="struk-total">
                <span>TOTAL</span>
                <span><?= formatRupiah($order_selesai['total_harga']) ?></span>
            </div>
            <?php if ($order_selesai['metode_pembayaran'] === 'Tunai'): ?>
            <div class="struk-row" style="margin-top:8px;"><span>Dibayar</span><strong><?= formatRupiah($_POST['uang_bayar'] ?? $order_selesai['total_harga']) ?></strong></div>
            <div class="struk-kembalian">Kembalian: <?= formatRupiah($kembalian_info) ?></div>
            <?php else: ?>
            <div class="struk-row" style="margin-top:8px;"><span>Metode</span><strong>Non Tunai</strong></div>
            <?php endif; ?>
        </div>
        <div class="struk-footer">
            Terima kasih sudah berkunjung!<br>
            <span style="color:var(--caramel);">Black Cup Cafe</span>
        </div>
        <div class="struk-actions">
            <button onclick="window.print()" class="btn btn-secondary" style="flex:1;justify-content:center;">🖨 Print</button>
            <button onclick="document.getElementById('strukModal').classList.remove('show');window.location.href='kasir.php'" class="btn btn-primary" style="flex:1;justify-content:center;">✓ Selesai</button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- QR SCAN MODAL -->
<div class="qr-scan-overlay" id="qrScanModal">
    <div class="qr-scan-box">
        <div class="qr-scan-title">📷 Scan QR Code</div>
        <div class="qr-scan-sub">Arahkan kamera ke QR Code dari pelanggan</div>

        <div class="qr-video-wrap">
            <video id="qrVideo" autoplay muted playsinline webkit-playsinline></video>
            <div class="qr-scan-frame"></div>
            <div class="qr-scan-line"></div>
        </div>

        <div class="qr-status" id="qrStatus">Memulai kamera...</div>

        <select class="qr-cam-select" id="camSelect" style="display:none;">
            <option value="">Pilih Kamera</option>
        </select>

        <div style="display:flex;gap:8px;margin-top:4px;">
            <button type="button" id="btnFlipCam" class="btn btn-secondary" style="flex:1;display:none;" onclick="flipCamera()">
                🔄 Ganti Kamera
            </button>
            <button type="button" class="btn btn-secondary" style="flex:1;" onclick="closeQrScanner()">
                ✕ Tutup
            </button>
        </div>
    </div>
</div>

<!-- Canvas untuk QR processing — posisi off-screen bukan display:none -->
<canvas id="qrCanvas" style="position:fixed;left:-9999px;top:-9999px;"></canvas>

<script>
function hitungKembalian(uang) {
    var total = <?= $order['total_harga'] ?? 0 ?>;
    var bayar = parseFloat(uang) || 0;
    var box = document.getElementById('kembalianBox');
    var amnt = document.getElementById('kembalianAmount');
    if (bayar >= total) {
        var kembalian = bayar - total;
        amnt.textContent = 'Rp ' + kembalian.toLocaleString('id-ID');
        box.style.display = 'block';
    } else {
        box.style.display = 'none';
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
var qrStream     = null;
var qrAnimFrame  = null;
var qrScanned    = false;
var allCameras   = [];
var camIndex     = 0;

function openQrScanner() {
    qrScanned = false;
    document.getElementById('qrScanModal').classList.add('show');
    setStatus('Meminta izin kamera...', '');
    initCamera();
}

function closeQrScanner() {
    stopAll();
    document.getElementById('qrScanModal').classList.remove('show');
}

function stopAll() {
    if (qrAnimFrame) { cancelAnimationFrame(qrAnimFrame); qrAnimFrame = null; }
    if (qrStream) { qrStream.getTracks().forEach(function(t){ t.stop(); }); qrStream = null; }
    var v = document.getElementById('qrVideo');
    v.srcObject = null;
}

function setStatus(msg, cls) {
    var el = document.getElementById('qrStatus');
    el.textContent = msg;
    el.className   = 'qr-status' + (cls ? ' ' + cls : '');
}

function initCamera() {
    // Minta izin kamera dulu, lalu enumerate untuk dapat label
    var constraints = {
        video: {
            facingMode: { ideal: 'environment' },
            width:  { ideal: 1280 },
            height: { ideal: 720 }
        }
    };

    navigator.mediaDevices.getUserMedia(constraints)
        .then(function(stream) {
            qrStream = stream;
            playStream(stream);

            // Setelah dapat izin, enumerate untuk list kamera
            return navigator.mediaDevices.enumerateDevices();
        })
        .then(function(devices) {
            allCameras = devices.filter(function(d){ return d.kind === 'videoinput'; });
            var sel = document.getElementById('camSelect');
            sel.innerHTML = '';
            allCameras.forEach(function(d, i) {
                var opt = document.createElement('option');
                opt.value = d.deviceId;
                opt.textContent = d.label || ('Kamera ' + (i + 1));
                sel.appendChild(opt);
            });
            if (allCameras.length > 1) {
                sel.style.display = 'block';
                document.getElementById('btnFlipCam').style.display = 'flex';
                // Pilih yang sedang aktif
                var activeTrack = qrStream.getVideoTracks()[0];
                if (activeTrack) {
                    var activeSettings = activeTrack.getSettings();
                    allCameras.forEach(function(d, i) {
                        if (d.deviceId === activeSettings.deviceId) {
                            sel.selectedIndex = i;
                            camIndex = i;
                        }
                    });
                }
            }
        })
        .catch(function(err) {
            setStatus('Kamera gagal: ' + err.message, 'error');
        });
}

function playStream(stream) {
    var video = document.getElementById('qrVideo');
    video.srcObject = stream;
    video.setAttribute('playsinline', '');
    video.setAttribute('webkit-playsinline', '');

    var playPromise = video.play();
    if (playPromise !== undefined) {
        playPromise.then(function() {
            setStatus('Arahkan ke QR Code pelanggan...', '');
            // Mulai scanning setelah video benar-benar jalan
            requestAnimationFrame(function(){ tickScan(video); });
        }).catch(function(e) {
            setStatus('Video tidak bisa diputar: ' + e.message, 'error');
        });
    } else {
        setStatus('Arahkan ke QR Code pelanggan...', '');
        requestAnimationFrame(function(){ tickScan(video); });
    }
}

function flipCamera() {
    if (allCameras.length < 2) return;
    camIndex = (camIndex + 1) % allCameras.length;
    var sel = document.getElementById('camSelect');
    sel.selectedIndex = camIndex;
    switchToCamera(allCameras[camIndex].deviceId);
}

function switchToCamera(deviceId) {
    stopAll();
    qrScanned = false;
    setStatus('Mengganti kamera...', '');
    navigator.mediaDevices.getUserMedia({
        video: {
            deviceId: { exact: deviceId },
            width:  { ideal: 1280 },
            height: { ideal: 720 }
        }
    }).then(function(stream) {
        qrStream = stream;
        playStream(stream);
    }).catch(function(err) {
        setStatus('Gagal ganti kamera: ' + err.message, 'error');
    });
}

document.getElementById('camSelect').addEventListener('change', function() {
    if (this.value) switchToCamera(this.value);
});

function tickScan(video) {
    if (!document.getElementById('qrScanModal').classList.contains('show')) return;
    if (qrScanned) return;

    // Pastikan video sudah punya data
    if (video.readyState < 2 || video.videoWidth === 0 || video.videoHeight === 0) {
        qrAnimFrame = requestAnimationFrame(function(){ tickScan(video); });
        return;
    }

    var canvas = document.getElementById('qrCanvas');
    var ctx    = canvas.getContext('2d', { willReadFrequently: true });

    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    var imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

    // Coba semua mode inversi agar lebih toleran
    var code = jsQR(imageData.data, imageData.width, imageData.height, {
        inversionAttempts: 'attemptBoth'
    });

    if (code && code.data && code.data.trim() !== '') {
        qrScanned = true;
        var result = code.data.trim().toUpperCase();
        setStatus('✓ QR Terdeteksi: ' + result, 'success');
        stopAll();
        setTimeout(function() {
            closeQrScanner();
            var inp = document.getElementById('kodeOrderInput');
            inp.value = result;
            document.getElementById('formCariOrder').submit();
        }, 600);
        return;
    }

    qrAnimFrame = requestAnimationFrame(function(){ tickScan(video); });
}

document.getElementById('qrScanModal').addEventListener('click', function(e) {
    if (e.target === this) closeQrScanner();
});
</script>
</body>
</html>
