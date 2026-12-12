<?php

function customerCartMergeAndLoad(PDO $pdo, int $userId): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $sessionCart = $_SESSION['cart'] ?? [];
    $pdo->beginTransaction();
    try {
        $merge = $pdo->prepare('INSERT INTO user_cart_items (user_id, product_id, qty) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)');
        foreach ($sessionCart as $item) {
            $id = (int)($item['id'] ?? 0); $qty = max(1, (int)($item['qty'] ?? 1));
            if ($id > 0) $merge->execute([$userId, $id, $qty]);
        }
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    customerCartLoad($pdo, $userId);
}

function customerCartLoad(PDO $pdo, int $userId): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $stmt = $pdo->prepare('SELECT c.product_id, c.qty, p.name, p.slug, p.price, p.discount_price, (SELECT path FROM product_images WHERE product_id=p.id ORDER BY is_primary DESC, position ASC LIMIT 1) AS image FROM user_cart_items c JOIN products p ON p.id=c.product_id WHERE c.user_id=? AND p.deleted=0 AND p.status=\'active\'');
    $stmt->execute([$userId]); $cart = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) { $price = $row['discount_price'] ?: $row['price']; $cart[(int)$row['product_id']] = ['id'=>(int)$row['product_id'],'slug'=>$row['slug'],'name'=>$row['name'],'price'=>(float)$price,'qty'=>(int)$row['qty'],'image'=>$row['image'] ?: '/template/assets/images/blank.gif']; }
    $_SESSION['cart'] = $cart;
}

function customerCartPersist(PDO $pdo, int $userId): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $pdo->prepare('DELETE FROM user_cart_items WHERE user_id=?')->execute([$userId]);
    $stmt = $pdo->prepare('INSERT INTO user_cart_items (user_id, product_id, qty) VALUES (?, ?, ?)');
    foreach (($_SESSION['cart'] ?? []) as $item) { $id=(int)($item['id'] ?? 0); $qty=max(1,(int)($item['qty'] ?? 1)); if($id>0)$stmt->execute([$userId,$id,$qty]); }
}
