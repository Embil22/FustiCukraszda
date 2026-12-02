<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Csak GET kérés engedélyezett.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../db.php';

try {
    $stmt = $pdo->query(
        "SELECT setting_key, setting_value
         FROM site_settings
         WHERE setting_key IN ('opening_status_enabled', 'opening_status_mode', 'opening_status_from', 'opening_status_until')"
    );
    $settings = [];
    foreach ($stmt->fetchAll() as $row) {
        $settings[(string)$row['setting_key']] = (string)$row['setting_value'];
    }
    $mode = $settings['opening_status_mode']
        ?? (($settings['opening_status_enabled'] ?? '1') === '0' ? 'closed' : 'automatic');

    echo json_encode([
        'mode' => in_array($mode, ['automatic', 'closed', 'scheduled'], true) ? $mode : 'automatic',
        'from' => $settings['opening_status_from'] ?? '',
        'until' => $settings['opening_status_until'] ?? '',
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $exception) {
    error_log('Opening status API failed: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'A nyitvatartás-jelző beállítása nem érhető el.'], JSON_UNESCAPED_UNICODE);
}
