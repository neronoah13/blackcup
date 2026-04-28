<?php
// ============================================
// BLACK CUP CAFE - INDEX / LANDING PAGE
// ============================================

session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['keranjang'])) $_SESSION['keranjang'] = [];

$pesan = '';
$error = '';
$kode_order_baru = '';

// ---- TAMBAH KE KERANJANG ----
if (isset($_POST['action']) && $_POST['action'] === 'tambah') {
    $menu_id = (int)$_POST['menu_id'];
    $q = mysqli_query($conn, "SELECT * FROM menu WHERE id=$menu_id AND tersedia=1 AND stock>0");
    $menu = mysqli_fetch_assoc($q);
    if ($menu) {
        if (isset($_SESSION['keranjang'][$menu_id])) {
            // Cek stock
            if ($_SESSION['keranjang'][$menu_id]['qty'] < $menu['stock']) {
                $_SESSION['keranjang'][$menu_id]['qty']++;
                $_SESSION['keranjang'][$menu_id]['subtotal'] = $_SESSION['keranjang'][$menu_id]['qty'] * $menu['harga'];
            }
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
    header('Location: index.php#order');
    exit;
}

// ---- HAPUS DARI KERANJANG ----
if (isset($_POST['action']) && $_POST['action'] === 'hapus') {
    $menu_id = (int)$_POST['menu_id'];
    unset($_SESSION['keranjang'][$menu_id]);
    header('Location: index.php#order');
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
            // Cek stock
            $sq = mysqli_query($conn, "SELECT stock FROM menu WHERE id=$menu_id");
            $sm = mysqli_fetch_assoc($sq);
            $max_qty = $sm ? $sm['stock'] : 99;
            $qty = min($qty, $max_qty);
            $_SESSION['keranjang'][$menu_id]['qty'] = $qty;
            $_SESSION['keranjang'][$menu_id]['subtotal'] = $qty * $_SESSION['keranjang'][$menu_id]['harga'];
        }
    }
    header('Location: index.php#order');
    exit;
}

