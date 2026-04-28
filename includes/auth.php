<?php
// Guard: hanya untuk user yang sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
