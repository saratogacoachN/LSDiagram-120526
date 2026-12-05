<?php
// ============================================================
// SEND-EMAIL — Standalone email sender (called internally if needed)
// Not used directly by the browser; capture.php handles email inline.
// Kept as a utility for admin re-sends.
// ============================================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/purchase-email.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$serial = isset($input['serial']) ? trim($input['serial']) : '';
$email  = isset($input['email'])  ? trim($input['email'])  : '';

if (empty($serial) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Missing serial or email']);
    exit;
}

$purchase = [
    'id' => isset($input['purchaseId']) ? trim((string) $input['purchaseId']) : '',
    'paypal_order_id' => isset($input['orderID']) ? trim((string) $input['orderID']) : '',
    'serial_number' => $serial,
    'buyer_email' => $email,
    'paypal_payer_email' => $email,
];

$emailResults = sendPurchaseSerialEmails($purchase);
$buyerSent = !empty($emailResults['buyer']['sent']);

$message = $buyerSent ? 'Email sent.' : 'Failed to send email.';
if (!$buyerSent && !empty($emailResults['buyer']['details'])) {
    $message .= ' ' . $emailResults['buyer']['details'];
}

echo json_encode([
    'success' => $buyerSent,
    'message' => $message,
    'emailSent' => $buyerSent,
    'backupEmailSent' => !empty($emailResults['admin']['sent']),
]);
