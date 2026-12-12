<?php

ob_start();
require __DIR__ . '/cart_widget.php';
$dropdownHtml = ob_get_clean();

ob_start();
require __DIR__ . '/../template/widgets/cart_widget_floating.php';
$floatingHtml = ob_get_clean();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['dropdown' => $dropdownHtml, 'floating' => $floatingHtml], JSON_INVALID_UTF8_SUBSTITUTE);
