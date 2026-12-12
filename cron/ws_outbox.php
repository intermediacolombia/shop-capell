<?php

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../ws_api/retry_outbox.php';

header('Content-Type: application/json; charset=utf-8');

$outboxReport = ['success' => true, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'failures' => []];

try {
    $outboxIds = $pdo->query('SELECT id FROM ws_outbox
        WHERE (last_attempt_at IS NULL OR last_attempt_at <= NOW() - INTERVAL 15 MINUTE)
          AND (created_at IS NULL OR created_at <= NOW() - INTERVAL 15 MINUTE)
        ORDER BY last_attempt_at, id LIMIT 5')->fetchAll(PDO::FETCH_COLUMN);

    foreach ($outboxIds as $outboxId) {
        $outboxResult = retryPendingWhatsApp($pdo, (int)$outboxId, true);
        if ($outboxResult['status'] === 'fail') {
            $outboxReport['failed']++;
            $outboxReport['failures'][] = ['id' => (int)$outboxId, 'http_code' => $outboxResult['httpCode']];
        } else {
            $outboxReport[$outboxResult['status']]++;
        }
    }
} catch (Throwable $e) {
    error_log('Error en el cron de WhatsApp pendientes: ' . $e->getMessage());
    $outboxReport['success'] = false;
    $outboxReport['error'] = 'No se pudo procesar la cola de WhatsApp. Revisa el registro PHP.';
}

echo json_encode($outboxReport, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
