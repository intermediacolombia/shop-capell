<?php

function whatsappApiEndpoint(string $url): ?string
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    $parts = parse_url($url);
    if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true)
        || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))) {
        return null;
    }

    $url = rtrim($url, '/');

    if (str_ends_with(rtrim($parts['path'] ?? '', '/'), '/api')) {
        return $url . '/send';
    }

    return str_ends_with($url, '/api/send') ? $url : $url . '/api/send';
}

function sendWhatsAppMessage(string $phone, string $text, ?string $attachment = null): array
{
    $endpoint = whatsappApiEndpoint(WS_API_URL);
    $apiKey = WS_API;
    $httpCode = 0;
    $response = false;

    if ($endpoint === null || $apiKey === '' || preg_match('/\s/', $apiKey)) {
        return [false, $httpCode, $response, 'Configura la URL y la clave de la API de WhatsApp.'];
    }
    if (!function_exists('curl_init')) {
        return [false, $httpCode, $response, 'La extensión cURL de PHP no está disponible.'];
    }

    $payload = ['phonenumber' => $phone, 'text' => $text];
    if ($attachment !== null && $attachment !== '') {
        $payload['url'] = $attachment;
    }
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch) ?: null;
    curl_close($ch);

    $decoded = is_string($response) ? json_decode($response, true) : null;
    $success = $error === null && $httpCode >= 200 && $httpCode < 300
        && ($decoded['success'] ?? false) === true;

    return [$success, $httpCode, $response, $error];
}
