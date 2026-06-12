<?php
// ============================================================
// config.php — Royal Palace Hotel v5.1
// Place at: C:\xampp\htdocs\hotel\config.php
// ============================================================

// ── Session: start once, hardened ────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    // Secure session cookie settings
    session_set_cookie_params([
        'lifetime' => 7200,          // 2 hours
        'path'     => '/',
        'httponly' => true,          // No JS access to cookie
        'samesite' => 'Lax',         // CSRF protection
    ]);
    session_start();
}

// ── Database ─────────────────────────────────────────────────
define('DB_HOST',   'localhost');
define('DB_USER',   'root');
define('DB_PASS',   '');               // Change if you set a MySQL password
define('DB_NAME',   'hotel_management');
define('SITE_NAME', 'Royal Palace Hotel');
define('GST_ROOM',  0.12);   // 12% on rooms
define('GST_FOOD',  0.05);   // 5%  on food
define('GST_EVENT', 0.18);   // 18% on events

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die('<!DOCTYPE html><html><head>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body style="background:#f8f9fa;font-family:sans-serif;">
    <div class="container" style="max-width:600px;margin:80px auto;text-align:center;">
    <div style="background:#fff;border-radius:16px;padding:40px;box-shadow:0 4px 24px rgba(0,0,0,.1);">
    <div style="font-size:3rem;margin-bottom:16px;">⚠️</div>
    <h3 style="color:#dc3545;">Database Error</h3>
    <p style="color:#666;margin:12px 0;">'.mysqli_connect_error().'</p>
    <div style="background:#f8f9fa;border-radius:10px;padding:18px;text-align:left;font-size:.9rem;line-height:2.2;">
    <strong>Fix steps:</strong><br>
    1. Open <a href="http://localhost/phpmyadmin">phpMyAdmin</a><br>
    2. Create database: <strong>hotel_management</strong><br>
    3. Import <strong>database.sql</strong><br>
    4. Make sure XAMPP MySQL is running (green)
    </div>
    </div></div></body></html>');
}
mysqli_set_charset($conn, 'utf8mb4');

// ── Auth helpers ──────────────────────────────────────────────
function isLoggedIn() { return isset($_SESSION['user_id']);  }
function isAdmin()    { return isset($_SESSION['admin_id']); }

function requireLogin() {
    if (!isLoggedIn()) {
        if (!isset($_SESSION['redirect_after_login']))
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        $pre = (strpos($_SERVER['PHP_SELF'] ?? '', '/admin/') !== false) ? '../' : '';
        header("Location: {$pre}login.php");
        exit();
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        // Inside /admin/ subfolder → redirect to sibling login.php
        // At root level → redirect to admin/login.php
        if (strpos($_SERVER['PHP_SELF'] ?? '', '/admin/') !== false) {
            header("Location: login.php");
        } else {
            header("Location: admin/login.php");
        }
        exit();
    }
}

// ── Utilities ─────────────────────────────────────────────────
function sanitize($d) {
    global $conn;
    return mysqli_real_escape_string($conn, trim((string)$d));
}

function redirect($url) {
    // Clean up any output buffering issues before redirect
    if (ob_get_level()) ob_end_clean();
    header("Location: $url");
    exit();
}

function formatPrice($p) {
    return '&#8377;' . number_format((float)$p, 2);
}

function calculateNights($ci, $co) {
    return max(1, (new DateTime($ci))->diff(new DateTime($co))->days);
}

function generateBillNumber() {
    return 'BILL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function getCartCount() {
    return array_sum(array_column($_SESSION['cart'] ?? [], 'quantity'));
}

function getCartTotal() {
    $t = 0;
    foreach ($_SESSION['cart'] ?? [] as $i) $t += $i['price'] * $i['quantity'];
    return $t;
}

function getUserName()  { return $_SESSION['user_name']  ?? 'Guest'; }
function getAdminName() { return $_SESSION['admin_name'] ?? 'Admin'; }

function getDisplayName() {
    if (isAdmin()) return $_SESSION['admin_name'] ?? 'Admin';
    if (isLoggedIn()) return $_SESSION['user_name'] ?? 'User';
    return 'Guest';
}

function setAlert($msg, $type = 'success') {
    $_SESSION['alert'] = ['msg' => $msg, 'type' => $type];
}

function showAlert() {
    if (!isset($_SESSION['alert'])) return '';
    $a = $_SESSION['alert'];
    unset($_SESSION['alert']);
    $map = [
        'success' => ['#d4edda','#155724','✓'],
        'error'   => ['#f8d7da','#721c24','✕'],
        'warning' => ['#fff3cd','#856404','⚠'],
        'info'    => ['#cce5ff','#004085','ℹ'],
    ];
    [$bg, $cl, $ic] = $map[$a['type']] ?? $map['info'];
    return "<div style='background:{$bg};color:{$cl};border-left:4px solid {$cl};
        border-radius:10px;padding:14px 18px;margin-bottom:18px;
        font-size:.9rem;display:flex;align-items:center;gap:10px;'>
        <strong>{$ic}</strong> " . htmlspecialchars($a['msg']) . "</div>";
}