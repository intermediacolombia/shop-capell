<?php
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_auth.php';
header('Content-Type: application/json; charset=utf-8'); customerStartSession(); $user = customerUser($pdo);
if (!$user) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Inicia sesión para guardar favoritos.']); exit; }
$product = (int)($_POST['product_id'] ?? 0);
if ($product <= 0) { echo json_encode(['ok'=>false,'msg'=>'Producto inválido.']); exit; }
$check = $pdo->prepare('SELECT 1 FROM user_favorites WHERE user_id=? AND product_id=?'); $check->execute([(int)$user['id'], $product]);
if ($check->fetchColumn()) { $pdo->prepare('DELETE FROM user_favorites WHERE user_id=? AND product_id=?')->execute([(int)$user['id'], $product]); $saved=false; }
else { $pdo->prepare('INSERT IGNORE INTO user_favorites (user_id, product_id) VALUES (?,?)')->execute([(int)$user['id'], $product]); $saved=true; }
echo json_encode(['ok'=>true,'saved'=>$saved], JSON_UNESCAPED_UNICODE);
