<?php
// ============================================
// BLACK CUP CAFE - MANAJEMEN USER
// ============================================

session_start();
require_once 'koneksi.php';
require_once 'includes/auth.php';

if ($_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$current_page = 'user';
$pesan = '';
$error = '';
$edit_user = null;

// ---- TAMBAH USER ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'tambah') {
    $nama     = sanitize($conn, $_POST['nama'] ?? '');
    $username = sanitize($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = sanitize($conn, $_POST['role'] ?? '');

    if (empty($nama) || empty($username) || empty($password) || empty($role)) {
        $error = 'Semua field wajib diisi.';
    } elseif (!in_array($role, ['admin', 'kasir'])) {
        $error = 'Role tidak valid.';
    } else {
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username='$username'");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Username <strong>$username</strong> sudah digunakan.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($conn, "INSERT INTO users (nama, username, password, role) VALUES ('$nama','$username','$hash','$role')");
            $pesan = "User <strong>$username</strong> berhasil ditambahkan.";
        }
    }
}

// ---- EDIT USER ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $id       = (int)$_POST['user_id'];
    $nama     = sanitize($conn, $_POST['nama'] ?? '');
    $username = sanitize($conn, $_POST['username'] ?? '');
    $role     = sanitize($conn, $_POST['role'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($nama) || empty($username) || empty($role)) {
        $error = 'Nama, username, dan role wajib diisi.';
    } else {
        // Cek username duplicate (kecuali diri sendiri)
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username='$username' AND id!=$id");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Username sudah digunakan user lain.";
        } else {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE users SET nama='$nama', username='$username', role='$role', password='$hash' WHERE id=$id");
            } else {
                mysqli_query($conn, "UPDATE users SET nama='$nama', username='$username', role='$role' WHERE id=$id");
            }
            $pesan = "User berhasil diupdate.";
        }
    }
}

// ---- HAPUS USER ----
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id = (int)$_GET['id'];
    if ($id === (int)$_SESSION['user_id']) {
        $error = 'Tidak dapat menghapus akun sendiri.';
    } else {
        mysqli_query($conn, "DELETE FROM users WHERE id=$id");
        $pesan = 'User berhasil dihapus.';
    }
}

// ---- LOAD EDIT DATA ----
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $q = mysqli_query($conn, "SELECT * FROM users WHERE id=$id LIMIT 1");
    $edit_user = mysqli_fetch_assoc($q);
}

// Fetch all users
$users_q = mysqli_query($conn, "SELECT * FROM users ORDER BY role, nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Users — Black Cup</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="page-title">Manajemen User</div>
                <div class="page-subtitle">Kelola akun admin dan kasir</div>
            </div>
            <button class="btn btn-primary" onclick="showModal('modalTambah')">+ Tambah User</button>
        </div>
        <div class="content">
            <?php if ($pesan): ?>
                <div class="alert alert-success"><?= $pesan ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-title">// Daftar User</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $no=1; while ($u = mysqli_fetch_assoc($users_q)): ?>
                            <tr>
                                <td class="text-gray"><?= $no++ ?></td>
                                <td><?= htmlspecialchars($u['nama']) ?></td>
                                <td class="font-mono"><?= htmlspecialchars($u['username']) ?></td>
                                <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                                <td class="text-gray"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                                <td>
                                    <a href="?action=edit&id=<?= $u['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                                    <a href="?action=hapus&id=<?= $u['id'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Hapus user <?= htmlspecialchars($u['username']) ?>?')">Hapus</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay <?= (!$edit_user && $error) ? 'show' : '' ?>" id="modalTambah">
    <div class="modal">
        <div class="modal-title">// Tambah User Baru</div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required>
            </div>
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Username login" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required>
            </div>
            <div class="form-group">
                <label class="form-label">Role</label>
                <select name="role" class="form-control" required>
                    <option value="kasir">Kasir</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalTambah')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<?php if ($edit_user): ?>
<div class="modal-overlay show" id="modalEdit">
    <div class="modal">
        <div class="modal-title">// Edit User</div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="user_id" value="<?= $edit_user['id'] ?>">
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control"
                    value="<?= htmlspecialchars($edit_user['nama']) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control"
                    value="<?= htmlspecialchars($edit_user['username']) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password Baru (kosongkan jika tidak ganti)</label>
                <input type="password" name="password" class="form-control" placeholder="Password baru...">
            </div>
            <div class="form-group">
                <label class="form-label">Role</label>
                <select name="role" class="form-control" required>
                    <option value="kasir" <?= $edit_user['role']==='kasir'?'selected':'' ?>>Kasir</option>
                    <option value="admin" <?= $edit_user['role']==='admin'?'selected':'' ?>>Admin</option>
                </select>
            </div>
            <div class="modal-actions">
                <a href="user.php" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Update</button>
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
