<?php
// ============================================
// BLACK CUP CAFE - MANAJEMEN MENU
// ============================================

session_start();
require_once 'koneksi.php';
require_once 'includes/auth.php';

if ($_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$current_page = 'menu';
$pesan = '';
$error = '';
$edit_menu = null;

// ---- TAMBAH MENU ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $nama     = sanitize($conn, $_POST['nama_menu'] ?? '');
    $kategori = sanitize($conn, $_POST['kategori'] ?? '');
    $harga    = (float)$_POST['harga'];
    $deskripsi= sanitize($conn, $_POST['deskripsi'] ?? '');
    $stock    = max(0, (int)$_POST['stock']);
    $tersedia = isset($_POST['tersedia']) ? 1 : 0;
    $gambar   = '';

    if (empty($nama) || empty($kategori) || $harga <= 0) {
        $error = 'Nama, kategori, dan harga wajib diisi dengan benar.';
    } else {
        if (!empty($_FILES['gambar']['name'])) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $error = 'Format gambar tidak didukung.';
            } elseif ($_FILES['gambar']['size'] > 2*1024*1024) {
                $error = 'Ukuran gambar maksimal 2MB.';
            } else {
                if (!is_dir('uploads/menu')) mkdir('uploads/menu', 0777, true);
                $gambar = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $_FILES['gambar']['name']);
                move_uploaded_file($_FILES['gambar']['tmp_name'], "uploads/menu/$gambar");
            }
        }
        if (!$error) {
            $g = $gambar ? "'$gambar'" : "NULL";
            $d = $deskripsi ? "'$deskripsi'" : "NULL";
            mysqli_query($conn, "INSERT INTO menu (nama_menu, kategori, harga, deskripsi, gambar, stock, tersedia)
                VALUES ('$nama','$kategori',$harga,$d,$g,$stock,$tersedia)");
            $pesan = "Menu <strong>$nama</strong> berhasil ditambahkan.";
        }
    }
}

// ---- EDIT MENU ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id       = (int)$_POST['menu_id'];
    $nama     = sanitize($conn, $_POST['nama_menu'] ?? '');
    $kategori = sanitize($conn, $_POST['kategori'] ?? '');
    $harga    = (float)$_POST['harga'];
    $deskripsi= sanitize($conn, $_POST['deskripsi'] ?? '');
    $stock    = max(0, (int)$_POST['stock']);
    $tersedia = isset($_POST['tersedia']) ? 1 : 0;

    if (empty($nama) || empty($kategori) || $harga <= 0) {
        $error = 'Nama, kategori, dan harga wajib diisi.';
    } else {
        $old    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT gambar FROM menu WHERE id=$id"));
        $gambar = $old['gambar'] ?? '';

        if (!empty($_FILES['gambar']['name'])) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $error = 'Format gambar tidak valid.';
            } else {
                if (!is_dir('uploads/menu')) mkdir('uploads/menu', 0777, true);
                $new_g = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $_FILES['gambar']['name']);
                move_uploaded_file($_FILES['gambar']['tmp_name'], "uploads/menu/$new_g");
                if ($gambar && file_exists("uploads/menu/$gambar")) @unlink("uploads/menu/$gambar");
                $gambar = $new_g;
            }
        }
        if (!$error) {
            $g = $gambar ? "'$gambar'" : "NULL";
            $d = $deskripsi ? "'$deskripsi'" : "NULL";
            mysqli_query($conn, "UPDATE menu SET nama_menu='$nama', kategori='$kategori', harga=$harga,
                deskripsi=$d, gambar=$g, stock=$stock, tersedia=$tersedia WHERE id=$id");
            $pesan = "Menu berhasil diupdate.";
        }
    }
}

// ---- HAPUS MENU ----
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id = (int)$_GET['id'];
    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT gambar FROM menu WHERE id=$id"));
    if ($old && $old['gambar'] && file_exists("uploads/menu/{$old['gambar']}")) @unlink("uploads/menu/{$old['gambar']}");
    mysqli_query($conn, "DELETE FROM menu WHERE id=$id");
    $pesan = 'Menu berhasil dihapus.';
}

// ---- TOGGLE TERSEDIA ----
if (isset($_GET['action']) && $_GET['action'] === 'toggle') {
    $id  = (int)$_GET['id'];
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT tersedia FROM menu WHERE id=$id"));
    $new = $row['tersedia'] ? 0 : 1;
    mysqli_query($conn, "UPDATE menu SET tersedia=$new WHERE id=$id");
    header('Location: menu.php');
    exit;
}

// ---- LOAD EDIT ----
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $edit_menu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM menu WHERE id=$id LIMIT 1"));
}

