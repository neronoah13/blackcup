<?php
session_start();
require_once 'koneksi.php';
if (isset($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' LIMIT 1");
        $user = mysqli_fetch_assoc($q);
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['username']  = $user['username'];
            header('Location: dashboard.php'); exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Login — Black Cup Cafe</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Nunito:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
    --bg:#F5E6D3;--card:#EAD7C0;--border:#D4BC9C;
    --caramel:#C68B59;--caramel-h:#A47148;
    --text:#2E1F1C;--text-soft:#6B4F4F;--text-muted:#9B7D7D;
    --danger:#C0503A;--navbar:#4B2E2B;
    --ff-head:'Poppins',sans-serif;--ff-body:'Nunito',sans-serif;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{
    font-family:var(--ff-body);
    background:var(--bg);
    min-height:100vh;
    display:flex;align-items:center;justify-content:center;
    color:var(--text);
    position:relative;overflow:hidden;
}
/* Warm ambient blobs */
body::before{
    content:'';position:fixed;inset:0;
    background:
        radial-gradient(ellipse 60% 50% at 10% 20%,rgba(198,139,89,0.18) 0%,transparent 60%),
        radial-gradient(ellipse 50% 40% at 90% 80%,rgba(75,46,43,0.1) 0%,transparent 60%),
        radial-gradient(ellipse 40% 60% at 50% 50%,rgba(234,215,192,0.5) 0%,transparent 70%);
    pointer-events:none;
}
/* Decorative coffee ring */
body::after{
    content:'☕';position:fixed;
    bottom:-60px;right:-40px;
    font-size:280px;opacity:0.04;
    pointer-events:none;
    transform:rotate(-15deg);
}
.login-wrap{
    width:100%;max-width:420px;padding:20px;
    position:relative;z-index:1;
}
.brand{text-align:center;margin-bottom:32px;}
.brand-icon{
    margin-top: 1px;
    width:100px;height:60px;
}
.brand-logo{
    font-family:var(--ff-head);
    font-size:28px;font-weight:700;
    color:var(--navbar);letter-spacing:-0.5px;
}
.brand-sub{
    font-size:11px;color:var(--text-muted);
    text-transform:uppercase;letter-spacing:3px;
    margin-top:4px;font-family:var(--ff-head);
}
.login-card{
    background:#fff;
    border:1.5px solid var(--border);
    border-radius:20px;padding:32px;
    box-shadow:0 8px 40px rgba(75,46,43,0.12),0 2px 8px rgba(75,46,43,0.06);
}
.login-title{
    font-family:var(--ff-head);
    font-size:15px;font-weight:700;
    color:var(--text);
    margin-bottom:24px;padding-bottom:16px;
    border-bottom:2px solid var(--border);
    display:flex;align-items:center;gap:8px;
}
.login-title::before{
    content:'';display:inline-block;
    width:4px;height:16px;background:var(--caramel);border-radius:2px;
}
.form-group{margin-bottom:16px;}
.form-label{
    display:block;margin-bottom:6px;
    font-size:11px;font-weight:700;
    text-transform:uppercase;letter-spacing:1px;
    color:var(--text-soft);font-family:var(--ff-head);
}
.form-control{
    width:100%;padding:11px 14px;
    background:var(--bg);border:1.5px solid var(--border);
    border-radius:10px;color:var(--text);font-size:14px;
    font-family:var(--ff-body);transition:all 0.2s;
}
.form-control:focus{
    outline:none;border-color:var(--caramel);background:#fff;
    box-shadow:0 0 0 3px rgba(198,139,89,0.12);
}
.form-control::placeholder{color:var(--text-muted);}
.btn-login{
    width:100%;padding:13px;
    background:var(--caramel);color:#fff;
    border:none;border-radius:10px;
    font-size:14px;font-weight:700;
    font-family:var(--ff-head);
    cursor:pointer;letter-spacing:0.5px;
    transition:all 0.2s;margin-top:8px;
    box-shadow:0 4px 14px rgba(198,139,89,0.35);
}
.btn-login:hover{
    background:var(--caramel-h);
    transform:translateY(-1px);
    box-shadow:0 6px 20px rgba(198,139,89,0.45);
}
.alert{
    padding:12px 14px;border-radius:10px;
    font-size:13px;margin-bottom:16px;
    background:rgba(192,80,58,0.08);color:var(--danger);
    border:1px solid rgba(192,80,58,0.2);
    border-left:4px solid var(--danger);
    font-family:var(--ff-body);
}
.login-hint{
    text-align:center;margin-top:20px;
    font-size:13px;color:var(--text-muted);
    font-family:var(--ff-body);
}
.login-hint a{
    color:var(--caramel);text-decoration:none;font-weight:600;
    transition:color 0.15s;
}
.login-hint a:hover{color:var(--caramel-h);}
</style>
</head>
<body>
<div class="login-wrap">
    <div class="brand">
        <img src="assets/logo.png" alt="Logo" class="brand-icon">
        <div class="brand-logo">Black Cup</div>
        <div class="brand-sub">Cafe Management System</div>
    </div>
    <div class="login-card">
        <div class="login-title">Staff Login</div>
        <?php if ($error): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    placeholder="Masukkan username" autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••">
            </div>
            <button type="submit" class="btn-login">Masuk →</button>
        </form>
    </div>
    <div class="login-hint">
        <a href="index.php">← Kembali ke Halaman Cafe</a>
    </div>
</div>
</body>
</html>
