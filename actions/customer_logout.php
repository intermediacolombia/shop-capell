<?php
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_auth.php';
customerLogout($pdo);
header('Location: ' . URLBASE . '/customer-login');
exit;
