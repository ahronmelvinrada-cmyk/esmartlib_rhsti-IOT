<?php
declare(strict_types=1);

// Auto-mode.
//  - A signed-in librarian page POSTs mode=attendance|borrow|return (scan-mode.js).
//  - scan-bridge.py POSTs device_key=... and receives {mode, version}; when the
//    version changes it sends MODE:<mode> to the ESP32.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$serverAddress = (string)($_SERVER['SERVER_ADDR'] ?? '');
if (preg_match('/^(127\.|192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.|::1)/', $serverAddress)) {
    $_SERVER['HTTP_HOST'] = 'localhost';
}

require dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/Ui2026.PHP';

function mode_reply(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Same key lookup as api/scan.php.
function mode_device_key(): string
{
    $key = getenv('ESMARTLIB_SCAN_DEVICE_KEY');
    if ($key === false || $key === '') {
        $key = (string)($_SERVER['ESMARTLIB_SCAN_DEVICE_KEY'] ?? '');
    }
    if (strlen($key) < 32) {
        $file = dirname(__DIR__) . '/scan-device-key.php';
        $fileKey = is_file($file) ? require $file : '';
        if (is_string($fileKey) && strlen($fileKey) >= 32) {
            $key = $fileKey;
        }
    }

    return strlen($key) >= 32 ? $key : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    mode_reply(['ok' => false, 'message' => 'POST required.'], 405);
}

$modes = ['attendance', 'borrow', 'return'];

try {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS scan_mode (
            id TINYINT UNSIGNED PRIMARY KEY,
            mode VARCHAR(16) NOT NULL,
            version INT UNSIGNED NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    if (isset($_POST['device_key'])) {
        // ---- bridge asks which mode is wanted ----
        $key = mode_device_key();
        if ($key === '') {
            mode_reply(['ok' => false, 'message' => 'Scanner device key is not configured.'], 503);
        }
        if (!hash_equals($key, (string)$_POST['device_key'])) {
            mode_reply(['ok' => false, 'message' => 'Invalid device key.'], 403);
        }
        $row = $pdo->query('SELECT mode, version FROM scan_mode WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
        mode_reply([
            'ok' => true,
            'mode' => $row ? (string)$row['mode'] : '',
            'version' => $row ? (int)$row['version'] : 0,
        ]);
    }

    // ---- a librarian page sets the mode ----
    auth();
    if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin !== '' && strcasecmp((string)parse_url($origin, PHP_URL_HOST), (string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''))) !== 0) {
        mode_reply(['ok' => false, 'message' => 'Cross-site request refused.'], 403);
    }
    $mode = trim((string)($_POST['mode'] ?? ''));
    if (!in_array($mode, $modes, true)) {
        mode_reply(['ok' => false, 'message' => 'Unknown scan mode.'], 400);
    }
    // A page that was just opened (force=1) always re-sends its mode. A tab that only regained
    // focus changes the version only when the mode really differs, so clicking back into the
    // window never wipes the ID the ESP32 is holding.
    if (!empty($_POST['force'])) {
        $sql = 'INSERT INTO scan_mode (id, mode, version) VALUES (1, ?, 1)
                ON DUPLICATE KEY UPDATE mode = VALUES(mode), version = version + 1';
    } else {
        $sql = 'INSERT INTO scan_mode (id, mode, version) VALUES (1, ?, 1)
                ON DUPLICATE KEY UPDATE version = IF(mode = VALUES(mode), version, version + 1), mode = VALUES(mode)';
    }
    $pdo->prepare($sql)->execute([$mode]);
    $row = $pdo->query('SELECT mode, version FROM scan_mode WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    mode_reply(['ok' => true, 'mode' => (string)$row['mode'], 'version' => (int)$row['version']]);
} catch (Throwable $e) {
    error_log('api/scan_mode.php: ' . $e->getMessage());
    mode_reply(['ok' => false, 'message' => 'Server error.'], 500);
}
