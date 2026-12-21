<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if nobody is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /info2180-finalproject/login.php');
    exit;
}

// Call this on admin-only pages
function requireAdmin() {
    if (($_SESSION['role'] ?? '') !== 'Admin') {
        http_response_code(403);
        echo 'Access denied. Admins only.';
        exit;
    }
}