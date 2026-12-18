
<?php

require_once __DIR__ . '/../../config/auth.php';

// Clear all session data
$_SESSION = [];

// Destroy session
session_destroy();

// Return to login
header("Location: /subscription_based");
exit;
