<?php
// ============================================
// BLACK CUP CAFE - HALAMAN PELANGGAN
// ============================================

session_start();
require_once 'koneksi.php';

// Inisialisasi keranjang
if (!isset($_SESSION['keranjang'])) $_SESSION['keranjang'] = [];

$pesan = '';
$error = '';
$kode_order_baru = '';

// ---- TAMBAH KE KERANJANG ----
if (isset($_POST['action']) && $_POST['action'] === 'tambah') {
    $menu_id = (int)$_POST['menu_id'];
    $q = mysqli_query($conn, "SELECT * FROM menu WHERE id=$menu_id AND tersedia=1");
    $menu = mysqli_fetch_assoc($q);
    if ($menu) {
        if (isset($_SESSION['keranjang'][$menu_id])) {
            $_SESSION['keranjang'][$menu_id]['qty']++;
            $_SESSION['keranjang'][$menu_id]['subtotal'] = $_SESSION['keranjang'][$menu_id]['qty'] * $menu['harga'];
        } else {
            $_SESSION['keranjang'][$menu_id] = [
                'menu_id'   => $menu['id'],
                'nama_menu' => $menu['nama_menu'],
                'harga'     => $menu['harga'],
                'qty'       => 1,
                'subtotal'  => $menu['harga']
            ];
        }
    }
    header('Location: pelanggan.php');
    exit;
}

// ---- HAPUS DARI KERANJANG ----
if (isset($_POST['action']) && $_POST['action'] === 'hapus') {
    $menu_id = (int)$_POST['menu_id'];
    unset($_SESSION['keranjang'][$menu_id]);
    header('Location: pelanggan.php');
    exit;
}

// ---- UPDATE QTY ----
if (isset($_POST['action']) && $_POST['action'] === 'update_qty') {
    $menu_id = (int)$_POST['menu_id'];
    $qty = (int)$_POST['qty'];
    if ($qty <= 0) {
        unset($_SESSION['keranjang'][$menu_id]);
    } else {
        if (isset($_SESSION['keranjang'][$menu_id])) {
            $_SESSION['keranjang'][$menu_id]['qty'] = $qty;
            $_SESSION['keranjang'][$menu_id]['subtotal'] = $qty * $_SESSION['keranjang'][$menu_id]['harga'];
        }
    }
    header('Location: pelanggan.php');
    exit;
}

