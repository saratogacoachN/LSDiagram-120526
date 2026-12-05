<?php
require_once __DIR__ . '/api/config.php';
$displayPrice = htmlspecialchars(number_format((float) PRODUCT_PRICE, 2, '.', ''), ENT_QUOTES, 'UTF-8');
$displayCurrency = htmlspecialchars(PRODUCT_CURRENCY, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Our Stories Across Generations — Sandbox Purchase Test</title>
<style>body{font-family:Arial,sans-serif;max-width:680px;margin:40px auto;padding:0 20px;line-height:1.5;color:#222}.panel{border:1px solid #ccc;border-radius:10px;padding:24px}.notice{background:#fff7df;border:1px solid #e5c76b;padding:12px;border-radius:6px}#paypal-button-container{max-width:360px;margin:24px auto}#serial-display{display:none;margin-top:20px;padding:16px;background:#eef8ee;border-radius:8px;overflow-wrap:anywhere}#payment-result{text-align:center;font-weight:bold}.install-button{display:inline-block;margin-top:10px;padding:12px 18px;background:#1769aa;color:#fff!important;text-decoration:none!important;border-radius:7px;font-weight:bold;cursor:pointer}.install-button:hover,.install-button:focus{background:#12558a;text-decoration:none!important;outline:2px solid #8ab7df;outline-offset:2px}</style>
<script src="./buy.js" defer></script></head>
<body><div class="panel"><h1>Our Stories Across Generations</h1><h2>Sandbox purchase test — $<?php echo $displayPrice; ?> <?php echo $displayCurrency; ?></h2>
<p class="notice"><strong>TEST ONLY:</strong> This page uses PayPal Sandbox. It is not the public purchase page and must not be used for real payments.</p>
<p>Use a PayPal Sandbox buyer account to complete a test purchase. The resulting serial will be recorded in the existing test database.</p>
<div id="paypal-button-container"></div><div id="payment-result" role="status" aria-live="polite"></div>
<div id="serial-display"><strong>Your test serial number:</strong><p id="serial-number"></p><p>Copy and save this serial for the activation test.</p><div id="install-link" style="display:none;margin-top:12px"><strong>Next step:</strong><p>Click the button below to open the app and install/activate your license.</p><a class="install-button" href="https://selfhelpprojects.com/offlinePWA-final-test/working-ecoMap-2.html" target="_self">Open Our Stories Across Generations</a></div></div></div></body></html>
