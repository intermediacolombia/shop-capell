<?php

require_once __DIR__ . '/../inc/whatsapp_api.php';

function retryPendingWhatsApp(PDO $pdo, int $id, bool $automatic = false): array
{
    $pdo->beginTransaction();
    try {
        $due = $automatic ? ' AND (last_attempt_at IS NULL OR last_attempt_at <= NOW() - INTERVAL 15 MINUTE)' : '';
        $stmt = $pdo->prepare('SELECT phonenumber, text, url FROM ws_outbox WHERE id = ?' . $due . ' FOR UPDATE SKIP LOCKED');
        $stmt->execute([$id]);
        $message = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$message) {
            $pdo->commit();
            return ['status' => 'skipped'];
        }

        if ($automatic) {
            $stmt = $pdo->prepare('UPDATE ws_outbox SET last_attempt_at = NOW() WHERE id = ?');
            $stmt->execute([$id]);
        }

        [$success, $httpCode, $response, $error] = sendWhatsAppMessage($message['phonenumber'], $message['text'], $message['url']);
        if ($success) {
            $stmt = $pdo->prepare('DELETE FROM ws_outbox WHERE id = ?');
            $stmt->execute([$id]);
        }
        $pdo->commit();

        return ['status' => $success ? 'sent' : 'fail', 'httpCode' => $httpCode, 'response' => $response, 'error' => $error];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
