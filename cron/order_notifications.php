<?php

if (!isset($scheduledOrderStatus)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/order_notifications.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $countOrders = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE status = ?');
    $countOrders->execute([$scheduledOrderStatus]);
    $report = ['success' => true, 'matched_orders' => (int)$countOrders->fetchColumn(), 'orders' => []];
    $templates = loadOrderMessageTemplates($pdo, $scheduledOrderStatus, true);
    if ($templates) {
        $placeholders = implode(', ', array_fill(0, count($templates), '?'));
        $pendingOrders = $pdo->prepare("SELECT id FROM orders o WHERE o.status = ?
            AND (SELECT COUNT(*) FROM sent_messages s WHERE s.order_id = o.id
                AND s.status_sent = o.status AND s.channel IN ($placeholders)) < ?
            ORDER BY o.created_at DESC");
        $pendingOrders->execute([$scheduledOrderStatus, ...array_keys($templates), count($templates)]);
        foreach ($pendingOrders->fetchAll(PDO::FETCH_COLUMN) as $orderId) {
            foreach (sendAutomaticOrderNotifications($pdo, (int)$orderId, $scheduledOrderStatus, $templates) as $delivery) {
                $report['orders'][] = $delivery;
            }
        }
    }
} catch (Throwable $e) {
    error_log('Error en el cron de pedidos ' . $scheduledOrderStatus . ': ' . $e->getMessage());
    $report = ['success' => false, 'error' => 'No se pudieron procesar los avisos del estado. Revisa el registro PHP.'];
}

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
