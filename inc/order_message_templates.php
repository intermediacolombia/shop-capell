<?php

const ORDER_MESSAGE_STATES = [
    'pending' => ['pending_message', 'Pendiente'],
    'processing' => ['processing_message', 'En proceso'],
    'paid' => ['new_order_message', 'Pagado'],
    'shipped' => ['shipped_message', 'Enviado'],
    'delivered' => ['delivered_message', 'Entregado'],
    'cancelled' => ['cancelled_message', 'Cancelado'],
];

function orderMessageKeys(string $status): array
{
    $suffix = ORDER_MESSAGE_STATES[$status][0] ?? null;
    if ($suffix === null) {
        return [];
    }

    return [
        'email' => ['body' => 'mail_' . $suffix, 'subject' => 'mail_' . str_replace('_message', '_subject', $suffix)],
        'whatsapp' => ['body' => 'ws_' . $suffix],
    ];
}

function loadOrderMessageTemplates(PDO $pdo, string $status, bool $automatic): array
{
    $keys = orderMessageKeys($status);
    if (!$keys) {
        return [];
    }

    $stmt = $pdo->prepare('SELECT setting_name, value, enabled FROM system_settings WHERE setting_name IN (?, ?, ?)');
    $stmt->execute([$keys['email']['body'], $keys['email']['subject'], $keys['whatsapp']['body']]);
    $settings = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    $templates = [];
    foreach ($keys as $channel => $key) {
        $body = trim((string)($settings[$key['body']]['value'] ?? ''));
        $subject = trim((string)($settings[$key['subject'] ?? '']['value'] ?? ''));
        if ($channel === 'email' && trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \n\r\t\xC2\xA0") === ''
            && !preg_match('/<img\b/i', $body)) {
            $body = '';
        }
        if ($body !== '' && ($channel !== 'email' || $subject !== '')
            && (!$automatic || (int)($settings[$key['body']]['enabled'] ?? 0) === 1)) {
            $templates[$channel] = ['body' => $body, 'subject' => $subject];
        }
    }

    // Los pedidos contra entrega nacen en estado pending. En instalaciones
    // antiguas puede no existir todavía la plantilla pending; reutilizamos la
    // plantilla de nuevo pedido por canal para no dejar el pedido sin aviso.
    if ($status === 'pending') {
        $fallback = loadOrderMessageTemplates($pdo, 'paid', $automatic);
        foreach ($fallback as $channel => $template) {
            if (!isset($templates[$channel])) {
                $templates[$channel] = $template;
            }
        }
    }

    return $templates;
}
