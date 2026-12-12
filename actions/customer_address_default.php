<?php
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_auth.php';
customerStartSession(); $user = customerUser($pdo);
if (!$user) { http_response_code(403); exit; }
$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $pdo->prepare('UPDATE user_addresses SET is_default=0 WHERE user_id=?')->execute([(int)$user['id']]);
    $pdo->prepare('UPDATE user_addresses SET is_default=1 WHERE id=? AND user_id=?')->execute([$id, (int)$user['id']]);
}
header('Location: ' . URLBASE . '/customer-dashboard#addresses'); exit;
