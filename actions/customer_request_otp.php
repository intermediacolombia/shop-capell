<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/customer_auth.php';
header('Content-Type: application/json; charset=utf-8');
try {
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $dialCode = trim((string)($_POST['dial_code'] ?? ''));
    if ($phone === '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['ok' => false, 'msg' => 'Escribe un correo válido.']); exit; }
    echo json_encode(customerRequestOtp($pdo, $phone, $dialCode, $email), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo solicitar el código.']);
}
