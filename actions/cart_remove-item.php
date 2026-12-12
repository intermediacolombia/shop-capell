<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_cart.php';

$id = (int)($_GET['id'] ?? 0);

if ($id && isset($_SESSION['cart'][$id])) {
    unset($_SESSION['cart'][$id]);
    setFlash('success', 'Producto eliminado del carrito');
} else {
    setFlash('danger', 'No se encontró el producto en el carrito');
}
if (!empty($_SESSION['customer_user_id'])) customerCartPersist($pdo, (int)$_SESSION['customer_user_id']);

// Volver a la página anterior
echo "<script>history.back();</script>";
exit;







