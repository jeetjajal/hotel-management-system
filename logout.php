<?php
// ============================================================
// logout.php — User logout (root level)
//
// BUGS FIXED:
// 1. Previous version only cleared admin keys (admin_id, admin_name).
//    User keys (user_id, user_name, user_email) were LEFT in session.
//    After "logout", user was still logged in → login.php redirect to index.php.
//    Also: if admin was previously logged in, admin_id persisted after user logout
//    → next visit to login.php, isAdmin()=true → redirected to admin dashboard.
//    Fixed: now destroys the ENTIRE session, clearing all keys.
//
// 2. Double session_start() without status check → PHP Notice.
//    Fixed: session_status() check before every session_start().
//
// 3. CRLF line endings → converted to LF.
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

// Save cart so guest can keep browsing after logout
$cart = $_SESSION['cart'] ?? [];

// Destroy ALL session data — both user AND admin keys
session_unset();
session_destroy();

// Start a clean new session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_regenerate_id(true);

// Restore only cart (user is now a guest but keeps their cart)
$_SESSION['cart'] = $cart;

// Redirect to homepage
header('Location: index.php');
exit();