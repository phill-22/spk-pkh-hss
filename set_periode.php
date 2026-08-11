<?php
// set_periode.php
session_start();

$periodeId = $_REQUEST['periode_id'] ?? null;
if ($periodeId !== null) {
    $_SESSION['active_periode_id'] = $periodeId;
    
    // Redirect back to the page they were on, or to dashboard if not provided
    $redirect = $_REQUEST['redirect_url'] ?? 'pages/dashboard.php';
    
    // Strip any existing ?periode_id= param from the redirect URL to avoid confusion
    $redirect = preg_replace('/(\?|&)periode_id=[^&]*/', '$1', $redirect);
    $redirect = rtrim($redirect, '?&');
    
    header("Location: $redirect");
    exit;
}

header("Location: pages/dashboard.php");
exit;
