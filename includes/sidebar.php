<?php
// Sidebar component — expects $current_page variable
$role = $_SESSION['user_role'];
$nama = $_SESSION['user_nama'];
$initial = strtoupper(substr($nama, 0, 2));
$current = $current_page ?? '';
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <img src="assets/logo.png" alt="Logo" class="img-logo">
        <div class="logo-text">Black Cup</div>
        <div class="logo-sub">Cafe System</div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="dashboard.php" class="nav-link <?= $current==='dashboard'?'active':'' ?>">
            <span class="icon">⊞</span> Dashboard
        </a>
        <?php if ($role === 'kasir'): ?>
        <a href="kasir.php" class="nav-link <?= $current==='kasir'?'active':'' ?>">
            <span class="icon">🧾</span> Kasir
        </a>
        <?php endif; ?>
        <a href="order.php" class="nav-link <?= $current==='order'?'active':'' ?>">
            <span class="icon">📋</span> Orders
        </a>
        <a href="transaksi.php" class="nav-link <?= $current==='transaksi'?'active':'' ?>">
            <span class="icon">💰</span> Transaksi
        </a>
        <?php if ($role === 'admin'): ?>
        <div class="nav-section-label" style="margin-top:8px;">Admin</div>
        <a href="menu.php" class="nav-link <?= $current==='menu'?'active':'' ?>">
            <span class="icon">☕</span> Menu
        </a>
        <a href="user.php" class="nav-link <?= $current==='user'?'active':'' ?>">
            <span class="icon">👤</span> Users
        </a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= $initial ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($nama) ?></div>
                <div class="user-role"><?= $role ?></div>
            </div>
        </div>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</aside>
