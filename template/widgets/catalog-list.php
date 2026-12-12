<div class="tab-pane" id="list-container">
  <div class="shop-list">
    <?php foreach ($products as $product): ?>
      <?php
        $slug = rawurlencode($product['slug']);
        $productUrl = URLBASE . '/product/' . $slug;
        $imagePath = ltrim((string)($product['main_image'] ?? ''), '/');
        $imageUrl = URLBASE . '/' . ($imagePath ?: 'template/assets/images/blank.gif');
        $name = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
        $description = trim((string)($product['short_desc'] ?? ''));
        $price = (float)$product['price'];
        $salePrice = (float)$product['discount_price'];
        $hasDiscount = $salePrice > 0 && $salePrice < $price;
        $outOfStock = (int)$product['stock'] <= 0;
        $requiresDetails = $outOfStock || (int)$product['view_before_cart'] === 1;
      ?>
      <article class="shop-list-item">
        <a class="shop-list-image" href="<?= htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') ?>">
          <img src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>" loading="lazy" width="200" height="200">
          <?php if ($hasDiscount): ?>
            <span class="shop-list-discount">-<?= round(100 * ($price - $salePrice) / $price) ?>%</span>
          <?php endif; ?>
        </a>
        <div class="shop-list-details">
          <h3 class="shop-list-name">
            <a href="<?= htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $name ?></a>
          </h3>
          <?php if ($description !== ''): ?>
            <p class="shop-list-description"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
          <?php endif; ?>
          <div class="shop-list-prices">
            <strong>$<?= number_format($hasDiscount ? $salePrice : $price, 0) ?></strong>
            <?php if ($hasDiscount): ?>
              <del>$<?= number_format($price, 0) ?></del>
            <?php endif; ?>
            <?php if ($outOfStock): ?>
              <span class="shop-list-stock">Agotado</span>
            <?php endif; ?>
          </div>
          <?php if ($requiresDetails): ?>
            <a href="<?= htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary shop-list-action">
              <i class="fa-solid fa-eye" aria-hidden="true"></i> Ver producto
            </a>
          <?php else: ?>
            <button type="button" class="btn btn-primary shop-list-action add-to-cart-btn-single"
                    data-slug="<?= $slug ?>" data-qty="1">
              <i class="fas fa-shopping-cart" aria-hidden="true"></i> Agregar al carrito
            </button>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>
