<?php

/**
 * Devuelve los productos del carrito a los que realmente puede aplicar un cupón.
 * Las restricciones de producto y categoría se combinan de forma acumulativa.
 */
function couponEligibleItems(PDO $pdo, array $coupon, array $cart): array
{
    if (!$cart) return ['ids' => [], 'subtotal' => 0.0];

    $ids = array_values(array_unique(array_map('intval', array_keys($cart))));
    if (!$ids) return ['ids' => [], 'subtotal' => 0.0];

    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, price, discount_price FROM products WHERE id IN ($in) AND (deleted = 0 OR deleted IS NULL) AND status = 'active'");
    $stmt->execute($ids);
    $products = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $products[(int)$row['id']] = $row;

    $stmt = $pdo->prepare("SELECT product_id FROM coupon_products WHERE coupon_id = ?");
    $stmt->execute([(int)$coupon['id']]);
    $restrictedProducts = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $stmt = $pdo->prepare("SELECT category_id FROM coupon_categories WHERE coupon_id = ?");
    $stmt->execute([(int)$coupon['id']]);
    $restrictedCategories = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $categoryMap = [];
    if ($restrictedCategories) {
        $stmt = $pdo->prepare("SELECT product_id, category_id FROM product_category WHERE product_id IN ($in)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $categoryMap[(int)$row['product_id']][] = (int)$row['category_id'];
    }

    $eligible = [];
    $subtotal = 0.0;
    foreach ($cart as $key => $item) {
        $id = (int)$key;
        if (!isset($products[$id])) continue;
        if ($restrictedProducts && !in_array($id, $restrictedProducts, true)) continue;
        if ($restrictedCategories && !array_intersect($restrictedCategories, $categoryMap[$id] ?? [])) continue;

        $regular = (float)$products[$id]['price'];
        $sale = $products[$id]['discount_price'];
        $isDiscounted = $sale !== null && (float)$sale > 0 && (float)$sale < $regular;
        if (!$coupon['include_discounted'] && $isDiscounted) continue;

        $qty = max(1, (int)($item['displayQty'] ?? $item['qty'] ?? 1));
        $eligible[] = $id;
        $subtotal += (float)($item['price'] ?? $regular) * $qty;
    }

    return ['ids' => $eligible, 'subtotal' => $subtotal];
}
