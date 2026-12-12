INSERT IGNORE INTO system_settings (setting_name, value, enabled) VALUES
    ('mail_new_order_subject', 'Confirmación del pedido #{pedido_id}', 1),
    ('mail_shipped_subject', 'Pedido #{pedido_id} enviado', 1),
    ('mail_delivered_subject', 'Hemos entregado tu pedido #{pedido_id}', 1);
