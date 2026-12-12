<?php
require_once __DIR__ . '/../../inc/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cart = $_SESSION['cart'] ?? [];
$cartCount = 0;
$cartTotal = 0;

foreach ($cart as $item) {
    $quantity = (int)($item['qty'] ?? 0);
    $cartCount += $quantity;
    $cartTotal += $quantity * (float)($item['price'] ?? 0);
}

if ($cartCount === 0) {
    return;
}
?>
<div class="cb5-cart-fab">
  <button class="cb5-cart-btn btn btn-primary" type="button" id="cb5CartToggle" aria-label="Tu carrito (<?= $cartCount ?>)" aria-expanded="false" aria-controls="cb5CartPanel">
    <i class="fa fa-shopping-cart" aria-hidden="true"></i>
    <span class="cb5-cart-label">Tu carrito</span>
    <span class="cb5-cart-badge"><?= $cartCount ?></span>
  </button>

  <section class="cb5-cart-panel" id="cb5CartPanel" aria-labelledby="cb5CartTitle" hidden>
    <div class="cb5-cart-header">
      <strong id="cb5CartTitle">Tu carrito (<?= $cartCount ?>)</strong>
      <button type="button" class="btn btn-default btn-sm" id="cb5CartClose" aria-label="Cerrar carrito">
        <i class="fa fa-times" aria-hidden="true"></i>
      </button>
    </div>

    <div class="cb5-cart-body">
      <?php foreach ($cart as $key => $item):
          $id = (int)($item['id'] ?? $key);
          $quantity = (int)($item['qty'] ?? 0);
          $price = (float)($item['price'] ?? 0);
          $name = htmlspecialchars($item['name'] ?? 'Producto', ENT_QUOTES, 'UTF-8');
          $slug = rawurlencode((string)($item['slug'] ?? ''));
          $image = htmlspecialchars(rtrim(URLBASE, '/') . '/' . ltrim((string)(($item['image'] ?? '') ?: '/template/assets/images/blank.gif'), '/'), ENT_QUOTES, 'UTF-8');
      ?>
        <div class="cb5-cart-item">
          <img src="<?= $image ?>" alt="" class="cb5-cart-thumb">
          <div class="cb5-cart-item-details">
            <a href="<?= URLBASE ?>/product/<?= $slug ?>"><?= $name ?></a>
            <div class="text-muted small"><?= $quantity ?> &times; $<?= number_format($price, 0) ?></div>
          </div>
          <button type="button" class="btn btn-default btn-sm cb5-remove" data-id="<?= $id ?>" aria-label="Quitar <?= $name ?>">
            <i class="fa fa-trash" aria-hidden="true"></i>
          </button>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="cb5-cart-footer">
      <div class="cb5-cart-total">
        <span>Subtotal</span>
        <strong>$<?= number_format($cartTotal, 0) ?></strong>
      </div>
      <div class="cb5-cart-links">
        <a href="<?= URLBASE ?>/shopping-cart" class="btn btn-default btn-sm">Ver carrito</a>
        <a href="<?= URLBASE ?>/checkout" class="btn btn-primary btn-sm">Finalizar compra</a>
      </div>
    </div>
  </section>
</div>
