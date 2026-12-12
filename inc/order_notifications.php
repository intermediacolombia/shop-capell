<?php

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/order_message_templates.php';
require_once __DIR__ . '/whatsapp_api.php';
require_once __DIR__ . '/../ws_api/save_failed_ws.php';

function loadOrderNotificationData(PDO $pdo, int $id, string $status): ?array
{
    $stmt = $pdo->prepare("SELECT o.*, CONCAT(u.first_name, ' ', u.last_name) AS customer_name,
            u.first_name, u.last_name, u.email, u.dial_code, u.phone, u.cc_number,
            a.city, a.department, a.address_line, a.postal_code,
            t.name AS transporter_name, t.tracking_url
        FROM orders o
        JOIN users u ON u.id = o.user_id
        LEFT JOIN user_addresses a ON a.id = o.address_id
        LEFT JOIN transporters t ON t.id = o.transporter_id
        WHERE o.id = ? AND o.status = ?");
    $stmt->execute([$id, $status]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT i.qty, i.subtotal, p.name FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ?');
    $stmt->execute([$id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT * FROM order_payments WHERE order_id = ? ORDER BY created_at DESC, id DESC LIMIT 1');
    $stmt->execute([$id]);

    return [$order, $items, $stmt->fetch(PDO::FETCH_ASSOC) ?: []];
}

function orderNotificationFields(array $order, array $items, array $payment): array
{
    $productLines = [];
    $paymentMethod = trim((string)($payment['method'] ?? ''));
    if ($paymentMethod === '') {
        $paymentMethod = (($payment['provider'] ?? '') === 'cash_on_delivery')
            ? 'Contra entrega'
            : ((($payment['provider'] ?? '') === 'mercadopago') ? 'Mercado Pago (pendiente)' : 'Pendiente de confirmar');
    }
    foreach ($items as $item) {
        $productLines[] = $item['qty'] . 'x ' . $item['name'] . ' - $' . number_format((float)$item['subtotal'], 0, ',', '.');
    }

    $fields = [
        '{nombre}' => $order['first_name'],
        '{apellidos}' => $order['last_name'],
        '{nombre_completo}' => $order['customer_name'],
        '{email}' => $order['email'],
        '{telefono}' => $order['phone'],
        '{cc_number}' => $order['cc_number'],
        '{pedido_id}' => $order['id'],
        '{subtotal}' => $order['subtotal'],
        '{descuento}' => $order['discount'],
        '{envio}' => $order['shipping_cost'],
        '{envio_label}' => $order['shipping_label'],
        '{total}' => $order['total'],
        '{estado}' => ORDER_MESSAGE_STATES[$order['status']][1] ?? $order['status'],
        '{fecha}' => $order['created_at'],
        '{departamento}' => $order['department'],
        '{ciudad}' => $order['city'],
        '{direccion}' => $order['address_line'],
        '{codigo_postal}' => $order['postal_code'],
        '{pago_provider}' => $payment['provider'] ?? '',
        '{pago_metodo}' => $paymentMethod,
        '{pago_email}' => $payment['payer_email'] ?? '',
        '{pago_cuotas}' => $payment['installments'] ?? '',
        '{pago_monto}' => $payment['amount'] ?? '',
        '{tracking}' => $order['tracking_number'],
        '{transporter}' => $order['transporter_name'],
        '{tracking_url}' => $order['tracking_url'],
        '{productos_lista}' => implode("\n", $productLines),
    ];

    return array_map(static fn ($value): string => (string)$value, $fields);
}

function sendOrderNotification(string $channel, array $template, array $order, array $fields): array
{
    try {
        if ($channel === 'email') {
            $email = trim((string)$order['email']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'text' => 'Correo: el pedido no tiene una dirección válida.'];
            }

            $htmlFields = array_map(static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'), $fields);
            $body = strtr($template['body'], $htmlFields);
            $mail = new PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;
            $mail->Timeout = 15;
            $mail->setFrom(MAIL_SENDER, NOMBRE_TIENDA);
            $mail->addAddress($email, (string)$order['customer_name']);
            $mail->isHTML(true);
            $mail->Subject = strtr($template['subject'], $fields);
            ob_start();
            try {
                require __DIR__ . '/../mailer/header_mail.php';
                echo $body;
                require __DIR__ . '/../mailer/footer_mail.php';
                $mail->Body = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            $mail->AltBody = trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?\s*>/i', "\n", $body)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $mail->send();
            return ['success' => true, 'text' => 'Correo: aceptado por el servidor de correo.'];
        }

        $phone = trim((string)$order['phone']);
        if ($phone === '') {
            return ['success' => false, 'text' => 'WhatsApp: el pedido no tiene teléfono.'];
        }

        $phone = $order['dial_code'] . $phone;
        $message = strtr($template['body'], $fields);
        [$success, $httpCode, , $error] = sendWhatsAppMessage($phone, $message);
        if ($success) {
            return ['success' => true, 'text' => 'WhatsApp: aceptado por la API.'];
        }

        $detail = $httpCode ? 'HTTP ' . $httpCode . '.' : 'No se pudo conectar a la API.';
        if ($httpCode === 404) {
            $detail .= ' Revisa que la URL configurada corresponda a la ruta /api/send del proveedor.';
        }
        $queued = saveFailedWSMessage($phone, $message);
        $detail .= $queued ? ' Mensaje guardado en la cola de pendientes.' : ' No se pudo guardar en la cola.';
        if ($error !== null) {
            error_log('Error al enviar WhatsApp del pedido #' . $order['id'] . ': ' . $error);
        }
        return ['success' => false, 'queued' => $queued, 'text' => 'WhatsApp: ' . $detail];
    } catch (Throwable $e) {
        error_log('Error al notificar por ' . $channel . ' el pedido #' . $order['id'] . ': ' . $e->getMessage());
        return ['success' => false, 'text' => ($channel === 'email' ? 'Correo' : 'WhatsApp') . ': no se pudo procesar el envío. Revisa el registro PHP.'];
    }
}

function sendAutomaticOrderNotifications(PDO $pdo, int $id, string $status, ?array $templates = null): array
{
    $templates ??= loadOrderMessageTemplates($pdo, $status, true);
    if (!$templates) {
        return [];
    }

    $data = loadOrderNotificationData($pdo, $id, $status);
    if ($data === null) {
        return [];
    }
    [$order, $items, $payment] = $data;
    $fields = orderNotificationFields($order, $items, $payment);
    $results = [];
    $claim = $pdo->prepare('INSERT INTO sent_messages (order_id, status_sent, channel) VALUES (?, ?, ?)');
    foreach ($templates as $channel => $template) {
        try {
            $claim->execute([$id, $status, $channel]);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                continue;
            }
            throw $e;
        }
        $delivery = sendOrderNotification($channel, $template, $order, $fields);
        $results[] = [
            'order_id' => $id,
            'status' => $status,
            'channel' => $channel,
            'sent' => $delivery['success'],
            'queued' => $delivery['queued'] ?? false,
            'transporter' => $order['transporter_name'],
            'tracking' => $order['tracking_number'],
        ];
    }
    return $results;
}

function notifyOrderStatusChange(PDO $pdo, int $id, string $status): void
{
    try {
        sendAutomaticOrderNotifications($pdo, $id, $status);
    } catch (Throwable $e) {
        error_log('Error al preparar los avisos del pedido #' . $id . ': ' . $e->getMessage());
    }
}
