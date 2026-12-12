START TRANSACTION;

INSERT INTO permissions (name, category)
VALUES ('Configurar Sistema', 'Sistema')
ON DUPLICATE KEY UPDATE name = 'Configurar Sistema';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles AS r
CROSS JOIN permissions AS p
WHERE r.name = 'Administrador'
  AND r.borrado = 0
  AND p.name = 'Configurar Sistema'
ON DUPLICATE KEY UPDATE permission_id = p.id;

COMMIT;
