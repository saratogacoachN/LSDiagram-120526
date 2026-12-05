<?php
// SANDBOX TEST CONFIGURATION — centralized one-price prepared copy.
// Price is currently $49.99. Do not commit real credentials to GitHub.
defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_NAME') || define('DB_NAME', 'pwa_simple');
defined('DB_USER') || define('DB_USER', 'pwa_user');
defined('DB_PASS') || define('DB_PASS', 'fOq?es3ZKSav0AJa');
defined('PAYPAL_MODE') || define('PAYPAL_MODE', 'sandbox');
defined('PAYPAL_SANDBOX_CLIENT_ID') || define('PAYPAL_SANDBOX_CLIENT_ID', 'BAAL1d_Udt0uzdknLfQh6UH6q340EKZR37QH9_vOJAdrHKbU5jKLADna6GbBB9K6WkjlqKLsKc7lZkP51E');
defined('PAYPAL_SANDBOX_SECRET') || define('PAYPAL_SANDBOX_SECRET', 'EMMkSf1_UIYoRINn9dlSYQmWD2kREaJXToY-nFUks5LPMLFt0FXADUpFDMUjdCsAxbem4U8V0dvRugIq');
defined('PAYPAL_LIVE_CLIENT_ID') || define('PAYPAL_LIVE_CLIENT_ID', 'NOT_CONFIGURED');
defined('PAYPAL_LIVE_SECRET') || define('PAYPAL_LIVE_SECRET', 'NOT_CONFIGURED');
if (PAYPAL_MODE !== 'sandbox') { http_response_code(503); exit('This test folder is restricted to PayPal Sandbox.'); }
if (DB_USER === 'CHANGE_ME_DB_USER' || DB_PASS === 'CHANGE_ME_DB_PASSWORD' || PAYPAL_SANDBOX_CLIENT_ID === 'CHANGE_ME_SANDBOX_CLIENT_ID' || PAYPAL_SANDBOX_SECRET === 'CHANGE_ME_SANDBOX_SECRET') { http_response_code(503); exit('Test configuration is incomplete. Edit api/config.php on the server.'); }
defined('PAYPAL_CLIENT_ID') || define('PAYPAL_CLIENT_ID', PAYPAL_SANDBOX_CLIENT_ID);
defined('PAYPAL_SECRET') || define('PAYPAL_SECRET', PAYPAL_SANDBOX_SECRET);
defined('PAYPAL_API_BASE') || define('PAYPAL_API_BASE', 'https://api-m.sandbox.paypal.com');
defined('ADMIN_EMAIL') || define('ADMIN_EMAIL', 'admin@selfhelpprojects.com');
defined('APP_NAME') || define('APP_NAME', 'Our Stories Across Generations');
defined('APP_SLUG') || define('APP_SLUG', 'diagrams');
defined('SITE_NAME') || define('SITE_NAME', 'Self Help Projects');
// Central price: checkout UI, PayPal order, and server verification read this.
defined('PRODUCT_PRICE') || define('PRODUCT_PRICE', '49.99');
defined('PRODUCT_CURRENCY') || define('PRODUCT_CURRENCY', 'USD');
defined('APP_INSTALL_URL') || define('APP_INSTALL_URL', 'https://selfhelpprojects.com/offlinePWA-final-test/working-ecoMap-2.html');
defined('WP_EMAIL_BRIDGE') || define('WP_EMAIL_BRIDGE', 'https://selfhelpprojects.com/offlinePWA-final-test/api/send-via-wp.php');
defined('ADMIN_SECRET') || define('ADMIN_SECRET', hash_hmac('sha256', APP_SLUG . '|wp-mailer', PAYPAL_SECRET));
