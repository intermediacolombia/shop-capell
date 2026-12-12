<?php

header('Content-Type: application/json; charset=utf-8');

$notificationJobs = [
    'paid' => 'order_pay.php',
    'shipped' => 'order_shipped.php',
    'delivered' => 'order_delivered.php',
    'whatsapp_outbox' => 'ws_outbox.php',
];
$notificationReport = ['success' => true, 'jobs' => []];

foreach ($notificationJobs as $notificationStatus => $notificationFile) {
    ob_start();
    try {
        require __DIR__ . '/' . $notificationFile;
        $notificationJob = json_decode(ob_get_contents(), true, 512, JSON_THROW_ON_ERROR);
    } catch (Throwable $e) {
        error_log('Error en el cron de pedidos ' . $notificationStatus . ': ' . $e->getMessage());
        $notificationJob = ['success' => false, 'error' => 'No se pudo obtener el resultado de la tarea.'];
    } finally {
        ob_end_clean();
    }

    $notificationReport['jobs'][$notificationStatus] = $notificationJob;
    $notificationReport['success'] = $notificationReport['success'] && ($notificationJob['success'] ?? false);
}

echo json_encode($notificationReport, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
