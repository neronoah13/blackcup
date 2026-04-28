<?php
// ============================================
// BLACK CUP CAFE - KONEKSI DATABASE
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'black_cup');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die('<div style="font-family:monospace;background:#1a1a1a;color:#ff4444;padding:20px;border-radius:8px;margin:20px;">
        <strong>Koneksi Database Gagal!</strong><br>
        Error: ' . mysqli_connect_error() . '<br><br>
        Pastikan:<br>
        1. XAMPP MySQL sudah berjalan<br>
        2. Database "black_cup" sudah dibuat<br>
        3. Import file database.sql
    </div>');
}

mysqli_set_charset($conn, 'utf8mb4');

// Helper: sanitize input
function sanitize($conn, $data) {
    return mysqli_real_escape_string($conn, trim($data));
}

// Helper: generate kode order unik
function generateKodeOrder($conn) {
    do {
        $kode = 'BC-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
        $cek = mysqli_query($conn, "SELECT id FROM orders WHERE kode_order='$kode'");
    } while (mysqli_num_rows($cek) > 0);
    return $kode;
}

// Helper: format rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
