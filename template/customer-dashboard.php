<?php
require_once __DIR__ . '/../inc/customer_auth.php';
customerStartSession();
$customer = customerUser($pdo);
if (!$customer) {
    header('Location: ' . URLBASE . '/customer-login');
    exit;
}

$userId = (int)$customer['id'];
$orderStmt = $pdo->prepare("SELECT id, total, status, created_at, tracking_number, shipping_label FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orderStmt->execute([$userId]);
$orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC);

$addressStmt = $pdo->prepare('SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
$addressStmt->execute([$userId]);
$addresses = $addressStmt->fetchAll(PDO::FETCH_ASSOC);

$favoriteStmt = $pdo->prepare("SELECT p.id, p.name, p.slug, p.price, p.discount_price, (SELECT path FROM product_images WHERE product_id=p.id ORDER BY is_primary DESC, position ASC LIMIT 1) AS image FROM user_favorites f JOIN products p ON p.id=f.product_id WHERE f.user_id=? AND p.deleted=0 AND p.status='active' ORDER BY f.created_at DESC");
$favoriteStmt->execute([$userId]);
$favorites = $favoriteStmt->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = [
    'pending' => 'Pendiente', 'paid' => 'Pagado', 'processing' => 'En proceso',
    'shipped' => 'Enviado', 'delivered' => 'Entregado', 'cancelled' => 'Cancelado',
];
?>
<div class="customer-dashboard-page">
    <div class="customer-dashboard-wrap">
        <header class="customer-dashboard-hero">
            <div><span>Mi cuenta</span><h1>Hola, <?= htmlspecialchars($customer['first_name'], ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">👋</span></h1><p>Consulta tus pedidos, favoritos y direcciones en un solo lugar.</p></div>
            <a class="customer-logout" href="<?= URLBASE ?>/actions/customer_logout.php">Cerrar sesión</a>
        </header>

        <nav class="customer-dashboard-nav" aria-label="Secciones de mi cuenta"><a class="active" href="#orders">Pedidos</a><a href="#favorites">Favoritos</a><a href="#addresses">Direcciones</a></nav>

        <section id="orders" class="customer-dashboard-section">
            <div class="customer-section-title"><div><span>Historial</span><h2>Mis pedidos</h2></div><a href="<?= URLBASE ?>/track-orders">Seguir un pedido</a></div>
            <?php if (!$orders): ?><div class="customer-empty">Aún no tienes pedidos registrados.</div><?php else: ?><div class="customer-order-grid">
                <?php foreach ($orders as $order): $status = $statusLabels[$order['status']] ?? $order['status']; ?>
                    <article class="customer-order-card"><div><strong>Pedido #<?= (int)$order['id'] ?></strong><span><?= date('d/m/Y', strtotime($order['created_at'])) ?></span></div><b class="customer-status customer-status--<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></b><p>Total <strong>$<?= number_format((float)$order['total'], 0, ',', '.') ?></strong></p><?php if (!empty($order['tracking_number'])): ?><small>Guía: <?= htmlspecialchars($order['tracking_number'], ENT_QUOTES, 'UTF-8') ?></small><?php elseif (!empty($order['shipping_label'])): ?><small><?= htmlspecialchars($order['shipping_label'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></article>
                <?php endforeach; ?>
            </div><?php endif; ?>
        </section>

        <section id="favorites" class="customer-dashboard-section">
            <div class="customer-section-title"><div><span>Tu selección</span><h2>Favoritos</h2></div><a href="<?= URLBASE ?>/shop">Explorar productos</a></div>
            <?php if (!$favorites): ?><div class="customer-empty">Aún no has guardado productos favoritos.</div><?php else: ?><div class="customer-favorites-grid">
                <?php foreach ($favorites as $favorite): $favoritePrice = $favorite['discount_price'] ?: $favorite['price']; ?><a class="customer-favorite-card" href="<?= URLBASE ?>/product/<?= rawurlencode($favorite['slug']) ?>"><?php if (!empty($favorite['image'])): ?><img src="<?= URLBASE . '/' . ltrim($favorite['image'], '/') ?>" alt="<?= htmlspecialchars($favorite['name'], ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?><strong><?= htmlspecialchars($favorite['name'], ENT_QUOTES, 'UTF-8') ?></strong><span>$<?= number_format((float)$favoritePrice, 0, ',', '.') ?></span></a><?php endforeach; ?>
            </div><?php endif; ?>
        </section>

        <section id="addresses" class="customer-dashboard-section">
            <div class="customer-section-title"><div><span>Entrega</span><h2>Mis direcciones</h2></div><a href="#new-address" onclick="document.getElementById('new-address').hidden=false;return false">+ Agregar dirección</a></div>
            <?php if (!$addresses): ?><div class="customer-empty">Aún no tienes direcciones guardadas.</div><?php else: ?><div class="customer-address-grid">
                <?php foreach ($addresses as $address): ?><article class="customer-address-card"><b><?= $address['is_default'] ? 'Principal' : 'Dirección guardada' ?></b><p><?= htmlspecialchars($address['address_line'], ENT_QUOTES, 'UTF-8') ?><br><?= htmlspecialchars($address['city'], ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($address['department'], ENT_QUOTES, 'UTF-8') ?><br><?= htmlspecialchars($address['postal_code'], ENT_QUOTES, 'UTF-8') ?></p><div class="customer-address-actions"><a href="<?= URLBASE ?>/customer-address-edit?id=<?= (int)$address['id'] ?>">Editar</a><?php if (!$address['is_default']): ?><form method="post" action="<?= URLBASE ?>/actions/customer_address_default.php"><input type="hidden" name="id" value="<?= (int)$address['id'] ?>"><button type="submit">Hacer principal</button></form><?php endif; ?><form method="post" action="<?= URLBASE ?>/actions/customer_address_delete.php" onsubmit="return confirm('¿Eliminar esta dirección?')"><input type="hidden" name="id" value="<?= (int)$address['id'] ?>"><button type="submit">Eliminar</button></form></div></article><?php endforeach; ?>
            </div><?php endif; ?>
            <form id="new-address" class="customer-address-form" hidden method="post" action="<?= URLBASE ?>/actions/customer_address_save.php"><h3>Agregar dirección</h3><input name="department" placeholder="Departamento" required><input name="city" placeholder="Ciudad" required><input name="address_line" placeholder="Dirección" required><input name="postal_code" placeholder="Código postal"><textarea name="directions" placeholder="Indicaciones"></textarea><label><input type="checkbox" name="is_default" value="1"> Definir como principal</label><button class="btn btn-customer-auth">Guardar dirección</button></form>
        </section>
    </div>
</div>
<style>
.customer-dashboard-page{background:#f6f7f4;padding:45px 15px;min-height:65vh}.customer-dashboard-wrap{width:min(1120px,100%);margin:auto}.customer-dashboard-hero{display:flex;justify-content:space-between;gap:20px;align-items:center;padding:32px;border-radius:24px;background:linear-gradient(125deg,#25352c,#4a6554);color:#fff;box-shadow:0 18px 40px rgba(37,53,44,.16)}.customer-dashboard-hero>div>span,.customer-section-title span{font-size:.68rem;text-transform:uppercase;letter-spacing:.13em;font-weight:800;color:#ddc686}.customer-dashboard-hero h1{margin:9px 0 5px;color:#fff;font-size:2.25rem;font-weight:800;letter-spacing:-.05em}.customer-dashboard-hero p{margin:0;color:#d7e1d8}.customer-logout,.customer-section-title>a{color:#fff;border:1px solid rgba(255,255,255,.3);padding:10px 14px;border-radius:10px;text-decoration:none;font-weight:700;white-space:nowrap}.customer-dashboard-nav{display:flex;gap:7px;margin:20px 0}.customer-dashboard-nav a{padding:10px 14px;border-radius:10px;color:#718079;text-decoration:none;font-weight:700}.customer-dashboard-nav a.active,.customer-dashboard-nav a:hover{background:#f7efd7;color:#735e2e}.customer-dashboard-section{background:#fff;border:1px solid #e8ebe5;border-radius:20px;padding:25px;margin-bottom:20px;box-shadow:0 10px 28px rgba(30,40,33,.04)}.customer-section-title{display:flex;justify-content:space-between;align-items:end;gap:15px;margin-bottom:18px}.customer-section-title h2{margin:6px 0 0;color:#26332b;font-size:1.4rem;font-weight:800;letter-spacing:-.04em}.customer-section-title>a{color:#735e2e;border-color:#eadfbf;background:#fffaf0;font-size:.75rem}.customer-order-grid,.customer-favorites-grid,.customer-address-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.customer-order-card,.customer-favorite-card,.customer-address-card{padding:16px;border:1px solid #edf0eb;border-radius:14px}.customer-order-card>div{display:flex;justify-content:space-between;gap:8px}.customer-order-card>div span,.customer-order-card p,.customer-order-card small{color:#8b958d;font-size:.76rem}.customer-order-card p{margin:18px 0 5px}.customer-status{display:inline-block;margin-top:12px;padding:5px 9px;border-radius:99px;background:#e5f0e6;color:#527c5b;font-size:.7rem}.customer-status--pending{background:#fff2cf;color:#917029}.customer-status--cancelled{background:#fae5e7;color:#9b555c}.customer-favorite-card{display:flex;flex-direction:column;gap:9px;color:#27332c;text-decoration:none}.customer-favorite-card img{width:100%;height:130px;object-fit:cover;border-radius:10px;background:#f5f6f3}.customer-favorite-card span{color:#9b7a32;font-weight:800}.customer-address-card b{color:#9b7a32;font-size:.75rem}.customer-address-card p{line-height:1.6;color:#6f7971}.customer-address-actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}.customer-address-actions a,.customer-address-actions button{border:0;border-radius:8px;padding:7px 9px;background:#f7efd7;color:#735e2e;font-size:.7rem;font-weight:700;text-decoration:none}.customer-address-actions form:last-child button{background:#fae7e8;color:#9b555c}.customer-address-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:16px;padding:18px;background:#fafbf9;border-radius:14px}.customer-address-form h3,.customer-address-form textarea,.customer-address-form label,.customer-address-form button{grid-column:1/-1}.customer-address-form h3{margin:0;color:#26332b;font-size:1.05rem}.customer-address-form input,.customer-address-form textarea{padding:11px;border:1px solid #e4e9e3;border-radius:9px}.customer-address-form label{color:#67736a;font-size:.8rem}.customer-empty{padding:25px;color:#8d968e;text-align:center}@media(max-width:700px){.customer-dashboard-page{padding:25px 12px}.customer-dashboard-hero{align-items:flex-start;flex-direction:column;padding:24px}.customer-dashboard-hero h1{font-size:1.8rem}.customer-dashboard-nav{overflow:auto}.customer-order-grid,.customer-favorites-grid,.customer-address-grid{grid-template-columns:1fr}.customer-address-form{grid-template-columns:1fr}.customer-address-form h3,.customer-address-form textarea,.customer-address-form label,.customer-address-form button{grid-column:auto}.customer-section-title{align-items:flex-start;flex-direction:column}}
</style>
