<?php
// actions/clear_cart.php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_cart.php';

// Solo limpiar carrito y cupón, nada más
unset($_SESSION['cart'], $_SESSION['applied_coupon']);
if (!empty($_SESSION['customer_user_id'])) {
    customerCartPersist($pdo, (int)$_SESSION['customer_user_id']);
}

header('Content-Type: application/json');
echo json_encode(['ok' => true]);
