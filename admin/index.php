<?php
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/login/session.php';

$dashboard = ['orders' => 0, 'sales' => 0, 'products' => 0, 'clients' => 0, 'pending' => 0, 'low_stock' => [], 'recent_orders' => []];
try {
    $dashboard['orders'] = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
    $dashboard['sales'] = (float) ($pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status IN ('paid','processing','shipped','delivered')")->fetchColumn() ?: 0);
    $dashboard['products'] = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE deleted = 0 AND status = 'active'")->fetchColumn();
    $dashboard['clients'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
    $dashboard['pending'] = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $dashboard['low_stock'] = $pdo->query("SELECT id, name, stock FROM products WHERE deleted = 0 AND status = 'active' AND stock <= 5 ORDER BY stock ASC, name ASC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    $dashboard['recent_orders'] = $pdo->query("SELECT o.id, o.total, o.status, o.created_at, u.first_name, u.last_name FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Los indicadores quedan en cero si el esquema está temporalmente en mantenimiento.
}
$statusLabels = ['pending' => ['Pendiente', 'warning'], 'paid' => ['Pagado', 'info'], 'processing' => ['Preparando', 'primary'], 'shipped' => ['Enviado', 'secondary'], 'delivered' => ['Entregado', 'success'], 'cancelled' => ['Cancelado', 'danger']];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Panel de control | Capell B5</title>
    <?php require_once __DIR__ . '/inc/header.php'; ?>
</head>
<body class="admin-dashboard">
    <?php require_once __DIR__ . '/inc/menu.php'; ?>
    <main class="dashboard-shell">
        <?php if (isset($_SESSION['error'])): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><?= htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div><?php endif; ?>
        <section class="dashboard-hero"><div><span class="dashboard-eyebrow"><i class="fa-solid fa-sparkles"></i> Panel de control</span><h1>Hola, <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?> <span>✨</span></h1><p>Todo lo importante de tu tienda, en una sola vista.</p></div><a class="dashboard-store-link" href="<?= URLBASE; ?>" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Ver tienda</a></section>
        <section class="dashboard-metrics" aria-label="Indicadores de la tienda">
            <a class="metric-card metric-card--gold" href="<?= URLBASE; ?>/admin/orders/"><span class="metric-icon"><i class="fa-solid fa-bag-shopping"></i></span><span class="metric-copy"><small>Pedidos activos</small><strong><?= number_format($dashboard['orders'], 0, ',', '.'); ?></strong><em>Ver pedidos <i class="fa-solid fa-arrow-right"></i></em></span></a>
            <div class="metric-card metric-card--rose"><span class="metric-icon"><i class="fa-solid fa-chart-line"></i></span><span class="metric-copy"><small>Ventas confirmadas</small><strong><?= '$ ' . number_format($dashboard['sales'], 0, ',', '.'); ?></strong><em>Acumulado histórico</em></span></div>
            <a class="metric-card metric-card--sage" href="<?= URLBASE; ?>/admin/products/"><span class="metric-icon"><i class="fa-solid fa-box-open"></i></span><span class="metric-copy"><small>Productos activos</small><strong><?= number_format($dashboard['products'], 0, ',', '.'); ?></strong><em>Gestionar catálogo <i class="fa-solid fa-arrow-right"></i></em></span></a>
            <a class="metric-card metric-card--ink" href="<?= URLBASE; ?>/admin/clients/"><span class="metric-icon"><i class="fa-solid fa-user-group"></i></span><span class="metric-copy"><small>Clientes registrados</small><strong><?= number_format($dashboard['clients'], 0, ',', '.'); ?></strong><em>Ver clientes <i class="fa-solid fa-arrow-right"></i></em></span></a>
        </section>
        <section class="dashboard-quick-actions" aria-label="Acciones rápidas"><div><span class="dashboard-section-kicker">Accesos rápidos</span><h2>¿Qué quieres hacer?</h2></div><div class="quick-action-grid"><a href="<?= URLBASE; ?>/admin/orders/order_new.php"><i class="fa-solid fa-plus"></i><span>Nuevo pedido</span><small>Crear manualmente</small></a><a href="<?= URLBASE; ?>/admin/products/product_create.php"><i class="fa-solid fa-cube"></i><span>Agregar producto</span><small>Actualizar catálogo</small></a><a href="<?= URLBASE; ?>/admin/ws_outbox/"><i class="fa-brands fa-whatsapp"></i><span>Mensajes pendientes</span><small><?= $dashboard['pending']; ?> pedidos por revisar</small></a><a href="<?= URLBASE; ?>/admin/config/"><i class="fa-solid fa-sliders"></i><span>Configuración</span><small>Ajustar la tienda</small></a></div></section>
        <section class="dashboard-columns">
            <div class="dashboard-panel"><div class="panel-heading"><div><span class="dashboard-section-kicker">Actividad reciente</span><h2>Últimos pedidos</h2></div><a href="<?= URLBASE; ?>/admin/orders/">Ver todos <i class="fa-solid fa-arrow-right"></i></a></div>
                <?php if (!$dashboard['recent_orders']): ?><div class="dashboard-empty"><i class="fa-regular fa-folder-open"></i><p>Aún no hay pedidos para mostrar.</p></div><?php else: ?><div class="order-list"><?php foreach ($dashboard['recent_orders'] as $order): $status = $statusLabels[$order['status']] ?? ['Sin estado', 'secondary']; $customer = trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')) ?: 'Cliente web'; ?><a class="order-row" href="<?= URLBASE; ?>/admin/orders/order_detail.php?id=<?= (int) $order['id']; ?>"><span class="order-avatar"><i class="fa-solid fa-receipt"></i></span><span class="order-main"><strong>Pedido #<?= (int) $order['id']; ?></strong><small><?= htmlspecialchars($customer, ENT_QUOTES, 'UTF-8'); ?> · <?= date('d/m/Y H:i', strtotime($order['created_at'])); ?></small></span><span class="order-total"><?= '$ ' . number_format((float) $order['total'], 0, ',', '.'); ?></span><span class="status-pill status-pill--<?= $status[1]; ?>"><?= $status[0]; ?></span><i class="fa-solid fa-chevron-right order-chevron"></i></a><?php endforeach; ?></div><?php endif; ?>
            </div>
            <div class="dashboard-panel stock-panel"><div class="panel-heading"><div><span class="dashboard-section-kicker">Inventario</span><h2>Stock por revisar</h2></div><a href="<?= URLBASE; ?>/admin/products/">Catálogo <i class="fa-solid fa-arrow-right"></i></a></div>
                <?php if (!$dashboard['low_stock']): ?><div class="dashboard-empty dashboard-empty--compact"><i class="fa-solid fa-circle-check"></i><p>Todo el inventario está en buen nivel.</p></div><?php else: ?><div class="stock-list"><?php foreach ($dashboard['low_stock'] as $product): ?><a class="stock-row" href="<?= URLBASE; ?>/admin/products/product_edit.php?id=<?= (int) $product['id']; ?>"><span class="stock-product"><i class="fa-solid fa-box"></i><strong><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></strong></span><span class="stock-number <?= (int) $product['stock'] === 0 ? 'is-empty' : ''; ?>"><?= (int) $product['stock']; ?> <small>unid.</small></span></a><?php endforeach; ?></div><?php endif; ?>
            </div>
        </section>
    </main>
    <?php require_once __DIR__ . '/inc/menu-footer.php'; ?>
</body>
</html>
