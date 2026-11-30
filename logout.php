<?php
/**
 * Logout Script — Safely ends the current user session.
 */
require_once __DIR__ . '/includes/auth.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

// Start fresh session only to display a friendly flash message
session_start();
setFlash('info', 'You have been logged out successfully.');
redirect('login.php');
