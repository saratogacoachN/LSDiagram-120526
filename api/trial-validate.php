<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

define('CURRENT_APP_VERSION', '1.0.1');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$serial = isset($input['serial']) ? trim($input['serial']) : '';

if (empty($serial) || strlen($serial) < 10) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid serial number.']);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Lock the purchase row so simultaneous requests cannot consume a
    // paid serial more than once or race with a restoration.
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        "SELECT * FROM purchases WHERE serial_number = :serial LIMIT 1 FOR UPDATE"
    );
    $stmt->execute([':serial' => $serial]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !in_array($row['status'] ?? '', ['paid', 'downloaded'], true)) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Serial number not found, revoked, or no longer available.'
        ]);
        exit;
    }

    $status = $row['status'];
    $storedVersion = $row['app_version'] ?? null;
    $downloadCount = (int)($row['download_count'] ?? 0);

    // A previously downloaded serial for this exact version may restore
    // its local activation after browser/app data is cleared. This does
    // not consume another download or change the purchase record.
    $isRestore = (
        $status === 'downloaded' &&
        $storedVersion !== null &&
        $storedVersion === CURRENT_APP_VERSION
    );

    // First activation and genuine newer-version updates consume a
    // download. Same-version restoration does not.
    $consumeDownload = false;
    if ($status === 'paid') {
        $consumeDownload = true;
    } elseif ($status === 'downloaded' &&
        !$isRestore &&
        ($storedVersion === null || version_compare(CURRENT_APP_VERSION, $storedVersion, '>'))) {
        $consumeDownload = true;
    }

    if (!$isRestore && !$consumeDownload) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'This serial has already been used to install version ' .
                ($storedVersion ?? 'unknown') .
                '. You already have the latest version. If you need assistance, contact ' . ADMIN_EMAIL
        ]);
        exit;
    }

    if ($consumeDownload) {
        $update = $pdo->prepare("
            UPDATE purchases
            SET status = 'downloaded',
                app_version = :version,
                download_count = COALESCE(download_count, 0) + 1,
                downloaded_at = COALESCE(downloaded_at, NOW()),
                updated_at = NOW()
            WHERE serial_number = :serial
        ");
        $update->execute([
            ':version' => CURRENT_APP_VERSION,
            ':serial' => $serial
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'restored' => $isRestore,
        'message' => $isRestore
            ? 'Previously activated license restored.'
            : 'Serial verified and license activated.',
        'version' => CURRENT_APP_VERSION,
        'download_number' => $isRestore ? $downloadCount : $downloadCount + 1
    ]);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again later.']);
}
