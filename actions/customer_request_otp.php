<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_auth.php';
header('Content-Type: application/json; charset=utf-8');
try {
    $phone = trim((string)($_POST['phone'] ?? ''));
    $dialCode = trim((string)($_POST['dial_code'] ?? ''));
    if ($phone === '') { echo json_encode(['ok' => false, 'msg' => 'Escribe tu número de WhatsApp.']); exit; }
    echo json_encode(customerRequestOtp($pdo, $phone, $dialCode), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo solicitar el código.']);
}
