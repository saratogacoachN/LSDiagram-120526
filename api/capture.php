<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/purchase-email.php';
require_once __DIR__ . '/purchase-db.php';

header('Content-Type: application/json; charset=utf-8');

function singlePriceToMinorUnits($value) {
    $value = trim((string) $value);
    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) return null;
    $parts = explode('.', $value, 2);
    $whole = (int) $parts[0];
    $fraction = isset($parts[1]) ? str_pad($parts[1], 2, '0') : '00';
    return ($whole * 100) + (int) $fraction;
}
function singlePriceVerifyAmountAndCurrency(array $unit, $expectedPrice, $expectedCurrency, $stage) {
    $amountData = $unit['amount'] ?? [];
    $actualCents = singlePriceToMinorUnits($amountData['value'] ?? '');
    $expectedCents = singlePriceToMinorUnits($expectedPrice);
    $actualCurrency = strtoupper(trim((string) ($amountData['currency_code'] ?? '')));
    $expectedCurrency = strtoupper(trim((string) $expectedCurrency));
    if ($actualCents === null || $expectedCents === null || $actualCents !== $expectedCents || $actualCurrency !== $expectedCurrency) {
        throw new Exception('Payment amount or currency did not match configured price (' . $expectedPrice . ' ' . $expectedCurrency . '). ' . $stage . ' verification failed.');
    }
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}
$input = json_decode(file_get_contents('php://input'), true);
$orderId = isset($input['orderID']) ? trim($input['orderID']) : '';
if ($orderId === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing orderID']);
    exit;
}
try {
    // Check database readiness BEFORE any PayPal capture, so schema/connection errors
    // cannot occur after money is captured.
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    ensurePurchasesSchema($pdo);

    // Authenticate with PayPal.
    $ch = curl_init(PAYPAL_API_BASE . '/v1/oauth2/token');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_USERPWD => PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Accept-Language: en_US'],
        CURLOPT_TIMEOUT => 30,
    ]);
    $tokenResp = curl_exec($ch);
    $tokenHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($tokenHttp !== 200) throw new Exception('PayPal authentication failed (HTTP ' . $tokenHttp . ').');
    $tokenData = json_decode($tokenResp, true);
    $accessToken = $tokenData['access_token'] ?? '';
    if ($accessToken === '') throw new Exception('PayPal authentication returned no access token.');

    // Fetch order details and verify amount/currency + app metadata BEFORE capture.
    $chOrder = curl_init(PAYPAL_API_BASE . '/v2/checkout/orders/' . rawurlencode($orderId));
    curl_setopt_array($chOrder, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $accessToken],
        CURLOPT_TIMEOUT => 30,
    ]);
    $orderResp = curl_exec($chOrder);
    $orderHttp = curl_getinfo($chOrder, CURLINFO_HTTP_CODE);
    curl_close($chOrder);
    if ($orderHttp < 200 || $orderHttp >= 300) throw new Exception('Could not verify order before capture (HTTP ' . $orderHttp . ').');
    $orderData = json_decode($orderResp, true);
    $orderUnit = $orderData['purchase_units'][0] ?? [];
    singlePriceVerifyAmountAndCurrency($orderUnit, PRODUCT_PRICE, PRODUCT_CURRENCY, 'Pre-capture');
    if (!purchaseEmailOrderMatchesExpectedApp($orderUnit)) throw new Exception('PayPal order app metadata mismatch.');

    // Capture only after checks pass.
    $chCapture = curl_init(PAYPAL_API_BASE . '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture');
    curl_setopt_array($chCapture, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => '{}',
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $accessToken],
        CURLOPT_TIMEOUT => 30,
    ]);
    $captureResp = curl_exec($chCapture);
    $captureHttp = curl_getinfo($chCapture, CURLINFO_HTTP_CODE);
    curl_close($chCapture);
    if ($captureHttp < 200 || $captureHttp >= 300) throw new Exception('PayPal capture failed (HTTP ' . $captureHttp . ').');
    $captureData = json_decode($captureResp, true);
    if (($captureData['status'] ?? '') !== 'COMPLETED') throw new Exception('Payment not completed. Status: ' . ($captureData['status'] ?? 'unknown'));

    $payerEmail = trim((string) ($captureData['payer']['email_address'] ?? ''));
    $purchaseUnit = $captureData['purchase_units'][0] ?? [];
    if (!purchaseEmailOrderMatchesExpectedApp($purchaseUnit)) throw new Exception('Captured order app metadata mismatch.');
    $captures = $purchaseUnit['payments']['captures'] ?? [];
    $captureAmount = !empty($captures) ? ($captures[0]['amount'] ?? []) : [];
    singlePriceVerifyAmountAndCurrency(['amount' => $captureAmount], PRODUCT_PRICE, PRODUCT_CURRENCY, 'Post-capture');
    $amount = (string) ($captureAmount['value'] ?? '0');
    $currency = (string) ($captureAmount['currency_code'] ?? PRODUCT_CURRENCY);
    $purchaseDescription = trim((string) ($purchaseUnit['description'] ?? ''));
    $purchaseCustomId = trim((string) ($purchaseUnit['custom_id'] ?? ''));
    $purchaseReferenceId = trim((string) ($purchaseUnit['reference_id'] ?? ''));
    $appSlug = purchaseEmailAppSlug();

    // Persist only the verified purchase; PDO and schema were checked before capture.
    if (orderExistsForAnotherApp($pdo, $orderId, $appSlug)) throw new Exception('PayPal order is linked to a different app scope.');
    $existingPurchase = loadPurchaseByOrderAndApp($pdo, $orderId, $appSlug);
    if ($existingPurchase) {
        $serial = (string) ($existingPurchase['serial_number'] ?? '');
        $purchaseId = (int) ($existingPurchase['id'] ?? 0);
        $purchase = $existingPurchase;
    } else {
        $serial = generateSerial($pdo);
        $stmt = $pdo->prepare("INSERT INTO purchases (app_slug, serial_number, paypal_order_id, paypal_payer_email, buyer_email, amount, currency, status, purchase_unit_custom_id, purchase_unit_reference_id, purchase_unit_description) VALUES (:app_slug, :serial, :orderid, :paypal_email, :buyer_email, :amount, :currency, 'paid', :custom_id, :reference_id, :description)");
        $stmt->execute([
            ':app_slug' => $appSlug, ':serial' => $serial, ':orderid' => $orderId,
            ':paypal_email' => $payerEmail, ':buyer_email' => $payerEmail,
            ':amount' => $amount, ':currency' => $currency, ':custom_id' => $purchaseCustomId,
            ':reference_id' => $purchaseReferenceId, ':description' => $purchaseDescription,
        ]);
        $purchaseId = (int) $pdo->lastInsertId();
        $purchase = loadPurchaseForEmail($pdo, $purchaseId);
    }
    if ($purchase) {
        $purchase['product_name'] = purchaseEmailProductName();
        $purchase['purchase_unit_description'] = trim((string) ($purchase['purchase_unit_description'] ?? $purchaseDescription));
        $purchase['purchase_unit_custom_id'] = trim((string) ($purchase['purchase_unit_custom_id'] ?? $purchaseCustomId));
        $purchase['purchase_unit_reference_id'] = trim((string) ($purchase['purchase_unit_reference_id'] ?? $purchaseReferenceId));
    }
    $buyerEmailSent = false;
    $adminEmailSent = false;
    $message = 'Payment captured. Your serial number has been emailed to you.';
    if (!$purchase || ($purchase['serial_number'] ?? '') !== $serial || ($purchase['paypal_order_id'] ?? '') !== $orderId) {
        purchaseEmailLog('purchase_email_verification_failed', [
            'transport' => 'verification', 'recipient_type' => 'buyer', 'to' => $payerEmail,
            'buyer_email' => $payerEmail, 'serial_number' => $serial, 'paypal_order_id' => $orderId,
            'purchase_id' => $purchaseId, 'app_slug' => purchaseEmailAppSlug(),
            'details' => 'Stored purchase did not match generated serial/order; email skipped',
        ]);
        $message = 'Payment captured. Save this serial number now. Automatic email delivery was paused because the purchase record could not be verified.';
    } else {
        $emailResults = sendPurchaseSerialEmails($purchase);
        $buyerEmailSent = !empty($emailResults['buyer']['sent']);
        $adminEmailSent = !empty($emailResults['admin']['sent']);
        if (!$buyerEmailSent) $message = 'Payment captured. Save this serial number now. Email delivery needs manual follow-up.';
    }
    echo json_encode(['success' => true, 'serial' => $serial, 'message' => $message, 'emailSent' => $buyerEmailSent, 'backupEmailSent' => $adminEmailSent, 'purchaseReference' => $purchaseId]);
} catch (Throwable $e) {
    purchaseEmailLog('capture_error', [
        'transport' => 'system', 'recipient_type' => 'buyer',
        'serial_number' => isset($serial) ? $serial : '', 'paypal_order_id' => $orderId,
        'app_slug' => purchaseEmailAppSlug(), 'details' => $e->getMessage(),
    ]);
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payment verification failed: ' . $e->getMessage()]);
}
