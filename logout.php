<?php
require_once __DIR__ . '/session.php';

// Clear all session data
$_SESSION = [];
session_destroy();

// Redirect to homepage
header('Location: /hotel/index.php');
exit;