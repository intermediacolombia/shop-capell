<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_auth.php';
header('Content-Type: application/json; charset=utf-8');
try {
    $phone = trim((string)($_POST['phone'] ?? ''));
    $code = trim((string)($_POST['code'] ?? ''));
    if (!preg_match('/^\d{6}$/', $code)) { echo json_encode(['ok' => false, 'msg' => 'Escribe el código de 6 dígitos.']); exit; }
    echo json_encode(customerVerifyOtp($pdo, $phone, $code), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo verificar el código.']);
}