$menu_q = mysqli_query($conn, "SELECT * FROM menu ORDER BY kategori, nama_menu");

$kat_q = mysqli_query($conn, "SELECT DISTINCT kategori FROM menu ORDER BY kategori");
$kategori_list = [];
while ($k = mysqli_fetch_row($kat_q)) $kategori_list[] = $k[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Menu — Black Cup</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.menu-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;}
.menu-card{
    background:var(--darker);border:1px solid var(--border);
    border-radius:10px;overflow:hidden;transition:border-color 0.15s;
}
.menu-card:hover{border-color:var(--caramel);}
.menu-img{
    height:120px;background:var(--card);
    display:flex;align-items:center;justify-content:center;
    font-size:40px;position:relative;overflow:hidden;
}
.menu-img img{width:100%;height:100%;object-fit:cover;}
.no-img-placeholder{
    width:100%;height:100%;
    display:flex;align-items:center;justify-content:center;
    background:linear-gradient(135deg,var(--card),var(--darker));
    font-family:'Space Mono',monospace;font-size:11px;
    letter-spacing:2px;text-transform:uppercase;color:var(--gray);
}
.menu-badge-off{
    position:absolute;top:8px;right:8px;
    background:rgba(224,82,82,0.9);
    color:white;font-size:10px;padding:2px 8px;
    border-radius:10px;font-weight:700;
}
.menu-body{padding:12px 14px;}
.menu-name{font-size:14px;font-weight:600;margin-bottom:2px;}
.menu-kat{font-size:10px;color:var(--gray);text-transform:uppercase;letter-spacing:1.5px;margin-bottom:6px;}
.menu-desc{
    font-size:12px;color:var(--gray);
    line-height:1.5;margin-bottom:8px;
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
}
.menu-price{
    font-family:'Space Mono',monospace;font-size:13px;
    color:var(--caramel);font-weight:700;margin-bottom:6px;
}
.stock-badge{
    display:inline-flex;align-items:center;gap:4px;
    font-size:11px;padding:2px 8px;border-radius:10px;
    margin-bottom:10px;
}
.stock-ok{background:rgba(82,201,122,0.1);color:var(--success);border:1px solid rgba(82,201,122,0.2);}
.stock-low{background:rgba(232,201,126,0.1);color:var(--caramel);border:1px solid rgba(232,201,126,0.2);}
.stock-zero{background:rgba(224,82,82,0.1);color:var(--danger);border:1px solid rgba(224,82,82,0.2);}
.menu-actions{display:flex;gap:6px;}
.menu-toggle{
    flex:1;padding:6px;background:transparent;
    border:1px solid var(--border);border-radius:6px;
    color:var(--gray);font-size:11px;cursor:pointer;transition:all 0.15s;
}
.menu-toggle:hover{border-color:var(--success);color:var(--success);}
.textarea-ctrl{
    width:100%;padding:10px 14px;
    background:var(--darker);border:1px solid var(--border);
    border-radius:8px;color:var(--white);font-size:13px;
    font-family:'DM Sans',sans-serif;
    transition:border-color 0.15s;resize:vertical;min-height:80px;
}
.textarea-ctrl:focus{outline:none;border-color:var(--caramel);}
</style>
</head>
<body>
<div class="layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="page-title">Manajemen Menu</div>
                <div class="page-subtitle">Kelola daftar menu, stok, dan deskripsi</div>
            </div>
            <button class="btn btn-primary" onclick="showModal('modalTambah')">+ Tambah Menu</button>
        </div>
        <div class="content">
            <?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

            <div class="card">
                <div class="card-title">// Daftar Menu</div>
                <div class="menu-grid">
                <?php while ($m = mysqli_fetch_assoc($menu_q)):
                    $stock_class = $m['stock'] > 10 ? 'stock-ok' : ($m['stock'] > 0 ? 'stock-low' : 'stock-zero');
                    $stock_label = $m['stock'] > 0 ? $m['stock'].' stok' : 'Habis';
                ?>
                    <div class="menu-card">
                        <div class="menu-img">
                            <?php if ($m['gambar'] && file_exists('uploads/menu/'.$m['gambar'])): ?>
                                <img src="uploads/menu/<?= htmlspecialchars($m['gambar']) ?>" alt="">
                            <?php else: ?>
                                <div class="no-img-placeholder"><?= htmlspecialchars($m['kategori']) ?></div>
                            <?php endif; ?>
                            <?php if (!$m['tersedia']): ?>
                                <div class="menu-badge-off">OFF</div>
                            <?php endif; ?>
                        </div>
                        <div class="menu-body">
                            <div class="menu-name"><?= htmlspecialchars($m['nama_menu']) ?></div>
                            <div class="menu-kat"><?= htmlspecialchars($m['kategori']) ?></div>
                            <?php if ($m['deskripsi']): ?>
                            <div class="menu-desc"><?= htmlspecialchars($m['deskripsi']) ?></div>
                            <?php endif; ?>
                            <div class="menu-price"><?= formatRupiah($m['harga']) ?></div>
                            <div class="<?= $stock_class ?> stock-badge">📦 <?= $stock_label ?></div>
                            <div class="menu-actions">
                                <a href="?action=edit&id=<?= $m['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="?action=toggle&id=<?= $m['id'] ?>" class="menu-toggle">
                                    <?= $m['tersedia'] ? '🟢 On' : '🔴 Off' ?>
                                </a>
                                <a href="?action=hapus&id=<?= $m['id'] ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Hapus menu ini?')">✕</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal" style="max-width:560px;">
        <div class="modal-title">// Tambah Menu Baru</div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="tambah">
            <div class="form-group">
                <label class="form-label">Nama Menu</label>
                <input type="text" name="nama_menu" class="form-control" placeholder="Nama menu" required>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <input type="text" name="kategori" class="form-control"
                        placeholder="Coffee..." list="cat-list" required>
                    <datalist id="cat-list">
                        <?php foreach ($kategori_list as $k): ?>
                        <option value="<?= htmlspecialchars($k) ?>">
                        <?php endforeach; ?>
                        <option value="Coffee"><option value="Non Coffee"><option value="Makanan">
                    </datalist>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga (Rp)</label>
                    <input type="number" name="harga" class="form-control" placeholder="25000" min="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Stok</label>
                    <input type="number" name="stock" class="form-control" placeholder="50" min="0" value="50" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Deskripsi</label>
                <textarea name="deskripsi" class="textarea-ctrl"
                    placeholder="Deskripsi singkat menu ini..."></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Gambar Menu</label>
                <input type="file" name="gambar" class="form-control" accept="image/*">
                <div style="font-size:11px;color:var(--gray);margin-top:4px;">Max 2MB. JPG/PNG/WEBP. Disarankan rasio 4:3.</div>
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="tersedia" value="1" checked>
                    <span class="form-label" style="margin:0;">Tersedia untuk dipesan</span>
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalTambah')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<?php if ($edit_menu): ?>
<div class="modal-overlay show" id="modalEdit">
    <div class="modal" style="max-width:560px;">
        <div class="modal-title">// Edit Menu</div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="menu_id" value="<?= $edit_menu['id'] ?>">
            <div class="form-group">
                <label class="form-label">Nama Menu</label>
                <input type="text" name="nama_menu" class="form-control"
                    value="<?= htmlspecialchars($edit_menu['nama_menu']) ?>" required>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <input type="text" name="kategori" class="form-control"
                        value="<?= htmlspecialchars($edit_menu['kategori']) ?>"
                        list="cat-list2" required>
                    <datalist id="cat-list2">
                        <option value="Coffee"><option value="Non Coffee"><option value="Makanan">
                    </datalist>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga (Rp)</label>
                    <input type="number" name="harga" class="form-control"
                        value="<?= $edit_menu['harga'] ?>" min="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Stok</label>
                    <input type="number" name="stock" class="form-control"
                        value="<?= $edit_menu['stock'] ?>" min="0" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Deskripsi</label>
                <textarea name="deskripsi" class="textarea-ctrl"
                    placeholder="Deskripsi singkat menu ini..."><?= htmlspecialchars($edit_menu['deskripsi'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Gambar Baru (kosongkan jika tidak ganti)</label>
                <?php if ($edit_menu['gambar'] && file_exists('uploads/menu/'.$edit_menu['gambar'])): ?>
                <div style="margin-bottom:8px;">
                    <img src="uploads/menu/<?= htmlspecialchars($edit_menu['gambar']) ?>"
                        style="height:70px;border-radius:6px;border:1px solid var(--border);object-fit:cover;">
                </div>
                <?php endif; ?>
                <input type="file" name="gambar" class="form-control" accept="image/*">
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="tersedia" value="1" <?= $edit_menu['tersedia']?'checked':'' ?>>
                    <span class="form-label" style="margin:0;">Tersedia untuk dipesan</span>
                </label>
            </div>
            <div class="modal-actions">
                <a href="menu.php" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Update Menu</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function showModal(id) { document.getElementById(id).classList.add('show'); }
function hideModal(id) { document.getElementById(id).classList.remove('show'); }
document.querySelectorAll('.modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (e.target === el) el.classList.remove('show');
    });
});
</script>
</body>
</html>