<?php

require_once __DIR__ . '/whatsapp_api.php';
require_once __DIR__ . '/customer_cart.php';

const CUSTOMER_OTP_TTL = 600;
const CUSTOMER_OTP_MAX_ATTEMPTS = 5;
const CUSTOMER_REMEMBER_TTL = 2592000;

function customerStartSession(): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function customerDigits(string $value): string
{
    return preg_replace('/\D+/', '', $value) ?: '';
}

function customerPhoneParts(string $phone, string $dialCode = ''): array
{
    $phone = customerDigits($phone);
    $dialCode = customerDigits($dialCode);
    if ($dialCode === '' && strlen($phone) >= 12 && str_starts_with($phone, '57')) {
        $dialCode = '57';
        $phone = substr($phone, 2);
    }
    return [$dialCode, ltrim($phone, '0')];
}

function customerPhoneKey(string $phone, string $dialCode = ''): string
{
    [$dialCode, $phone] = customerPhoneParts($phone, $dialCode);
    return $dialCode . $phone;
}

function customerMaskPhone(string $phone, string $dialCode = ''): string
{
    $digits = customerDigits($phone);
    $country = customerDigits($dialCode);
    if ($country !== '' && str_starts_with($digits, $country)) $digits = substr($digits, strlen($country));
    if ($country === '') {
        $country = strlen($digits) > 10 ? substr($digits, 0, strlen($digits) - 10) : '';
        if ($country !== '') $digits = substr($digits, strlen($country));
    }
    $masked = strlen($digits) <= 4 ? $digits : substr($digits, 0, 2) . str_repeat('*', max(3, strlen($digits) - 4)) . substr($digits, -2);
    return '+' . $country . ($country !== '' ? ' ' : '') . $masked;
}

function customerFindByPhone(PDO $pdo, string $phone, string $dialCode = ''): ?array
{
    $key = customerPhoneKey($phone, $dialCode);
    if ($key === '') return null;
    $stmt = $pdo->query("SELECT * FROM users WHERE status = 'active'");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $user) {
        if (customerPhoneKey((string)$user['phone'], (string)($user['dial_code'] ?? '')) === $key) return $user;
    }
    return null;
}