// ---- CHECKOUT ----
if (isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $nama = sanitize($conn, $_POST['nama_pelanggan'] ?? '');
    $tipe = sanitize($conn, $_POST['tipe_pesanan'] ?? '');
    $bayar = sanitize($conn, $_POST['metode_pembayaran'] ?? '');

    if (empty($nama)) $error = 'Nama pelanggan wajib diisi.';
    elseif (!in_array($tipe, ['Dine In', 'Take Away'])) $error = 'Tipe pesanan tidak valid.';
    elseif (!in_array($bayar, ['Tunai', 'Non Tunai'])) $error = 'Metode pembayaran tidak valid.';
    elseif (empty($_SESSION['keranjang'])) $error = 'Keranjang kosong.';
    else {
        // Hitung total
        $total = 0;
        foreach ($_SESSION['keranjang'] as $item) $total += $item['subtotal'];

        $kode = generateKodeOrder($conn);
        mysqli_query($conn, "INSERT INTO orders (kode_order, nama_pelanggan, tipe_pesanan, metode_pembayaran, total_harga)
            VALUES ('$kode', '$nama', '$tipe', '$bayar', $total)");
        $order_id = mysqli_insert_id($conn);

        foreach ($_SESSION['keranjang'] as $item) {
            $mn = sanitize($conn, $item['nama_menu']);
            $h  = (float)$item['harga'];
            $q  = (int)$item['qty'];
            $s  = (float)$item['subtotal'];
            $mid = (int)$item['menu_id'];
            mysqli_query($conn, "INSERT INTO order_detail (order_id, menu_id, nama_menu, harga, qty, subtotal)
                VALUES ($order_id, $mid, '$mn', $h, $q, $s)");
        }

        $kode_order_baru = $kode;
        $_SESSION['keranjang'] = [];
        $pesan = "Order berhasil! Kode Anda: $kode";
    }
}

// Ambil menu
$menu_q = mysqli_query($conn, "SELECT * FROM menu WHERE tersedia=1 ORDER BY kategori, nama_menu");
$menus = [];
while ($m = mysqli_fetch_assoc($menu_q)) $menus[$m['kategori']][] = $m;

// Hitung total keranjang
$total_keranjang = 0;
foreach ($_SESSION['keranjang'] as $i) $total_keranjang += $i['subtotal'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pesan — Black Cup Cafe</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400;1,600&family=Nunito:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<style>
:root{
    --black:#0d0d0d;--dark:#1a1a1a;--darker:#141414;
    --card:#222222;--border:#2e2e2e;--gray:#888888;
    --light-gray:#cccccc;--white:#f5f5f5;
    --accent:#e8c97e;--accent-dim:#c9a84c;
    --danger:#e05252;--success:#52c97a;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'DM Sans',sans-serif;background:var(--black);color:var(--white);min-height:100vh;}

/* HEADER */
.header{
    background:var(--darker);border-bottom:1px solid var(--border);
    padding:16px 32px;display:flex;align-items:center;justify-content:space-between;
    position:sticky;top:0;z-index:50;
}
.header-brand{font-family:'Space Mono',monospace;font-size:20px;font-weight:700;color:var(--caramel);}
.header-sub{font-size:11px;color:var(--gray);letter-spacing:2px;text-transform:uppercase;}
.header-right{display:flex;align-items:center;gap:16px;}
.cart-badge{
    background:var(--accent);color:var(--black);
    font-family:'Space Mono',monospace;
    font-size:11px;font-weight:700;
    padding:3px 10px;border-radius:20px;
}
.btn-staff{
    font-size:12px;color:var(--gray);text-decoration:none;
    padding:7px 14px;border:1px solid var(--border);border-radius:6px;
    transition:all 0.15s;
}
.btn-staff:hover{color:var(--white);border-color:var(--white);}

/* LAYOUT */
.page-layout{display:grid;grid-template-columns:1fr 380px;gap:0;min-height:calc(100vh - 61px);}

/* MENU SIDE */
.menu-side{padding:28px 32px;border-right:1px solid var(--border);}
.section-title{
    font-family:'Space Mono',monospace;font-size:13px;font-weight:700;
    color:var(--caramel);text-transform:uppercase;letter-spacing:2px;
    margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid var(--border);
}
.category-label{
    font-size:11px;text-transform:uppercase;letter-spacing:2px;
    color:var(--gray);margin:20px 0 10px;font-weight:600;
}
.menu-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;}
.menu-card{
    background:var(--card);border:1px solid var(--border);
    border-radius:10px;overflow:hidden;cursor:pointer;
    transition:all 0.15s;
}
.menu-card:hover{border-color:var(--caramel);transform:translateY(-2px);}
.menu-card-img{
    height:90px;background:var(--darker);
    display:flex;align-items:center;justify-content:center;
    font-size:36px;
}
.menu-card-img img{width:100%;height:100%;object-fit:cover;}
.menu-card-body{padding:10px 12px;}
.menu-card-name{font-size:13px;font-weight:500;margin-bottom:4px;}
.menu-card-price{
    font-family:'Space Mono',monospace;font-size:12px;
    color:var(--caramel);font-weight:700;
}
.menu-add-btn{
    width:100%;margin-top:8px;padding:6px;
    background:transparent;border:1px solid var(--border);
    color:var(--light-gray);border-radius:6px;
    font-size:12px;cursor:pointer;transition:all 0.15s;
}
.menu-add-btn:hover{background:var(--accent);color:var(--black);border-color:var(--caramel);}

/* CART SIDE */
.cart-side{
    background:var(--darker);
    display:flex;flex-direction:column;
    position:sticky;top:61px;height:calc(100vh - 61px);
    overflow-y:auto;
}
.cart-header{
    padding:20px 24px;border-bottom:1px solid var(--border);
    font-family:'Space Mono',monospace;font-size:13px;
    font-weight:700;color:var(--caramel);text-transform:uppercase;letter-spacing:1px;
    position:sticky;top:0;background:var(--darker);z-index:1;
}
.cart-items{flex:1;padding:16px 24px;overflow-y:auto;}
.cart-item{
    display:flex;align-items:center;gap:10px;
    padding:10px 0;border-bottom:1px solid var(--border);
}
.cart-item:last-child{border-bottom:none;}
.cart-item-name{flex:1;font-size:13px;font-weight:500;}
.cart-item-price{font-size:11px;color:var(--gray);}
.qty-ctrl{display:flex;align-items:center;gap:6px;}
.qty-btn{
    width:24px;height:24px;border-radius:4px;
    background:var(--card);border:1px solid var(--border);
    color:var(--white);font-size:14px;cursor:pointer;
    display:flex;align-items:center;justify-content:center;
}
.qty-btn:hover{background:var(--accent);color:var(--black);border-color:var(--caramel);}
.qty-val{
    font-family:'Space Mono',monospace;font-size:13px;
    width:24px;text-align:center;
}
.cart-subtotal{
    font-family:'Space Mono',monospace;font-size:12px;
    color:var(--caramel);min-width:80px;text-align:right;
}
.cart-empty{text-align:center;padding:40px 20px;color:var(--gray);font-size:13px;}
.cart-footer{
    padding:20px 24px;border-top:1px solid var(--border);
    background:var(--darker);
    position:sticky;bottom:0;
}
.cart-total-row{
    display:flex;justify-content:space-between;align-items:center;
    margin-bottom:16px;
}
.cart-total-label{font-size:12px;color:var(--gray);text-transform:uppercase;letter-spacing:1px;}
.cart-total-val{
    font-family:'Space Mono',monospace;font-size:20px;
    font-weight:700;color:var(--white);
}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;}
.form-group{margin-bottom:10px;}
.form-label{display:block;margin-bottom:5px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:var(--gray);}
.form-control{
    width:100%;padding:9px 12px;
    background:var(--card);border:1px solid var(--border);
    border-radius:6px;color:var(--white);
    font-size:13px;font-family:'DM Sans',sans-serif;
    transition:border-color 0.15s;
}
.form-control:focus{outline:none;border-color:var(--caramel);}
.form-control option{background:var(--card);}
.btn-checkout{
    width:100%;padding:12px;
    background:var(--accent);color:var(--black);
    border:none;border-radius:8px;
    font-family:'Space Mono',monospace;
    font-size:13px;font-weight:700;
    cursor:pointer;text-transform:uppercase;letter-spacing:1px;
    transition:background 0.15s;
}
.btn-checkout:hover{background:var(--accent-dim);}
.btn-checkout:disabled{background:var(--border);color:var(--gray);cursor:not-allowed;}

/* ALERTS */
.alert{
    padding:11px 14px;border-radius:8px;
    font-size:13px;margin-bottom:16px;
    border-left:3px solid;
}
.alert-success{background:rgba(82,201,122,0.1);color:var(--success);border-color:var(--success);}
.alert-danger{background:rgba(224,82,82,0.1);color:var(--danger);border-color:var(--danger);}

/* QR MODAL */
.qr-overlay{
    display:none;position:fixed;inset:0;
    background:rgba(0,0,0,0.85);backdrop-filter:blur(6px);
    z-index:200;align-items:center;justify-content:center;
}
.qr-overlay.show{display:flex;}
.qr-box{
    background:var(--card);border:1px solid var(--border);
    border-radius:16px;padding:36px;text-align:center;
    max-width:360px;width:90%;
}
.qr-title{
    font-family:'Space Mono',monospace;font-size:14px;
    font-weight:700;color:var(--caramel);
    text-transform:uppercase;letter-spacing:2px;margin-bottom:8px;
}
.qr-subtitle{color:var(--gray);font-size:13px;margin-bottom:20px;}
.qr-code-container{
    background:white;padding:16px;border-radius:8px;
    display:inline-block;margin-bottom:20px;
}
.kode-order{
    font-family:'Space Mono',monospace;
    font-size:22px;font-weight:700;
    color:var(--white);letter-spacing:2px;margin-bottom:8px;
}
.qr-info{font-size:12px;color:var(--gray);margin-bottom:20px;}
.btn-done{
    padding:10px 28px;
    background:var(--accent);color:var(--black);
    border:none;border-radius:6px;
    font-family:'Space Mono',monospace;font-size:12px;
    font-weight:700;cursor:pointer;letter-spacing:1px;
}
</style>
</head>
<body>

<!-- HEADER -->
<header class="header">
    <div>
        <div class="header-brand">☕ Black Cup</div>
        <div class="header-sub">Order Online</div>
    </div>
    <div class="header-right">
        <span class="cart-badge">
            🛒 <?= array_sum(array_column($_SESSION['keranjang'], 'qty')) ?> item
        </span>
        <a href="login.php" class="btn-staff">Staff Login</a>
    </div>
</header>

<!-- PAGE LAYOUT -->
<div class="page-layout">

    <!-- MENU SIDE -->
    <div class="menu-side">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="section-title">// Pilih Menu</div>

        <?php foreach ($menus as $kategori => $items): ?>
        <div class="category-label">— <?= htmlspecialchars($kategori) ?></div>
        <div class="menu-grid">
            <?php foreach ($items as $m): ?>
            <div class="menu-card">
                <div class="menu-card-img">
                    <?php if ($m['gambar'] && file_exists('uploads/menu/' . $m['gambar'])): ?>
                        <img src="uploads/menu/<?= htmlspecialchars($m['gambar']) ?>" alt="<?= htmlspecialchars($m['nama_menu']) ?>">
                    <?php else: ?>
                        <?= $m['kategori'] === 'Coffee' ? '☕' : ($m['kategori'] === 'Makanan' ? '🍽️' : '🧃') ?>
                    <?php endif; ?>
                </div>
                <div class="menu-card-body">
                    <div class="menu-card-name"><?= htmlspecialchars($m['nama_menu']) ?></div>
                    <div class="menu-card-price"><?= formatRupiah($m['harga']) ?></div>
                    <form method="POST">
                        <input type="hidden" name="action" value="tambah">
                        <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                        <button type="submit" class="menu-add-btn">+ Tambah</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- CART SIDE -->
    <div class="cart-side">
        <div class="cart-header">🛒 Keranjang</div>

        <div class="cart-items">
            <?php if (empty($_SESSION['keranjang'])): ?>
                <div class="cart-empty">
                    <div style="font-size:40px;margin-bottom:10px;">☕</div>
                    Keranjang masih kosong.<br>Pilih menu favorit Anda!
                </div>
            <?php else: ?>
                <?php foreach ($_SESSION['keranjang'] as $menu_id => $item): ?>
                <div class="cart-item">
                    <div style="flex:1;">
                        <div class="cart-item-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                        <div class="cart-item-price"><?= formatRupiah($item['harga']) ?> /pcs</div>
                    </div>
                    <div class="qty-ctrl">
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="update_qty">
                            <input type="hidden" name="menu_id" value="<?= $menu_id ?>">
                            <input type="hidden" name="qty" value="<?= $item['qty'] - 1 ?>">
                            <button type="submit" class="qty-btn">−</button>
                        </form>
                        <span class="qty-val"><?= $item['qty'] ?></span>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="update_qty">
                            <input type="hidden" name="menu_id" value="<?= $menu_id ?>">
                            <input type="hidden" name="qty" value="<?= $item['qty'] + 1 ?>">
                            <button type="submit" class="qty-btn">+</button>
                        </form>
                    </div>
                    <div class="cart-subtotal"><?= formatRupiah($item['subtotal']) ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="cart-footer">
            <div class="cart-total-row">
                <div class="cart-total-label">Total</div>
                <div class="cart-total-val"><?= formatRupiah($total_keranjang) ?></div>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="checkout">
                <div class="form-group">
                    <label class="form-label">Nama Pelanggan</label>
                    <input type="text" name="nama_pelanggan" class="form-control"
                        placeholder="Nama Anda" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tipe Pesanan</label>
                        <select name="tipe_pesanan" class="form-control" required>
                            <option value="Dine In">Dine In</option>
                            <option value="Take Away">Take Away</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pembayaran</label>
                        <select name="metode_pembayaran" class="form-control" required>
                            <option value="Tunai">Tunai</option>
                            <option value="Non Tunai">Non Tunai</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-checkout" <?= empty($_SESSION['keranjang']) ? 'disabled' : '' ?>>
                    Checkout →
                </button>
            </form>
        </div>
    </div>
</div>

<!-- QR MODAL -->
<?php if ($kode_order_baru): ?>
<div class="qr-overlay show" id="qrModal">
    <div class="qr-box">
        <div class="qr-title">✓ Order Berhasil!</div>
        <div class="qr-subtitle">Tunjukkan QR Code ini ke kasir</div>
        <div class="qr-code-container">
            <div id="qrcode"></div>
        </div>
        <div class="kode-order"><?= htmlspecialchars($kode_order_baru) ?></div>
        <div class="qr-info">Simpan kode ini atau screenshot QR untuk diproses kasir</div>
        <button class="btn-done" onclick="document.getElementById('qrModal').classList.remove('show')">
            Selesai
        </button>
    </div>
</div>
<script>
new QRCode(document.getElementById("qrcode"), {
    text: "<?= $kode_order_baru ?>",
    width: 180,
    height: 180,
    colorDark: "#000000",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.H
});
</script>
<?php endif; ?>

</body>
</html>
