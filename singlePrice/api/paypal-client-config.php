<?php
// Public endpoint returns checkout-required configuration only; no secrets.
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
echo json_encode([
    'clientId' => PAYPAL_CLIENT_ID,
    'currency' => PRODUCT_CURRENCY,
    'price' => PRODUCT_PRICE
]);
