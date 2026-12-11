<?php
declare(strict_types=1);

// Polled by scan-tx.js (borrow.php / return.php). Returns the newest rows that
// api/scan.php wrote to scan_events. Needs a signed-in librarian session.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Same HTTP_HOST trick as api/scan.php so config.php picks the local XAMPP database.
$serverAddress = (string)($_SERVER['SERVER_ADDR'] ?? '');
if (preg_match('/^(127\.|192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.|::1)/', $serverAddress)) {
    $_SERVER['HTTP_HOST'] = 'localhost';
}

require dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/Ui2026.PHP';
auth();
// Polling runs every second; do not keep the session file locked.
if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
$after = max(0, (int)($_GET['after'] ?? 0));

try {
    $latest = $pdo->query(
        'SELECT id, mode, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age FROM scan_events ORDER BY id DESC LIMIT 1'
    )->fetch(PDO::FETCH_ASSOC);
    $lastId = $latest ? (int)$latest['id'] : 0;
    $recentMode = ($latest && (int)$latest['age'] <= 900) ? (string)$latest['mode'] : '';

    // First call (init) or a reset database: just report where the log ends,
    // so old scans are never replayed with sound.
    if (isset($_GET['init']) || $after > $lastId) {
        echo json_encode(['ok' => true, 'last_id' => $lastId, 'mode' => $recentMode, 'events' => []], $flags);
        exit;
    }

    $query = $pdo->prepare(
        'SELECT id, device, mode, status, action, message, payload,
                TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age
         FROM scan_events WHERE id > ? ORDER BY id ASC LIMIT 30'
    );
    $query->execute([$after]);
    $events = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $data = $row['payload'] !== null && $row['payload'] !== '' ? json_decode((string)$row['payload'], true) : null;
        $events[] = [
            'id' => (int)$row['id'],
            'mode' => (string)$row['mode'],
            'status' => (string)$row['status'],
            'action' => (string)$row['action'],
            'message' => (string)$row['message'],
            'age' => (int)$row['age'],
            'data' => is_array($data) ? $data : null,
        ];
    }
    echo json_encode(['ok' => true, 'last_id' => $lastId, 'mode' => $recentMode, 'events' => $events], $flags);
} catch (Throwable $e) {
    // scan_events does not exist until the first scan; that is not an error for the page.
    echo json_encode(['ok' => true, 'last_id' => 0, 'mode' => '', 'events' => []], $flags);
}
