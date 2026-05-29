<?php
// set_periode.php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['periode_id'])) {
    $_SESSION['active_periode_id'] = $_POST['periode_id'];
    
    // Redirect back to the page they were on, or to dashboard if not provided
    $redirect = $_POST['redirect_url'] ?? 'pages/dashboard.php';
    
    // Strip any existing ?periode_id= param from the redirect URL to avoid confusion
    $redirect = preg_replace('/(\?|&)periode_id=[^&]*/', '$1', $redirect);
    $redirect = rtrim($redirect, '?&');
    
    header("Location: $redirect");
    exit;
}

header("Location: pages/dashboard.php");
exit;
