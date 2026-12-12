ALTER TABLE ws_outbox
    ADD COLUMN last_attempt_at TIMESTAMP NULL DEFAULT NULL,
    ADD INDEX idx_ws_outbox_last_attempt (last_attempt_at, id);