// ---- CHECKOUT ----
if (isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $nama  = sanitize($conn, $_POST['nama_pelanggan'] ?? '');
    $tipe  = sanitize($conn, $_POST['tipe_pesanan'] ?? '');
    $bayar = sanitize($conn, $_POST['metode_pembayaran'] ?? '');

    if (empty($nama))                                  $error = 'Nama pelanggan wajib diisi.';
    elseif (!in_array($tipe, ['Dine In','Take Away'])) $error = 'Tipe pesanan tidak valid.';
    elseif (!in_array($bayar, ['Tunai','Non Tunai']))   $error = 'Metode pembayaran tidak valid.';
    elseif (empty($_SESSION['keranjang']))              $error = 'Keranjang masih kosong.';
    else {
        $total = 0;
        foreach ($_SESSION['keranjang'] as $item) $total += $item['subtotal'];
        $kode = generateKodeOrder($conn);

        mysqli_query($conn, "INSERT INTO orders (kode_order, nama_pelanggan, tipe_pesanan, metode_pembayaran, total_harga)
            VALUES ('$kode', '$nama', '$tipe', '$bayar', $total)");
        $order_id = mysqli_insert_id($conn);

        foreach ($_SESSION['keranjang'] as $item) {
            $mn  = sanitize($conn, $item['nama_menu']);
            $h   = (float)$item['harga'];
            $q   = (int)$item['qty'];
            $s   = (float)$item['subtotal'];
            $mid = (int)$item['menu_id'];
            mysqli_query($conn, "INSERT INTO order_detail (order_id, menu_id, nama_menu, harga, qty, subtotal)
                VALUES ($order_id, $mid, '$mn', $h, $q, $s)");
            // Kurangi stock
            mysqli_query($conn, "UPDATE menu SET stock=stock-$q WHERE id=$mid AND stock>=$q");
        }

        $kode_order_baru = $kode;
        $_SESSION['keranjang'] = [];
    }
}

// Ambil semua menu tersedia
$menu_q = mysqli_query($conn, "SELECT * FROM menu WHERE tersedia=1 ORDER BY kategori, nama_menu");
$menus_all = [];
$kategori_list = [];
while ($m = mysqli_fetch_assoc($menu_q)) {
    $menus_all[] = $m;
    if (!in_array($m['kategori'], $kategori_list)) $kategori_list[] = $m['kategori'];
}

$total_keranjang = 0;
$total_item_keranjang = 0;
foreach ($_SESSION['keranjang'] as $i) {
    $total_keranjang += $i['subtotal'];
    $total_item_keranjang += $i['qty'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Black Cup Cafe — Where Every Sip Tells a Story</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400;1,600&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Nunito:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<style>
/* ============================================================
   BLACK CUP — PREMIUM LANDING PAGE
   Aesthetic: Dark luxury editorial — warm gold on deep black
   ============================================================ */
:root {
  --ink:        #F5E6D3;
  --deep:       #EDE0CC;
  --surface:    #EAD7C0;
  --card:       #E2CDAF;
  --border:     #D4BC9C;
  --border-soft:#DDD0B8;
  --muted:      #9B7D7D;
  --warm:       #6B4F4F;
  --cream:      #2E1F1C;
  --gold:       #C68B59;
  --gold-light: #D4A574;
  --gold-dim:   #A47148;
  --white:      #2E1F1C;
  --danger:     #C0503A;
  --success:    #5A8C6A;
  --navbar:     #4B2E2B;
  --navbar-deep:#3A2220;
  --text-nav:   #E8D5C4;

  --ff-display: 'Playfair Display', Georgia, serif;
  --ff-body:    'Nunito', sans-serif;
  --ff-mono:    'Poppins', sans-serif;
}

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

html { scroll-behavior: smooth; }

body {
  font-family: var(--ff-body);
  background: var(--ink);
  color: var(--cream);
  overflow-x: hidden;
  font-size: 15px;
  line-height: 1.6;
}

::-webkit-scrollbar { width: 5px; }
::-webkit-scrollbar-track { background: var(--deep); }
::-webkit-scrollbar-thumb { background: var(--gold-dim); border-radius: 3px; }

/* ---- SCROLLBAR ---- */
::-webkit-scrollbar { width: 5px; }
::-webkit-scrollbar-track { background: var(--deep); }
::-webkit-scrollbar-thumb { background: var(--gold-dim); border-radius: 3px; }

/* ============================================================
   NAVBAR
   ============================================================ */
.navbar {
  position: fixed; top: 0; left: 0; right: 0; z-index: 100;
  padding: 0 5%;
  display: flex; align-items: center; justify-content: space-between;
  height: 72px;
  background: rgba(75,46,43,0.95);
  backdrop-filter: blur(20px) saturate(180%);
  border-bottom: 1px solid rgba(245,230,211,0.1);
  transition: all 0.3s;
}
.navbar.scrolled {
  height: 60px;
  background: rgba(58,34,32,0.99);
  box-shadow: 0 4px 20px rgba(75,46,43,0.3);
}
.nav-brand {
  font-family: var(--ff-display);
  font-size: 22px;
  font-weight: 600;
  color: #F5E6D3;
  letter-spacing: 0.5px;
  display: flex; align-items: center; gap: 10px;
  text-decoration: none;
}
.nav-brand-icon {
  width: 36px; height: 36px;
  border: 1.5px solid rgba(245,230,211,0.3);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 16px;
}
.nav-logo {
  margin-top:10px;
  width: 100px;
  height: 60px;
}
.nav-links {
  display: flex; align-items: center; gap: 32px;
  list-style: none;
}
.nav-links a {
  color: rgba(232,213,196,0.75);
  text-decoration: none;
  font-size: 13px;
  font-weight: 500;
  letter-spacing: 0.5px;
  transition: color 0.2s;
}
.nav-links a:hover { color: var(--gold-light); }
.nav-cart {
  display: flex; align-items: center; gap: 16px;
}
.cart-btn {
  display: flex; align-items: center; gap: 8px;
  padding: 8px 18px;
  background: transparent;
  border: 1px solid var(--gold-dim);
  border-radius: 100px;
  color: #F5E6D3;
  font-size: 13px; font-weight: 600;
  cursor: pointer; font-family: var(--ff-body);
  transition: all 0.2s;
}
.cart-btn:hover { background: var(--gold); color: var(--ink); border-color: var(--gold); }
.cart-count {
  background: var(--gold);
  color: var(--ink);
  width: 20px; height: 20px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 11px; font-weight: 700;
  font-family: var(--ff-mono);
}
.btn-staff {
  padding: 8px 16px;
  background: transparent;
  border: 1px solid var(--border);
  border-radius: 6px;
  color: var(--muted); font-size: 12px;
  text-decoration: none; transition: all 0.2s;
}
.btn-staff:hover { color: var(--cream); border-color: var(--warm); }

/* ============================================================
   HERO
   ============================================================ */
.hero {
  position: relative;
  min-height: 100vh;
  display: flex; align-items: center; justify-content: center;
  text-align: center;
  overflow: hidden;
  padding: 100px 5% 80px;
}
.hero-bg {
  position: absolute; inset: 0;
  background:
    radial-gradient(ellipse 80% 60% at 50% 0%, rgba(75,46,43,0.06) 0%, transparent 70%),
    radial-gradient(ellipse 40% 80% at 10% 100%, rgba(198,139,89,0.12) 0%, transparent 60%),
    radial-gradient(ellipse 40% 50% at 90% 50%, rgba(75,46,43,0.04) 0%, transparent 60%);
}
.hero-grain {
  position: absolute; inset: 0;
  opacity: 0.025;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
  background-size: 200px 200px;
}
.hero-line {
  position: absolute;
  top: 50%; left: 50%;
  transform: translate(-50%, -50%);
  width: 600px; height: 600px;
  border: 1px solid rgba(200,169,110,0.06);
  border-radius: 50%;
  pointer-events: none;
}
.hero-line:nth-child(2) { width: 900px; height: 900px; border-color: rgba(200,169,110,0.04); }
.hero-line:nth-child(3) { width: 1200px; height: 1200px; border-color: rgba(200,169,110,0.02); }

.hero-content { position: relative; z-index: 2; max-width: 800px; }
.hero-eyebrow {
  display: inline-flex; align-items: center; gap: 12px;
  font-family: var(--ff-mono);
  font-size: 11px; letter-spacing: 3px;
  text-transform: uppercase;
  color: rgba(92, 80, 70, 0.5);
  margin-bottom: 28px;
  padding: 8px 20px;
  border: 1px solid rgba(97, 85, 65, 0.2);
  border-radius: 100px;
}
.hero-eyebrow::before, .hero-eyebrow::after {
  content: '—'; opacity: 0.5;
}
.hero-title {
  font-family: var(--ff-display);
  font-size: clamp(52px, 8vw, 96px);
  font-weight: 700;
  line-height: 1.0;
  color: var(--navbar);
  margin-bottom: 16px;
  letter-spacing: -1px;
}
.hero-title em {
  font-style: italic;
  color: var(--gold-light);
}
.hero-subtitle {
  font-size: 17px;
  color: var(--warm);
  max-width: 520px;
  margin: 0 auto 40px;
  font-weight: 300;
  line-height: 1.8;
}
.hero-actions {
  display: flex; align-items: center; justify-content: center;
  gap: 16px; flex-wrap: wrap;
}
.btn-hero-primary {
  padding: 14px 36px;
  background: var(--gold);
  color: var(--ink);
  border: none; border-radius: 100px;
  font-size: 14px; font-weight: 600;
  cursor: pointer; text-decoration: none;
  letter-spacing: 0.5px;
  transition: all 0.25s;
  display: inline-flex; align-items: center; gap: 8px;
  font-family: var(--ff-body);
}
.btn-hero-primary:hover { background: var(--gold-light); transform: translateY(-2px); box-shadow: 0 12px 40px rgba(200,169,110,0.3); }
.btn-hero-secondary {
  padding: 14px 32px;
  background: transparent;
  color: var(--cream);
  border: 1px solid rgba(200,169,110,0.3);
  border-radius: 100px;
  font-size: 14px; font-weight: 500;
  cursor: pointer; text-decoration: none;
  transition: all 0.25s;
  display: inline-flex; align-items: center; gap: 8px;
  font-family: var(--ff-body);
}
.btn-hero-secondary:hover { border-color: var(--gold); color: var(--gold-light); background: rgba(200,169,110,0.05); }
.hero-scroll {
  position: absolute; bottom: 40px; left: 50%;
  transform: translateX(-50%);
  display: flex; flex-direction: column; align-items: center; gap: 8px;
  color: var(--muted); font-size: 11px; letter-spacing: 2px;
  text-transform: uppercase;
}
.hero-scroll-line {
  width: 1px; height: 48px;
  background: linear-gradient(to bottom, var(--gold-dim), transparent);
  animation: scrollPulse 2s ease-in-out infinite;
}
@keyframes scrollPulse {
  0%, 100% { opacity: 0.4; transform: scaleY(1); }
  50% { opacity: 1; transform: scaleY(1.1); }
}

/* ============================================================
   SECTION COMMONS
   ============================================================ */
.section { padding: 100px 5%; }
.section-alt { background: var(--deep); }
.section-header { text-align: center; margin-bottom: 64px; }
.section-eyebrow {
  font-family: var(--ff-mono);
  font-size: 11px; letter-spacing: 3px;
  text-transform: uppercase;
  color: rgba(232,213,196,0.5);
  margin-bottom: 16px;
}
.section-title {
  font-family: var(--ff-display);
  font-size: clamp(32px, 4vw, 52px);
  font-weight: 600;
  color: var(--navbar);
  line-height: 1.2;
  margin-bottom: 16px;
}
.section-title em { font-style: italic; color: var(--gold-light); }
.section-desc {
  color: var(--warm);
  max-width: 520px;
  margin: 0 auto;
  font-size: 16px;
  font-weight: 300;
}

/* ============================================================
   ABOUT / STATS
   ============================================================ */
.about-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 80px;
  align-items: center;
  max-width: 1100px;
  margin: 0 auto;
}
.about-visual {
  position: relative;
}
.about-frame {
  width: 100%; aspect-ratio: 4/5;
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 4px;
  overflow: hidden;
  position: relative;
  display: flex; align-items: center; justify-content: center;
}
.about-frame-bg {
  position: absolute; inset: 0;
  background:
    radial-gradient(ellipse at 30% 40%, rgba(200,169,110,0.12) 0%, transparent 60%),
    radial-gradient(ellipse at 80% 80%, rgba(200,169,110,0.06) 0%, transparent 50%);
}
.about-frame-text {
  font-family: var(--ff-display);
  font-size: 80px;
  opacity: 0.08;
  color: var(--gold);
  transform: rotate(-10deg);
  user-select: none;
}
.about-corner {
  position: absolute;
  width: 24px; height: 24px;
  border-color: var(--gold-dim);
  border-style: solid;
  border-width: 0;
}
.about-corner.tl { top: -8px; left: -8px; border-top-width: 2px; border-left-width: 2px; }
.about-corner.br { bottom: -8px; right: -8px; border-bottom-width: 2px; border-right-width: 2px; }
.about-badge {
  position: absolute;
  bottom: 24px; right: -20px;
  background: var(--gold);
  color: var(--ink);
  padding: 16px 20px;
  border-radius: 4px;
  text-align: center;
}
.about-badge-num {
  font-family: var(--ff-display);
  font-size: 32px; font-weight: 700;
  line-height: 1;
}
.about-badge-label { font-size: 11px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; }

.about-content { }
.about-tag {
  display: inline-block;
  font-family: var(--ff-mono);
  font-size: 11px; letter-spacing: 2px;
  text-transform: uppercase;
  color: var(--gold-dim);
  margin-bottom: 20px;
}
.about-heading {
  font-family: var(--ff-display);
  font-size: 40px; font-weight: 600;
  color: var(--navbar);
  line-height: 1.2;
  margin-bottom: 20px;
}
.about-heading em { font-style: italic; color: var(--gold-light); }
.about-para {
  color: var(--warm);
  font-size: 15px;
  font-weight: 300;
  line-height: 1.9;
  margin-bottom: 16px;
}
.about-divider {
  width: 48px; height: 2px;
  background: linear-gradient(to right, var(--gold), transparent);
  margin: 24px 0;
}
.about-features {
  display: grid; grid-template-columns: 1fr 1fr;
  gap: 16px; margin-top: 28px;
}
.about-feat {
  display: flex; gap: 12px; align-items: flex-start;
}
.about-feat-icon {
  width: 32px; height: 32px; flex-shrink: 0;
  background: rgba(200,169,110,0.1);
  border: 1px solid rgba(200,169,110,0.2);
  border-radius: 6px;
  display: flex; align-items: center; justify-content: center;
  font-size: 14px;
}
.about-feat-title { font-size: 13px; font-weight: 600; color: var(--cream); margin-bottom: 2px; }
.about-feat-desc { font-size: 12px; color: var(--muted); }

/* ============================================================
   ORDER SECTION
   ============================================================ */
#order { background: var(--ink); }

.order-layout {
  display: grid;
  grid-template-columns: 1fr 380px;
  gap: 32px;
  max-width: 1300px;
  margin: 0 auto;
}

/* FILTER + SEARCH BAR */
.order-controls {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 32px;
}
.search-wrap {
  flex: 1; min-width: 200px;
  position: relative;
}
.search-icon {
  position: absolute; left: 14px; top: 50%;
  transform: translateY(-50%);
  color: var(--muted); font-size: 14px; pointer-events: none;
}
.search-input {
  width: 100%;
  padding: 10px 14px 10px 40px;
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 100px;
  color: var(--cream);
  font-family: var(--ff-body);
  font-size: 14px;
  transition: border-color 0.2s;
}
.search-input:focus { outline: none; border-color: var(--gold-dim); }
.search-input::placeholder { color: var(--muted); }

.filter-tabs {
  display: flex; gap: 8px; flex-wrap: wrap;
}
.filter-tab {
  padding: 8px 18px;
  background: transparent;
  border: 1px solid var(--border);
  border-radius: 100px;
  color: var(--muted);
  font-size: 13px; font-weight: 500;
  cursor: pointer; font-family: var(--ff-body);
  transition: all 0.2s;
  white-space: nowrap;
}
.filter-tab:hover { border-color: var(--gold-dim); color: var(--cream); }
.filter-tab.active { background: var(--gold); color: var(--ink); border-color: var(--gold); font-weight: 600; }

/* MENU GRID */
.menu-section-label {
  font-family: var(--ff-mono);
  font-size: 10px; letter-spacing: 3px;
  text-transform: uppercase;
  color: var(--gold-dim);
  margin: 24px 0 16px;
  display: flex; align-items: center; gap: 12px;
}
.menu-section-label::after {
  content: '';
  flex: 1; height: 1px;
  background: linear-gradient(to right, var(--border), transparent);
}

.menu-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 16px;
}

.menu-card {
  background: #fff;
  border: 1px solid var(--border-soft);
  border-radius: 12px;
  overflow: hidden;
  cursor: pointer;
  transition: all 0.25s;
  position: relative;
}
.menu-card:hover {
  border-color: rgba(200,169,110,0.35);
  transform: translateY(-4px);
  box-shadow: 0 16px 40px rgba(0,0,0,0.4), 0 0 0 1px rgba(200,169,110,0.1);
}
.menu-card.out-of-stock { opacity: 0.5; cursor: not-allowed; pointer-events: none; }

.menu-card-img {
  position: relative;
  height: 140px;
  overflow: hidden;
  background: var(--deep);
}
.menu-card-img img {
  width: 100%; height: 100%;
  object-fit: cover;
  transition: transform 0.4s;
}
.menu-card:hover .menu-card-img img { transform: scale(1.06); }
.menu-card-img-placeholder {
  width: 100%; height: 100%;
  display: flex; align-items: center; justify-content: center;
  background: linear-gradient(135deg, var(--card) 0%, var(--surface) 100%);
}
.menu-card-img-placeholder span {
  font-family: var(--ff-display);
  font-size: 11px; letter-spacing: 2px;
  text-transform: uppercase;
  color: var(--muted);
}
.menu-card-badge-kat {
  position: absolute; top: 10px; left: 10px;
  background: rgba(10,8,5,0.75);
  backdrop-filter: blur(8px);
  padding: 3px 10px;
  border-radius: 100px;
  font-size: 10px; font-weight: 600;
  letter-spacing: 1px; text-transform: uppercase;
  color: var(--gold-light);
  border: 1px solid rgba(200,169,110,0.2);
}
.menu-card-badge-stock {
  position: absolute; top: 10px; right: 10px;
  background: rgba(10,8,5,0.75);
  backdrop-filter: blur(8px);
  padding: 3px 8px;
  border-radius: 100px;
  font-size: 10px; font-weight: 600;
  font-family: var(--ff-mono);
  color: var(--warm);
  border: 1px solid var(--border);
}
.menu-card-badge-habis {
  position: absolute; inset: 0;
  background: rgba(10,8,5,0.7);
  display: flex; align-items: center; justify-content: center;
  font-family: var(--ff-mono);
  font-size: 11px; letter-spacing: 2px; text-transform: uppercase;
  color: var(--danger);
  backdrop-filter: blur(3px);
}

.menu-card-body { padding: 14px; }
.menu-card-name {
  font-size: 15px; font-weight: 600;
  color: var(--navbar);
  margin-bottom: 5px;
  line-height: 1.3;
}
.menu-card-desc {
  font-size: 12px; color: var(--muted);
  line-height: 1.5;
  margin-bottom: 10px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.menu-card-footer {
  display: flex; align-items: center; justify-content: space-between;
}
.menu-card-price {
  font-family: var(--ff-mono);
  font-size: 14px; font-weight: 700;
  color: var(--gold-light);
}
.btn-add {
  width: 32px; height: 32px;
  background: var(--gold);
  border: none; border-radius: 50%;
  color: var(--ink);
  font-size: 18px; font-weight: 600;
  cursor: pointer; display: flex; align-items: center; justify-content: center;
  transition: all 0.2s;
  line-height: 1;
}
.btn-add:hover { background: var(--gold-light); transform: scale(1.1); }

.no-results {
  grid-column: 1/-1;
  text-align: center; padding: 60px 20px;
}
.no-results-icon { font-size: 48px; margin-bottom: 12px; opacity: 0.4; }
.no-results-text { color: var(--muted); font-size: 14px; }

/* CART PANEL */
.cart-panel {
  position: sticky;
  top: 90px;
  height: calc(100vh - 110px);
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 16px;
  display: flex; flex-direction: column;
  overflow: hidden;
}
.cart-panel-head {
  padding: 20px 22px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; justify-content: space-between;
}
.cart-panel-title {
  font-family: var(--ff-display);
  font-size: 18px; font-weight: 600;
  color: var(--navbar);
}
.cart-panel-count {
  background: var(--gold);
  color: var(--ink);
  font-family: var(--ff-mono);
  font-size: 12px; font-weight: 700;
  padding: 2px 10px; border-radius: 100px;
}
.cart-items-wrap { flex: 1; overflow-y: auto; padding: 16px 22px; }
.cart-item {
  display: flex; align-items: flex-start; gap: 10px;
  padding: 12px 0;
  border-bottom: 1px solid var(--border-soft);
}
.cart-item:last-child { border-bottom: none; }
.cart-item-info { flex: 1; }
.cart-item-name { font-size: 13px; font-weight: 500; color: var(--cream); margin-bottom: 3px; }
.cart-item-price { font-family: var(--ff-mono); font-size: 11px; color: var(--muted); }
.cart-qty-ctrl { display: flex; align-items: center; gap: 8px; }
.qty-btn {
  width: 26px; height: 26px; border-radius: 6px;
  background: var(--card); border: 1px solid var(--border);
  color: var(--cream); font-size: 15px;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; transition: all 0.15s;
}
.qty-btn:hover { background: var(--gold); color: var(--ink); border-color: var(--gold); }
.qty-val { font-family: var(--ff-mono); font-size: 13px; color: var(--cream); min-width: 20px; text-align: center; }
.cart-item-sub { font-family: var(--ff-mono); font-size: 13px; color: var(--gold-light); min-width: 72px; text-align: right; }

.cart-empty-state {
  text-align: center; padding: 40px 20px;
}
.cart-empty-icon { font-size: 36px; margin-bottom: 10px; opacity: 0.3; }
.cart-empty-text { font-size: 13px; color: var(--muted); }

.cart-panel-foot {
  padding: 20px 22px;
  border-top: 1px solid var(--border);
  background: var(--card);
}
.cart-total-row {
  display: flex; justify-content: space-between; align-items: center;
  margin-bottom: 16px;
}
.cart-total-label { font-size: 13px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
.cart-total-val { font-family: var(--ff-mono); font-size: 22px; font-weight: 700; color: var(--navbar); }

.form-group { margin-bottom: 12px; }
.form-label {
  display: block; margin-bottom: 5px;
  font-size: 11px; font-weight: 600;
  text-transform: uppercase; letter-spacing: 1px;
  color: var(--muted);
}
.form-control {
  width: 100%; padding: 9px 12px;
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--cream);
  font-size: 13px; font-family: var(--ff-body);
  transition: border-color 0.2s;
}
.form-control:focus { outline: none; border-color: var(--gold-dim); }
.form-control option { background: var(--card); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

.btn-checkout {
  width: 100%; padding: 13px;
  background: var(--gold);
  color: var(--ink);
  border: none; border-radius: 10px;
  font-family: var(--ff-body);
  font-size: 14px; font-weight: 700;
  cursor: pointer; letter-spacing: 0.3px;
  transition: all 0.2s;
  margin-top: 8px;
}
.btn-checkout:hover:not(:disabled) { background: var(--gold-light); transform: translateY(-1px); box-shadow: 0 8px 24px rgba(200,169,110,0.3); }
.btn-checkout:disabled { background: var(--border); color: var(--muted); cursor: not-allowed; }

/* ============================================================
   MAPS SECTION
   ============================================================ */
.maps-section { background: var(--surface); padding: 100px 5%; }
.maps-inner {
  max-width: 1200px; margin: 0 auto;
  display: grid; grid-template-columns: 1fr 1fr;
  gap: 60px; align-items: center;
}
.maps-info { }
.maps-tag {
  font-family: var(--ff-mono);
  font-size: 11px; letter-spacing: 3px;
  text-transform: uppercase;
  color: var(--gold-dim);
  margin-bottom: 20px;
}
.maps-title {
  font-family: var(--ff-display);
  font-size: 40px; font-weight: 600;
  color: var(--white); line-height: 1.2;
  margin-bottom: 16px;
}
.maps-title em { font-style: italic; color: var(--gold-light); }
.maps-desc {
  color: var(--warm); font-size: 15px;
  font-weight: 300; line-height: 1.8;
  margin-bottom: 28px;
}
.maps-details { margin-bottom: 28px; }
.maps-detail-item {
  display: flex; gap: 14px; align-items: flex-start;
  padding: 12px 0;
  border-bottom: 1px solid var(--border-soft);
}
.maps-detail-item:last-child { border-bottom: none; }
.maps-detail-icon {
  width: 36px; height: 36px; flex-shrink: 0;
  background: rgba(200,169,110,0.08);
  border: 1px solid rgba(200,169,110,0.15);
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 15px;
}
.maps-detail-title { font-size: 12px; font-weight: 600; color: var(--gold-light); text-transform: uppercase; letter-spacing: 0.5px; }
.maps-detail-val { font-size: 14px; color: var(--cream); margin-top: 2px; }

.btn-maps {
  display: inline-flex; align-items: center; gap: 10px;
  padding: 13px 28px;
  background: var(--gold);
  color: var(--ink);
  border: none; border-radius: 100px;
  font-size: 14px; font-weight: 600;
  text-decoration: none;
  transition: all 0.25s;
}
.btn-maps:hover { background: var(--gold-light); transform: translateY(-2px); box-shadow: 0 8px 28px rgba(200,169,110,0.3); }

.maps-embed {
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid var(--border);
  position: relative;
  aspect-ratio: 4/3;
  box-shadow: 0 24px 60px rgba(0,0,0,0.5);
}
.maps-embed iframe {
  width: 100%; height: 100%;
  border: none; display: block;
}
.maps-embed-overlay {
  position: absolute; inset: 0;
  pointer-events: none;
  box-shadow: inset 0 0 40px rgba(10,8,5,0.3);
  border-radius: 16px;
}

/* ============================================================
   FOOTER
   ============================================================ */
.footer {
  background: var(--navbar);
  border-top: 1px solid rgba(245,230,211,0.1);
  padding: 60px 5% 32px;
}
.footer-inner {
  max-width: 1200px; margin: 0 auto;
  display: grid; grid-template-columns: 2fr 1fr 1fr;
  gap: 48px; margin-bottom: 48px;
}
.footer-brand-name {
  font-family: var(--ff-display);
  font-size: 24px; font-weight: 600;
  color: #F5E6D3;
  margin-bottom: 10px;
}
.footer-brand-desc {
  font-size: 14px; color: var(--muted);
  font-weight: 300; line-height: 1.7;
  max-width: 280px;
}
.footer-col-title {
  font-family: var(--ff-mono);
  font-size: 10px; letter-spacing: 2px;
  text-transform: uppercase;
  color: var(--gold-dim);
  margin-bottom: 16px;
}
.footer-links { list-style: none; }
.footer-links li { margin-bottom: 10px; }
.footer-links a {
  color: rgba(232,213,196,0.6); font-size: 14px;
  text-decoration: none; transition: color 0.2s;
}
.footer-links a:hover { color: #F5E6D3; }
.footer-bottom {
  max-width: 1200px; margin: 0 auto;
  padding-top: 24px;
  border-top: 1px solid var(--border-soft);
  display: flex; justify-content: space-between; align-items: center;
}
.footer-copy { font-size: 13px; color: var(--muted); }
.footer-copy span { color: var(--gold-dim); }

/* ============================================================
   ALERT
   ============================================================ */
.alert {
  padding: 13px 18px; border-radius: 10px;
  font-size: 14px; margin-bottom: 20px;
  border-left: 3px solid;
  display: flex; align-items: center; gap: 10px;
}
.alert-danger { background: rgba(192,96,74,0.12); color: #e07a64; border-color: var(--danger); }
.alert-success { background: rgba(90,158,114,0.12); color: #7bc496; border-color: var(--success); }

/* ============================================================
   QR MODAL
   ============================================================ */
.qr-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,0.88);
  backdrop-filter: blur(8px);
  z-index: 500;
  align-items: center; justify-content: center;
}
.qr-overlay.show { display: flex; }
.qr-box {
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 40px;
  width: 100%; max-width: 380px;
  text-align: center;
  position: relative;
}
.qr-success-icon {
  width: 56px; height: 56px;
  background: rgba(90,158,114,0.15);
  border: 2px solid var(--success);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 24px; margin: 0 auto 16px;
}
.qr-modal-title {
  font-family: var(--ff-display);
  font-size: 22px; font-weight: 600;
  color: var(--navbar); margin-bottom: 6px;
}
.qr-modal-sub { font-size: 13px; color: var(--muted); margin-bottom: 24px; }
.qr-code-wrap {
  background: white; padding: 16px;
  border-radius: 12px; display: inline-block;
  margin-bottom: 20px;
  box-shadow: 0 8px 32px rgba(0,0,0,0.4);
}
.kode-display {
  font-family: var(--ff-mono);
  font-size: 24px; font-weight: 700;
  color: var(--gold-light);
  letter-spacing: 3px; margin-bottom: 8px;
}
.qr-hint { font-size: 13px; color: var(--muted); margin-bottom: 24px; }
.btn-qr-done {
  padding: 12px 36px;
  background: var(--gold); color: var(--ink);
  border: none; border-radius: 100px;
  font-family: var(--ff-body);
  font-size: 14px; font-weight: 700;
  cursor: pointer; transition: all 0.2s;
}
.btn-qr-done:hover { background: var(--gold-light); }

/* ============================================================
   DESCRIPTION TOOLTIP / HOVER CARD
   ============================================================ */
.desc-modal-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,0.75); backdrop-filter: blur(6px);
  z-index: 400; align-items: center; justify-content: center;
}
.desc-modal-overlay.show { display: flex; }
.desc-modal {
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 16px; width: 100%; max-width: 420px;
  overflow: hidden;
}
.desc-modal-img {
  height: 180px; background: var(--card);
  display: flex; align-items: center; justify-content: center;
  overflow: hidden;
}
.desc-modal-img img { width: 100%; height: 100%; object-fit: cover; }
.desc-modal-body { padding: 24px; }
.desc-modal-kat {
  font-family: var(--ff-mono);
  font-size: 10px; letter-spacing: 2px;
  text-transform: uppercase; color: var(--gold-dim);
  margin-bottom: 6px;
}
.desc-modal-name {
  font-family: var(--ff-display);
  font-size: 22px; font-weight: 600;
  color: var(--navbar); margin-bottom: 8px;
}
.desc-modal-desc {
  font-size: 14px; color: var(--warm);
  font-weight: 300; line-height: 1.7;
  margin-bottom: 16px;
}
.desc-modal-price {
  font-family: var(--ff-mono);
  font-size: 20px; font-weight: 700;
  color: var(--gold-light); margin-bottom: 16px;
}
.desc-modal-stock {
  font-size: 12px; color: var(--muted); margin-bottom: 16px;
}
.desc-modal-foot {
  display: flex; gap: 10px;
}
.btn-desc-close {
  flex: 1; padding: 11px;
  background: transparent; border: 1px solid var(--border);
  border-radius: 8px; color: var(--muted);
  font-family: var(--ff-body); font-size: 13px;
  cursor: pointer; transition: all 0.15s;
}
.btn-desc-close:hover { border-color: var(--warm); color: var(--cream); }
.btn-desc-add {
  flex: 2; padding: 11px;
  background: var(--gold); color: var(--ink);
  border: none; border-radius: 8px;
  font-family: var(--ff-body); font-size: 14px; font-weight: 700;
  cursor: pointer; transition: all 0.2s;
}
.btn-desc-add:hover { background: var(--gold-light); }
</style>
</head>
<body>

<!-- ============================================================
     NAVBAR
     ============================================================ -->
<nav class="navbar" id="navbar">
  <a href="#" class="nav-brand">
    <img src="assets/logo.png" alt="Logo" class="nav-logo">
    Black Cup
  </a>
  <ul class="nav-links">
    <li><a href="#about">About</a></li>
    <li><a href="#order">Order</a></li>
    <li><a href="#location">Lokasi</a></li>
  </ul>
  <div class="nav-cart">
    <button class="cart-btn" onclick="document.getElementById('cartSidebar').scrollIntoView({behavior:'smooth'})">
      🛒 <span>Keranjang</span>
      <span class="cart-count"><?= $total_item_keranjang ?></span>
    </button>
    <a href="login.php" class="btn-staff">Staff ↗</a>
  </div>
</nav>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="hero" id="home">
  <div class="hero-bg"></div>
  <div class="hero-grain"></div>
  <div class="hero-line"></div>
  <div class="hero-line"></div>
  <div class="hero-line"></div>

  <div class="hero-content">
    <div class="hero-eyebrow">Est. 2024 · Premium Cafe</div>
    <h1 class="hero-title">
      Where Every<br>
      Sip <em>Tells</em> a Story
    </h1>
    <p class="hero-subtitle">
      Sebuah ruang untuk merasakan kopi terbaik, momen terbaik, dan percakapan terbaik dalam suasana yang tak terlupakan.
    </p>
    <div class="hero-actions">
      <a href="#order" class="btn-hero-primary">Pesan Sekarang ↓</a>
      <a href="#about" class="btn-hero-secondary">Tentang Kami</a>
    </div>
  </div>

  <div class="hero-scroll">
    <div class="hero-scroll-line"></div>
    <span>Scroll</span>
  </div>
</section>

<!-- ============================================================
     ABOUT
     ============================================================ -->
<section class="section section-alt" id="about">
  <div class="about-grid">
    <div class="about-visual">
      <div class="about-corner tl"></div>
      <div class="about-corner br"></div>
      <div class="about-frame">
        <div class="about-frame-bg"></div>
        <div class="about-frame-text">BC</div>
        <div class="about-badge">
          <div class="about-badge-num">100%</div>
          <div class="about-badge-label">Halal</div>
        </div>
      </div>
    </div>
    <div class="about-content">
      <div class="about-tag">// Our Story</div>
      <h2 class="about-heading">Crafted with <em>Passion</em>,<br>Served with Soul</h2>
      <p class="about-para">Black Cup lahir dari cinta mendalam terhadap kopi. Setiap cangkir yang kami sajikan adalah hasil dari pemilihan biji kopi terbaik, proses roasting yang cermat, dan tangan barista yang berdedikasi.</p>
      <p class="about-para">Kami percaya kopi bukan sekadar minuman — ia adalah pengalaman. Sebuah ritual pagi, percakapan sore, atau ketenangan malam.</p>
      <div class="about-divider"></div>
      <div class="about-features">
        <div class="about-feat">
          <div class="about-feat-icon">🌱</div>
          <div>
            <div class="about-feat-title">Biji Pilihan</div>
            <div class="about-feat-desc">100% Arabica grade premium</div>
          </div>
        </div>
        <div class="about-feat">
          <div class="about-feat-icon">🔥</div>
          <div>
            <div class="about-feat-title">Fresh Roast</div>
            <div class="about-feat-desc">Dipanggang segar tiap minggu</div>
          </div>
        </div>
        <div class="about-feat">
          <div class="about-feat-icon">👨‍🍳</div>
          <div>
            <div class="about-feat-title">Expert Barista</div>
            <div class="about-feat-desc">Terlatih & bersertifikasi</div>
          </div>
        </div>
        <div class="about-feat">
          <div class="about-feat-icon">🏡</div>
          <div>
            <div class="about-feat-title">Cozy Space</div>
            <div class="about-feat-desc">Nyaman untuk kerja & santai</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     ORDER SECTION
     ============================================================ -->
<section class="section" id="order" style="padding-top:80px;">
  <div class="section-header">
    <div class="section-eyebrow">// Menu & Order</div>
    <h2 class="section-title">Pilih <em>Favorit</em> Anda</h2>
    <p class="section-desc">Jelajahi menu kami dan pesan langsung di sini. Barista kami siap menyajikan yang terbaik.</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger" style="max-width:1300px;margin:0 auto 20px;"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="order-layout">
    <!-- MENU SIDE -->
    <div id="menuSide">
      <!-- SEARCH + FILTER -->
      <div class="order-controls">
        <div class="search-wrap">
          <span class="search-icon">🔍</span>
          <input type="text" class="search-input" id="searchInput"
            placeholder="Cari menu...">
        </div>
        <div class="filter-tabs" id="filterTabs">
          <button class="filter-tab active" data-kat="all">Semua</button>
          <?php foreach ($kategori_list as $kat): ?>
          <button class="filter-tab" data-kat="<?= htmlspecialchars($kat) ?>"><?= htmlspecialchars($kat) ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- MENU ITEMS (rendered by PHP, filtered by JS) -->
      <div id="menuContainer">
        <?php
        $grouped = [];
        foreach ($menus_all as $m) $grouped[$m['kategori']][] = $m;
        foreach ($grouped as $kat => $items):
        ?>
        <div class="menu-kat-group" data-kat="<?= htmlspecialchars($kat) ?>">
          <div class="menu-section-label"><?= htmlspecialchars($kat) ?></div>
          <div class="menu-grid">
          <?php foreach ($items as $m): ?>
            <div class="menu-card <?= $m['stock'] <= 0 ? 'out-of-stock':'' ?>"
                 data-name="<?= htmlspecialchars(strtolower($m['nama_menu'])) ?>"
                 data-kat="<?= htmlspecialchars($m['kategori']) ?>">
              <div class="menu-card-img">
                <?php if ($m['gambar'] && file_exists('uploads/menu/'.$m['gambar'])): ?>
                  <img src="uploads/menu/<?= htmlspecialchars($m['gambar']) ?>"
                       alt="<?= htmlspecialchars($m['nama_menu']) ?>"
                       loading="lazy">
                <?php else: ?>
                  <div class="menu-card-img-placeholder">
                    <span><?= htmlspecialchars($m['kategori']) ?></span>
                  </div>
                <?php endif; ?>
                <span class="menu-card-badge-kat"><?= htmlspecialchars($m['kategori']) ?></span>
                <?php if ($m['stock'] > 0): ?>
                <span class="menu-card-badge-stock"><?= $m['stock'] ?> left</span>
                <?php else: ?>
                <div class="menu-card-badge-habis">Habis</div>
                <?php endif; ?>
              </div>
              <div class="menu-card-body">
                <div class="menu-card-name"><?= htmlspecialchars($m['nama_menu']) ?></div>
                <?php if ($m['deskripsi']): ?>
                <div class="menu-card-desc"><?= htmlspecialchars($m['deskripsi']) ?></div>
                <?php endif; ?>
                <div class="menu-card-footer">
                  <div class="menu-card-price"><?= formatRupiah($m['harga']) ?></div>
                  <div style="display:flex;gap:6px;align-items:center;">
                    <button class="qty-btn" style="width:28px;height:28px;border-radius:6px;background:var(--surface);border:1px solid var(--border);color:var(--muted);cursor:pointer;font-size:13px;"
                      onclick="showDesc(<?= htmlspecialchars(json_encode($m)) ?>)" title="Lihat deskripsi">ℹ</button>
                    <?php if ($m['stock'] > 0): ?>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="action" value="tambah">
                      <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                      <button type="submit" class="btn-add">+</button>
                    </form>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <div id="noResults" class="no-results" style="display:none;">
          <div class="no-results-icon">☕</div>
          <div class="no-results-text">Tidak ada menu yang ditemukan.</div>
        </div>
      </div>
    </div>

    <!-- CART PANEL -->
    <div id="cartSidebar">
      <div class="cart-panel">
        <div class="cart-panel-head">
          <div class="cart-panel-title">Pesanan Anda</div>
          <div class="cart-panel-count"><?= $total_item_keranjang ?> item</div>
        </div>
        <div class="cart-items-wrap">
          <?php if (empty($_SESSION['keranjang'])): ?>
            <div class="cart-empty-state">
              <div class="cart-empty-icon">🛒</div>
              <div class="cart-empty-text">Keranjang kosong.<br>Pilih menu favorit Anda!</div>
            </div>
          <?php else: ?>
            <?php foreach ($_SESSION['keranjang'] as $mid => $item): ?>
            <div class="cart-item">
              <div class="cart-item-info">
                <div class="cart-item-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                <div class="cart-item-price"><?= formatRupiah($item['harga']) ?> /pcs</div>
              </div>
              <div class="cart-qty-ctrl">
                <form method="POST" style="display:inline">
                  <input type="hidden" name="action" value="update_qty">
                  <input type="hidden" name="menu_id" value="<?= $mid ?>">
                  <input type="hidden" name="qty" value="<?= $item['qty']-1 ?>">
                  <button type="submit" class="qty-btn">−</button>
                </form>
                <span class="qty-val"><?= $item['qty'] ?></span>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="action" value="update_qty">
                  <input type="hidden" name="menu_id" value="<?= $mid ?>">
                  <input type="hidden" name="qty" value="<?= $item['qty']+1 ?>">
                  <button type="submit" class="qty-btn">+</button>
                </form>
              </div>
              <div class="cart-item-sub"><?= formatRupiah($item['subtotal']) ?></div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <div class="cart-panel-foot">
          <div class="cart-total-row">
            <span class="cart-total-label">Total</span>
            <span class="cart-total-val"><?= formatRupiah($total_keranjang) ?></span>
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
                <label class="form-label">Tipe</label>
                <select name="tipe_pesanan" class="form-control" required>
                  <option value="Dine In">Dine In</option>
                  <option value="Take Away">Take Away</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Bayar</label>
                <select name="metode_pembayaran" class="form-control" required>
                  <option value="Tunai">Tunai</option>
                  <option value="Non Tunai">Non Tunai</option>
                </select>
              </div>
            </div>
            <button type="submit" class="btn-checkout"
              <?= empty($_SESSION['keranjang']) ? 'disabled' : '' ?>>
              Checkout →
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     MAPS SECTION
     ============================================================ -->
<section class="maps-section" id="location">
  <div class="maps-inner">
    <div class="maps-info">
      <div class="maps-tag">// Find Us</div>
      <h2 class="maps-title">Kunjungi <em>Kami</em></h2>
      <p class="maps-desc">Kami berlokasi di pusat kota, mudah dijangkau dan selalu siap menyambut Anda dengan secangkir kopi terbaik.</p>
      <div class="maps-details">
        <div class="maps-detail-item">
          <div class="maps-detail-icon">📍</div>
          <div>
            <div class="maps-detail-title">Alamat</div>
            <div class="maps-detail-val"> Jl. Ikan Hiu, Tumumpa Dua, Kec. Tuminting, Kota Manado, Sulawesi Utara</div>
          </div>
        </div>
        <div class="maps-detail-item">
          <div class="maps-detail-icon">🕐</div>
          <div>
            <div class="maps-detail-title">Jam Buka</div>
            <div class="maps-detail-val">Senin – Minggu: 08.00 – 22.00 WITA</div>
          </div>
        </div>
        <div class="maps-detail-item">
          <div class="maps-detail-icon">📶</div>
          <div>
            <div class="maps-detail-title">Fasilitas</div>
            <div class="maps-detail-val">Free WiFi · Cozy Seating · Power Outlet</div>
          </div>
        </div>
      </div>
      <a href="https://maps.app.goo.gl/wjgZSTT86DY6yga78?g_st=aw" target="_blank" class="btn-maps">
        📍 Buka di Google Maps
      </a>
    </div>
    <div class="maps-embed">
      <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3988.416670667901!2d124.84489009999999!3d1.5187753!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x32879f0048eb6717%3A0xf3eaee5f23ce7fca!2sBlack%20Cup%20Coffee%20Boulevard!5e0!3m2!1sid!2sid!4v1777366634689!5m2!1sid!2sid" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">

      </iframe>
      <div class="maps-embed-overlay"></div>
    </div>
  </div>
</section>

<!-- ============================================================
     FOOTER
     ============================================================ -->
<footer class="footer">
  <div class="footer-inner">
    <div>
      <div class="footer-brand-name">☕ Black Cup</div>
      <div class="footer-brand-desc">Sebuah ruang untuk menikmati kopi terbaik, momen terbaik, dan percakapan yang tak terlupakan.</div>
    </div>
    <div>
      <div class="footer-col-title">Navigasi</div>
      <ul class="footer-links">
        <li><a href="#home">Beranda</a></li>
        <li><a href="#about">About</a></li>
        <li><a href="#order">Order</a></li>
        <li><a href="#location">Lokasi</a></li>
      </ul>
    </div>
    <div>
      <div class="footer-col-title">Info</div>
      <ul class="footer-links">
        <li><a href="login.php">Staff Login</a></li>
        <li><a href="https://maps.app.goo.gl/wjgZSTT86DY6yga78?g_st=aw" target="_blank">Google Maps</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="footer-copy">© 2024 <span>Black Cup Cafe</span>. All rights reserved.</div>
  </div>
</footer>

<!-- ============================================================
     QR MODAL (setelah checkout)
     ============================================================ -->
<?php if ($kode_order_baru): ?>
<div class="qr-overlay show" id="qrModal">
  <div class="qr-box">
    <div class="qr-success-icon">✓</div>
    <div class="qr-modal-title">Order Berhasil!</div>
    <div class="qr-modal-sub">Tunjukkan QR Code ini ke kasir untuk diproses</div>
    <div class="qr-code-wrap">
      <div id="qrcode"></div>
    </div>
    <div class="kode-display"><?= htmlspecialchars($kode_order_baru) ?></div>
    <div class="qr-hint">Screenshot atau simpan kode ini</div>
    <button class="btn-qr-done" onclick="document.getElementById('qrModal').classList.remove('show')">
      Selesai ✓
    </button>
  </div>
</div>
<script>
new QRCode(document.getElementById("qrcode"), {
  text: "<?= $kode_order_baru ?>",
  width: 180, height: 180,
  colorDark: "#000000", colorLight: "#ffffff",
  correctLevel: QRCode.CorrectLevel.H
});
</script>
<?php endif; ?>

<!-- DESCRIPTION MODAL -->
<div class="desc-modal-overlay" id="descModal">
  <div class="desc-modal">
    <div class="desc-modal-img" id="descImg"></div>
    <div class="desc-modal-body">
      <div class="desc-modal-kat" id="descKat"></div>
      <div class="desc-modal-name" id="descName"></div>
      <div class="desc-modal-desc" id="descDesc"></div>
      <div class="desc-modal-price" id="descPrice"></div>
      <div class="desc-modal-stock" id="descStock"></div>
      <div class="desc-modal-foot">
        <button class="btn-desc-close" onclick="closeDesc()">Tutup</button>
        <form method="POST" style="flex:2;" id="descAddForm">
          <input type="hidden" name="action" value="tambah">
          <input type="hidden" name="menu_id" id="descMenuId">
          <button type="submit" class="btn-desc-add" style="width:100%;">+ Tambah ke Keranjang</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
// ---- NAVBAR SCROLL ----
window.addEventListener('scroll', function() {
  var nb = document.getElementById('navbar');
  if (window.scrollY > 60) nb.classList.add('scrolled');
  else nb.classList.remove('scrolled');
});

// ---- FILTER & SEARCH ----
var currentKat = 'all';

document.querySelectorAll('.filter-tab').forEach(function(btn) {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.filter-tab').forEach(function(b){ b.classList.remove('active'); });
    this.classList.add('active');
    currentKat = this.dataset.kat;
    applyFilter();
  });
});

document.getElementById('searchInput').addEventListener('input', function() {
  applyFilter();
});

function applyFilter() {
  var keyword = document.getElementById('searchInput').value.toLowerCase().trim();
  var groups = document.querySelectorAll('.menu-kat-group');
  var totalVisible = 0;

  groups.forEach(function(group) {
    var kat = group.dataset.kat;
    var katMatch = (currentKat === 'all' || currentKat === kat);
    var cards = group.querySelectorAll('.menu-card');
    var groupVisible = 0;

    cards.forEach(function(card) {
      var nameMatch = !keyword || card.dataset.name.includes(keyword);
      if (katMatch && nameMatch) {
        card.style.display = '';
        groupVisible++;
      } else {
        card.style.display = 'none';
      }
    });

    group.style.display = groupVisible > 0 ? '' : 'none';
    totalVisible += groupVisible;
  });

  document.getElementById('noResults').style.display = totalVisible === 0 ? 'flex' : 'none';
}

// ---- DESCRIPTION MODAL ----
function showDesc(menu) {
  document.getElementById('descKat').textContent = menu.kategori;
  document.getElementById('descName').textContent = menu.nama_menu;
  document.getElementById('descDesc').textContent = menu.deskripsi || 'Tidak ada deskripsi.';
  document.getElementById('descPrice').textContent = 'Rp ' + parseInt(menu.harga).toLocaleString('id-ID');
  document.getElementById('descStock').textContent = 'Stock tersisa: ' + menu.stock + ' porsi';
  document.getElementById('descMenuId').value = menu.id;

  var imgEl = document.getElementById('descImg');
  if (menu.gambar) {
    imgEl.innerHTML = '<img src="uploads/menu/' + menu.gambar + '" alt="">';
  } else {
    imgEl.innerHTML = '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--card);font-family:var(--ff-display);color:var(--muted);font-size:14px;letter-spacing:2px;">' + menu.kategori + '</div>';
  }

  if (parseInt(menu.stock) <= 0) {
    document.getElementById('descAddForm').style.display = 'none';
  } else {
    document.getElementById('descAddForm').style.display = '';
  }

  document.getElementById('descModal').classList.add('show');
}

function closeDesc() {
  document.getElementById('descModal').classList.remove('show');
}

document.getElementById('descModal').addEventListener('click', function(e) {
  if (e.target === this) closeDesc();
});
</script>
</body>
</html>
