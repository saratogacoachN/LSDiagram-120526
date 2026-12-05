<?php

function diagramsWpLoadCandidates() {
    $candidates = [];

    $explicitPath = getenv('DIAGRAMS_WP_LOAD_PATH');
    if ($explicitPath !== false && trim($explicitPath) !== '') {
        $candidates[] = trim($explicitPath);
    }

    $documentRoot = trim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($documentRoot !== '') {
        $candidates[] = rtrim($documentRoot, DIRECTORY_SEPARATOR) . '/blog/wp-load.php';
    }

    $candidates[] = dirname(dirname(__DIR__)) . '/blog/wp-load.php';
    $candidates[] = dirname(__DIR__) . '/blog/wp-load.php';

    return array_values(array_unique($candidates));
}

function diagramsResolveWpLoadPath() {
    foreach (diagramsWpLoadCandidates() as $candidate) {
        if (file_exists($candidate)) {
            return $candidate;
        }
    }

    return '';
}

$wpLoadPath = diagramsResolveWpLoadPath();
if ($wpLoadPath === '') {
    $checkedPaths = diagramsWpLoadCandidates();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'WordPress not found. Checked: ' . implode(', ', $checkedPaths),
    ]);
    error_log('api/send-via-wp.php: wp-load.php not found. Checked: ' . implode(', ', $checkedPaths));
    exit;
}

require_once $wpLoadPath;
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/purchase-email.php';

if (!defined('ADMIN_SECRET')) {
    define('ADMIN_SECRET', purchaseEmailWpMailerSecret());
}

if (!defined('EXPECTED_APP_SLUG')) {
    define('EXPECTED_APP_SLUG', purchaseEmailAppSlug());
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$toEmail = trim((string) ($input['to'] ?? ''));
$subject = trim((string) ($input['subject'] ?? ''));
$body = trim((string) ($input['body'] ?? ''));
$headers = $input['headers'] ?? [];
$secret = trim((string) ($input['secret'] ?? $input['shared_secret'] ?? ''));
$appSlug = trim((string) ($input['app_slug'] ?? ''));

$expectedSecret = purchaseEmailWpMailerSecret();
$expectedAppSlug = purchaseEmailAppSlug();

if ($expectedSecret === '') {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'WordPress mailer secret is not configured']);
    exit;
}

if ($secret === '' || !hash_equals($expectedSecret, $secret)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($appSlug === '' || !hash_equals($expectedAppSlug, $appSlug)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'App scope mismatch']);
    exit;
}

if ($toEmail === '' || $subject === '' || $body === '') {
    echo json_encode(['success' => false, 'message' => 'Missing to, subject, or body']);
    exit;
}

if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

$sent = wp_mail($toEmail, $subject, $body, $headers);

purchaseEmailLog('wordpress_mail_bridge', [
    'transport' => 'wordpress-mailer',
    'recipient_type' => trim((string) ($input['recipient_type'] ?? 'buyer')),
    'to' => $toEmail,
    'buyer_email' => trim((string) ($input['purchase']['buyer_email'] ?? '')),
    'serial_number' => trim((string) ($input['purchase']['serial_number'] ?? '')),
    'paypal_order_id' => trim((string) ($input['purchase']['paypal_order_id'] ?? '')),
    'purchase_id' => trim((string) ($input['purchase']['id'] ?? '')),
    'app_slug' => $appSlug,
    'sent' => $sent,
    'details' => $sent ? 'Email sent via WordPress wp_mail()' : 'WordPress wp_mail() failed',
]);

echo json_encode([
    'success' => $sent,
    'message' => $sent
        ? 'Email sent via WordPress wp_mail()'
        : 'WordPress wp_mail() failed — check WordPress and api/email-log.txt',
]);
