<?php
declare(strict_types=1);

// Feed of recent scanner results (written by api/scan.php) for the librarian's
// web pages. scan-feedback.js polls this every ~1.5 seconds.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function events_reply(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Only the PC that runs XAMPP may read the feed, because it contains student
// names. To let other PCs see it, replace
// this check with your own librarian-login check.
$remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$server = (string)($_SERVER['SERVER_ADDR'] ?? '');
if (!in_array($remote, ['127.0.0.1', '::1'], true) && $remote !== $server) {
    events_reply(['error' => 'forbidden'], 403);
}

// Same trick as scan.php: make config.php choose the local XAMPP credentials.
if (preg_match('/^(127\.|192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)/', $server)) {
    $_SERVER['HTTP_HOST'] = 'localhost';
}

require dirname(__DIR__) . '/config.php';

try {
    if (isset($_GET['init'])) {
        // Page just opened: remember where the feed is now so old events are not replayed.
        $latest = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM scan_events')->fetchColumn();
        events_reply(['latest_id' => $latest, 'events' => []]);
    }

    $since = max(0, (int)($_GET['since'] ?? 0));
    $query = $pdo->prepare(
        'SELECT id, mode, status, action, message, payload,
                TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age
         FROM scan_events WHERE id > ? ORDER BY id ASC LIMIT 20'
    );
    $query->execute([$since]);
    $events = $query->fetchAll(PDO::FETCH_ASSOC);
    foreach ($events as &$event) {
        $event['id'] = (int)$event['id'];
        $event['age'] = (int)$event['age'];
        $event['data'] = json_decode((string)($event['payload'] ?? ''), true) ?: [];
        unset($event['payload']);
    }
    unset($event);

    $latest = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM scan_events')->fetchColumn();
    events_reply(['latest_id' => $latest, 'events' => $events]);
} catch (Throwable $e) {
    // Table not created yet (no scan so far) or a database problem: nothing to show.
    events_reply(['latest_id' => 0, 'events' => []]);
}
