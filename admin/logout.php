<?php
// ============================================================
// admin/logout.php — Admin logout
//
// BUGS FIXED:
// 1. session_start() called without session_status() check → PHP Notice
//    that broke cookie headers → next login attempt failed.
// 2. Only unset() was used, session was never destroyed.
//    Session ID cookie remained → browser sent old cookie → PHP reloaded
//    old session data → admin_id still present → "login only works once" bug.
// 3. CRLF line endings → converted to LF.
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

// Destroy ALL session data for security
session_unset();
session_destroy();

// Start a clean new session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_regenerate_id(true);

// Redirect to admin login
header('Location: login.php');
exit();