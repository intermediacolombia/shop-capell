<?php
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_auth.php';
customerStartSession();
$user = customerUser($pdo);
if (!$user || $_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(403); exit('No autorizado'); }
$department = trim((string)($_POST['department'] ?? ''));
$city = trim((string)($_POST['city'] ?? ''));
$address = trim((string)($_POST['address_line'] ?? ''));
$postal = trim((string)($_POST['postal_code'] ?? ''));
$directions = trim((string)($_POST['directions'] ?? ''));
$default = isset($_POST['is_default']) ? 1 : 0;
$id = (int)($_POST['id'] ?? 0);
if ($department === '' || $city === '' || $address === '') exit('Completa los campos obligatorios.');
if ($default) $pdo->prepare('UPDATE user_addresses SET is_default=0 WHERE user_id=?')->execute([(int)$user['id']]);
if ($id > 0) {
    $stmt = $pdo->prepare('UPDATE user_addresses SET department=?, city=?, address_line=?, postal_code=?, directions=?, is_default=? WHERE id=? AND user_id=?');
    $stmt->execute([$department, $city, $address, $postal, $directions, $default, $id, (int)$user['id']]);
} else {
    $stmt = $pdo->prepare('INSERT INTO user_addresses (user_id, department, city, address_line, postal_code, directions, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([(int)$user['id'], $department, $city, $address, $postal, $directions, $default]);
}
header('Location: ' . URLBASE . '/customer-dashboard#addresses');
exit;
