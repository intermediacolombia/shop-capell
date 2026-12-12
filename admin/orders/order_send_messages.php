<?php

use PHPMailer\PHPMailer\PHPMailer;

if (!isset($messageTokenKey, $order, $items, $payments)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../inc/whatsapp_api.php';
require_once __DIR__ . '/../../ws_api/save_failed_ws.php';

$status = $order['status'];
$statusLabels = [
    'pending' => 'Pendiente',
    'paid' => 'Pagado',
    'processing' => 'En proceso',
    'shipped' => 'Enviado',
    'delivered' => 'Entregado',
    'cancelled' => 'Cancelado',
];
$templateSuffix = [
    'paid' => 'new_order_message',
    'shipped' => 'shipped_message',
    'delivered' => 'delivered_message',
][$status] ?? '';
$payment = $payments[0] ?? [];
$productLines = [];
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
    '{pedido_id}' => $id,
    '{subtotal}' => $order['subtotal'],
    '{descuento}' => $order['discount'],
    '{envio}' => $order['shipping_cost'],
    '{envio_label}' => $order['shipping_label'],
    '{total}' => $order['total'],
    '{estado}' => $statusLabels[$status] ?? $status,
    '{fecha}' => $order['created_at'],
    '{departamento}' => $order['department'],
    '{ciudad}' => $order['city'],
    '{direccion}' => $order['address_line'],
    '{codigo_postal}' => $order['postal_code'],
    '{pago_provider}' => $payment['provider'] ?? '',
    '{pago_metodo}' => $payment['method'] ?? '',
    '{pago_email}' => $payment['payer_email'] ?? '',
    '{pago_cuotas}' => $payment['installments'] ?? '',
    '{pago_monto}' => $payment['amount'] ?? '',
    '{tracking}' => $order['tracking_number'],
    '{transporter}' => $order['transporter_name'],
    '{tracking_url}' => $order['tracking_url'],
    '{productos_lista}' => implode("\n", $productLines),
];
$fields = array_map(static fn ($value): string => (string)$value, $fields);
$summary = 'Hola {nombre}, el estado de tu pedido #{pedido_id} en ' . NOMBRE_TIENDA . ' es {estado}.';
$subject = 'Actualización del pedido #' . $id;
$messageResults = [];

$email = trim((string)$order['email']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $messageResults[] = ['success' => false, 'text' => 'Correo: el pedido no tiene una dirección válida.'];
} else {
    try {
        $mailTemplate = trim($sys['mail_' . $templateSuffix] ?? '');
        $escapedFields = array_map(static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'), $fields);
        $body = $mailTemplate !== ''
            ? strtr($mailTemplate, $escapedFields)
            : strtr(htmlspecialchars($summary, ENT_QUOTES, 'UTF-8'), $escapedFields);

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
        $mail->Subject = $subject;
        ob_start();
        try {
            require __DIR__ . '/../../mailer/header_mail.php';
            echo $body;
            require __DIR__ . '/../../mailer/footer_mail.php';
            $mail->Body = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $mail->AltBody = strtr($summary, $fields);
        $mail->send();
        $messageResults[] = ['success' => true, 'text' => 'Correo: aceptado por el servidor de correo.'];
    } catch (Throwable $e) {
        error_log('Error al enviar correo manual del pedido #' . $id . ': ' . $e->getMessage());
        $messageResults[] = ['success' => false, 'text' => 'Correo: no se pudo enviar. Revisa la configuración SMTP y el registro PHP.'];
    }
}

$phone = trim((string)$order['phone']);
if ($phone === '') {
    $messageResults[] = ['success' => false, 'text' => 'WhatsApp: el pedido no tiene teléfono.'];
} else {
    try {
        $phone = $order['dial_code'] . $phone;
        $wsTemplate = trim($sys['ws_' . $templateSuffix] ?? '');
        $message = strtr($wsTemplate !== '' ? $wsTemplate : $summary, $fields);
        [$success, $httpCode, , $error] = sendWhatsAppMessage($phone, $message);
        if ($success) {
            $messageResults[] = ['success' => true, 'text' => 'WhatsApp: aceptado por la API.'];
        } else {
            $detail = $httpCode ? 'HTTP ' . $httpCode . '.' : 'No se pudo conectar a la API.';
            if ($httpCode === 404) {
                $detail .= ' Revisa que la URL configurada corresponda a la ruta /api/send del proveedor.';
            }
            $queued = saveFailedWSMessage($phone, $message);
            $detail .= $queued ? ' Mensaje guardado en la cola de pendientes.' : ' No se pudo guardar en la cola.';
            $messageResults[] = ['success' => false, 'text' => 'WhatsApp: ' . $detail];
            if ($error !== null) {
                error_log('Error al enviar WhatsApp manual del pedido #' . $id . ': ' . $error);
            }
        }
    } catch (Throwable $e) {
        error_log('Error al procesar WhatsApp manual del pedido #' . $id . ': ' . $e->getMessage());
        $messageResults[] = ['success' => false, 'text' => 'WhatsApp: no se pudo procesar el envío. Revisa el registro PHP.'];
    }
}