function customerFindByEmail(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1");
    $stmt->execute([trim($email)]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function customerRemember(PDO $pdo, int $userId): void
{
    customerStartSession();
    $raw = bin2hex(random_bytes(32));
    $hash = hash('sha256', $raw);
    $expires = time() + CUSTOMER_REMEMBER_TTL;
    $stmt = $pdo->prepare('INSERT INTO customer_remember_tokens (user_id, token_hash, expires_at) VALUES (?, ?, FROM_UNIXTIME(?))');
    $stmt->execute([$userId, $hash, $expires]);
    setcookie('capell_customer', $raw, [
        'expires' => $expires, 'path' => '/', 'secure' => true,
        'httponly' => true, 'samesite' => 'Lax'
    ]);
    $_SESSION['customer_user_id'] = $userId;
}

function customerUser(PDO $pdo): ?array
{
    customerStartSession();
    $id = (int)($_SESSION['customer_user_id'] ?? 0);
    if (!$id && !empty($_COOKIE['capell_customer'])) {
        $hash = hash('sha256', (string)$_COOKIE['capell_customer']);
        $stmt = $pdo->prepare('SELECT user_id FROM customer_remember_tokens WHERE token_hash = ? AND expires_at > NOW() LIMIT 1');
        $stmt->execute([$hash]);
        $id = (int)($stmt->fetchColumn() ?: 0);
        if ($id) $_SESSION['customer_user_id'] = $id;
    }
    if (!$id) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($user) customerCartLoad($pdo, $id);
    return $user;
}

function customerRequestOtp(PDO $pdo, string $phone = '', string $dialCode = '', string $email = ''): array
{
    customerStartSession();
    [$dialCode, $phone] = customerPhoneParts($phone, $dialCode);
    $user = $email !== '' ? customerFindByEmail($pdo, $email) : customerFindByPhone($pdo, $phone, $dialCode);
    if ($user && $email !== '') {
        [$dialCode, $phone] = customerPhoneParts((string)$user['phone'], (string)($user['dial_code'] ?? ''));
    }
    if (!$user) return ['ok' => false, 'msg' => 'No encontramos una cuenta con ese correo. Verifica los datos o regístrate primero.'];

    // El límite de 3 minutos aplica únicamente al último código aún pendiente.
    // Después de verificarlo y cerrar sesión, el cliente puede volver a solicitar acceso.
    // Se calcula dentro de MySQL para evitar desfases entre la zona horaria de PHP y la de la BD.
    $last = $pdo->prepare('SELECT GREATEST(0, 180 - TIMESTAMPDIFF(SECOND, created_at, NOW())) AS remaining FROM customer_otp_codes WHERE phone = ? AND consumed_at IS NULL ORDER BY id DESC LIMIT 1');
    $last->execute([$dialCode . $phone]);
    $remaining = (int)($last->fetchColumn() ?: 0);
    if ($remaining > 0) {
        $_SESSION['customer_otp_phone'] = $dialCode . $phone;
        return ['ok' => true, 'existing' => true, 'msg' => 'Te enviamos un código de 6 dígitos por WhatsApp al número ' . customerMaskPhone($phone, $dialCode) . '.', 'masked_phone' => customerMaskPhone($phone, $dialCode), 'phone_key' => $dialCode . $phone, 'retry_after' => $remaining];
    }

    $code = (string)random_int(100000, 999999);
    $pdo->prepare('UPDATE customer_otp_codes SET consumed_at = NOW() WHERE phone = ? AND consumed_at IS NULL')->execute([$dialCode . $phone]);
    $stmt = $pdo->prepare('INSERT INTO customer_otp_codes (phone, code_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))');
    $stmt->execute([$dialCode . $phone, hash('sha256', $code)]);
    $message = "Hola {$user['first_name']} 👋\n\nTu código de acceso a Capell B5 es: *{$code}*\n\nEste código vence en 10 minutos. Si no lo solicitaste, ignora este mensaje.";
    [$ok, $httpCode, , $error] = sendWhatsAppMessage('+' . $dialCode . $phone, $message);
    if (!$ok) {
        $pdo->prepare('UPDATE customer_otp_codes SET consumed_at = NOW() WHERE phone = ? AND consumed_at IS NULL')->execute([$dialCode . $phone]);
        return ['ok' => false, 'msg' => $httpCode ? "No se pudo enviar el código (HTTP {$httpCode})." : 'No se pudo conectar con WhatsApp.', 'error' => $error];
    }
    $_SESSION['customer_otp_phone'] = $dialCode . $phone;
    return ['ok' => true, 'msg' => 'Te enviamos un código de 6 dígitos por WhatsApp al número ' . customerMaskPhone($phone, $dialCode) . '.', 'masked_phone' => customerMaskPhone($phone, $dialCode), 'phone_key' => $dialCode . $phone, 'retry_after' => 180];
}

function customerVerifyOtp(PDO $pdo, string $phone, string $code): array
{
    customerStartSession();
    $key = customerPhoneKey($phone);
    $stmt = $pdo->prepare('SELECT * FROM customer_otp_codes WHERE phone = ? AND consumed_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
    $stmt->execute([$key]);
    $otp = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$otp || (int)$otp['attempts'] >= CUSTOMER_OTP_MAX_ATTEMPTS) return ['ok' => false, 'msg' => 'El código es inválido o ya venció.'];
    if (!hash_equals($otp['code_hash'], hash('sha256', trim($code)))) {
        $pdo->prepare('UPDATE customer_otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$otp['id']]);
        return ['ok' => false, 'msg' => 'El código no es correcto.'];
    }
    $user = customerFindByPhone($pdo, $key);
    if (!$user) return ['ok' => false, 'msg' => 'No encontramos la cuenta asociada.'];
    $pdo->prepare('UPDATE customer_otp_codes SET consumed_at = NOW() WHERE id = ?')->execute([(int)$otp['id']]);
    customerRemember($pdo, (int)$user['id']);
    customerCartMergeAndLoad($pdo, (int)$user['id']);
    return ['ok' => true, 'user' => $user];
}

function customerLogout(PDO $pdo): void
{
    customerStartSession();
    if (!empty($_COOKIE['capell_customer'])) {
        $hash = hash('sha256', (string)$_COOKIE['capell_customer']);
        $pdo->prepare('DELETE FROM customer_remember_tokens WHERE token_hash = ?')->execute([$hash]);
    }
    unset($_SESSION['customer_user_id'], $_SESSION['customer_otp_phone'], $_SESSION['cart']);
    setcookie('capell_customer', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}
