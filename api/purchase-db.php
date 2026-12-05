<?php
/**
 * Purchase database helpers for the Sandbox checkout capture endpoint.
 * This file deliberately validates the existing purchases table instead of
 * silently altering a live table schema.
 */

function ensurePurchasesSchema(PDO $pdo) {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'purchases'");
    if (!$tableCheck || !$tableCheck->fetchColumn()) {
        throw new Exception("The purchases table is missing. Please check the database configuration.");
    }

    $columns = [];
    foreach ($pdo->query("SHOW COLUMNS FROM purchases")->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $columns[] = $column['Field'];
    }

    $required = [
        'id', 'app_slug', 'serial_number', 'paypal_order_id',
        'paypal_payer_email', 'buyer_email', 'amount', 'currency',
        'status', 'purchase_unit_custom_id', 'purchase_unit_reference_id',
        'purchase_unit_description', 'app_version', 'download_count',
        'downloaded_at', 'updated_at'
    ];
    $missing = array_values(array_diff($required, $columns));
    if ($missing) {
        throw new Exception("The purchases table is missing required columns: " . implode(', ', $missing));
    }
}

function orderExistsForAnotherApp(PDO $pdo, $orderId, $appSlug) {
    $stmt = $pdo->prepare("SELECT app_slug FROM purchases WHERE paypal_order_id = :orderid LIMIT 1");
    $stmt->execute([':orderid' => $orderId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row && (string)$row['app_slug'] !== (string)$appSlug;
}

function loadPurchaseByOrderAndApp(PDO $pdo, $orderId, $appSlug) {
    $stmt = $pdo->prepare("SELECT * FROM purchases WHERE paypal_order_id = :orderid AND app_slug = :app_slug LIMIT 1");
    $stmt->execute([':orderid' => $orderId, ':app_slug' => $appSlug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function generateSerial(PDO $pdo) {
    // DB serial_number is VARCHAR(19): OSAG- plus 14 hex characters (56 random bits).
    // Check for collisions using the already-open database connection.
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $serial = 'OSAG-' . strtoupper(bin2hex(random_bytes(7)));
        $stmt = $pdo->prepare("SELECT 1 FROM purchases WHERE serial_number = :serial LIMIT 1");
        $stmt->execute([':serial' => $serial]);
        if (!$stmt->fetchColumn()) {
            return $serial;
        }
    }
    throw new Exception("Unable to generate a unique license serial number. Please try again.");
}

function loadPurchaseForEmail(PDO $pdo, $purchaseId) {
    $stmt = $pdo->prepare("SELECT * FROM purchases WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $purchaseId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
