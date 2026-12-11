<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function ensure_scan_events_schema(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS scan_events (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            device VARCHAR(64) NOT NULL,
            mode VARCHAR(16) NOT NULL,
            status VARCHAR(16) NOT NULL,
            action VARCHAR(32) NOT NULL,
            message VARCHAR(500) NOT NULL,
            payload TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_scan_events_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $payloadColumn = $pdo->query("SHOW COLUMNS FROM scan_events LIKE 'payload'");
    if (!$payloadColumn || !$payloadColumn->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec('ALTER TABLE scan_events ADD COLUMN payload TEXT NULL AFTER message');
    }
}

function scan_trim(string $value, int $length): string
{
    return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
}

// Records the result so api/scan_events.php can show it on the librarian's pages.
// A logging problem must never break the scanner's reply.
function scan_log_event(string $status, string $action, string $message, array $extra = []): void
{
    global $pdo, $scanContext;
    if (!isset($pdo) || !($pdo instanceof PDO) || empty($scanContext)) {
        return;
    }
    try {
        $payload = $extra
            ? json_encode($extra, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
            : null;
        $pdo->prepare('INSERT INTO scan_events (device, mode, status, action, message, payload) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([
                scan_trim((string)$scanContext['device'], 64),
                (string)$scanContext['mode'],
                scan_trim($status, 16),
                scan_trim($action, 32),
                scan_trim($message, 500),
                $payload,
            ]);
        if (random_int(1, 50) === 1) {
            $pdo->exec('DELETE FROM scan_events WHERE created_at < (NOW() - INTERVAL 7 DAY)');
        }
    } catch (Throwable $e) {
        error_log('api/scan.php scan_events: ' . $e->getMessage());
    }
}

function scan_reply(string $status, string $action, string $message, array $extra = []): void
{
    scan_log_event($status, $action, $message, $extra);
    echo json_encode(
        ['status' => $status, 'action' => $action, 'message' => $message] + $extra,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function scan_prefix_value(string $value, string $prefix): string
{
    $value = trim($value);
    if (strpos($value, $prefix) === 0) {
        $value = substr($value, strlen($prefix));
    }

    return trim(explode('|', $value, 2)[0]);
}

function scan_find_person(PDO $pdo, string $code): array
{
    $isTeacher = strpos($code, 'TCH:') === 0;
    $number = $isTeacher
        ? scan_prefix_value($code, 'TCH:')
        : scan_prefix_value($code, 'STU:');
    $table = $isTeacher ? 'teachers' : 'students';
    $query = $pdo->prepare("SELECT * FROM {$table} WHERE " . ($isTeacher ? 'teacher_no' : 'student_no') . ' = ? LIMIT 1');
    $query->execute([$number]);
    $person = $query->fetch(PDO::FETCH_ASSOC);

    return [$person ?: null, $isTeacher];
}

function scan_find_book(PDO $pdo, string $code): array
{
    $code = trim($code);
    if (strpos($code, 'BOOK:') === 0) {
        $payload = json_decode(substr($code, 5), true);
        if (is_array($payload) && isset($payload[0], $payload[1]) &&
            count($payload) === 2 && is_string($payload[0]) && is_string($payload[1])) {
            [$title, $category] = $payload;
        } elseif (is_array($payload) && isset($payload['title'], $payload['category']) &&
            is_string($payload['title']) && is_string($payload['category'])) {
            [$title, $category] = [$payload['title'], $payload['category']];
        } else {
            return [null, false];
        }

        if (trim($category) === '') {
            $query = $pdo->prepare("SELECT * FROM books WHERE title = ? AND (category IS NULL OR TRIM(category) = '')");
            $query->execute([$title]);
        } else {
            $query = $pdo->prepare('SELECT * FROM books WHERE title = ? AND TRIM(category) = ?');
            $query->execute([$title, trim($category)]);
        }
        $matches = $query->fetchAll(PDO::FETCH_ASSOC);
        return [count($matches) === 1 ? $matches[0] : null, count($matches) > 1];
    }

    $number = scan_prefix_value($code, 'BK:');
    $query = $pdo->prepare('SELECT * FROM books WHERE accession_no = ? LIMIT 1');
    $query->execute([$number]);
    return [$query->fetch(PDO::FETCH_ASSOC) ?: null, false];
}

function scan_validate_person(PDO $pdo, string $code): array
{
    [$person, $isTeacher] = scan_find_person($pdo, $code);
    if (!$person) {
        scan_reply('denied', 'invalid', 'Unknown student or teacher QR.');
    }
    if ((int)($person['account_active'] ?? 1) !== 1) {
        scan_reply('denied', 'inactive', 'Account is inactive.');
    }

    return [$person, $isTeacher];
}

// Details the borrow/return pages show in their "who" card and popup.
function scan_person_info(PDO $pdo, array $person, bool $isTeacher): array
{
    $column = $isTeacher ? 'teacher_id' : 'student_id';
    $query = $pdo->prepare("SELECT COUNT(*) FROM borrowings WHERE {$column} = ? AND returned_at IS NULL");
    $query->execute([(int)$person['id']]);
    $photo = (string)($person['photo'] ?? '');
    if (!preg_match('#^uploads/(students|teachers)/[A-Za-z0-9._-]+$#', $photo) ||
        !is_file(dirname(__DIR__) . '/' . $photo)) {
        $photo = '';
    }
    $number = (string)($isTeacher ? ($person['teacher_no'] ?? '') : ($person['student_no'] ?? ''));

    return [
        'borrower_name' => (string)$person['name'],
        'borrower_no' => $number,
        'borrower_type' => $isTeacher ? 'teacher' : 'student',
        'borrower_code' => ($isTeacher ? 'TCH:' : 'STU:') . $number,
        'photo' => $photo,
        'grade' => (string)($person['grade'] ?? ''),
        'section' => (string)($person['section'] ?? ''),
        'active' => (int)$query->fetchColumn(),
    ];
}

// config.php selects local XAMPP credentials based on HTTP_HOST. A device
// connects to the server's LAN address, so identify private-network requests.
$serverAddress = (string)($_SERVER['SERVER_ADDR'] ?? '');
if (preg_match('/^(127\.|192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)/', $serverAddress)) {
    $_SERVER['HTTP_HOST'] = 'localhost';
}

require dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/Ui2026.PHP';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    scan_reply('error', 'method', 'POST required.');
}

// Apache's SetEnv is visible through getenv() or $_SERVER depending on how PHP runs.
$scanDeviceKey = getenv('ESMARTLIB_SCAN_DEVICE_KEY');
if ($scanDeviceKey === false || $scanDeviceKey === '') {
    $scanDeviceKey = (string)($_SERVER['ESMARTLIB_SCAN_DEVICE_KEY'] ?? '');
}
// Fallback for XAMPP: no Apache SetEnv/restart needed. scan-device-key.php returns the key.
if (strlen($scanDeviceKey) < 32) {
    $keyFile = dirname(__DIR__) . '/scan-device-key.php';
    $fileKey = is_file($keyFile) ? require $keyFile : '';
    if (is_string($fileKey) && strlen($fileKey) >= 32) {
        $scanDeviceKey = $fileKey;
    }
}
if ($scanDeviceKey === '' || strlen($scanDeviceKey) < 32) {
    http_response_code(503);
    scan_reply('error', 'config', 'Scanner device key is not configured.');
}
if (!hash_equals($scanDeviceKey, (string)($_POST['device_key'] ?? ''))) {
    http_response_code(403);
    scan_reply('error', 'auth', 'Invalid device key.');
}

$device = trim((string)($_POST['device'] ?? ''));
$mode = trim((string)($_POST['mode'] ?? ''));
$code = trim((string)($_POST['code'] ?? ''));
if ($device === '' || strlen($device) > 64 || strlen($code) > 2048) {
    scan_reply('error', 'input', 'Invalid device or QR data.');
}
if (!in_array($mode, ['attendance', 'borrow', 'return'], true)) {
    scan_reply('error', 'mode', 'Unknown scan mode.');
}
if ($code === '') {
    scan_reply('error', 'input', 'QR data is required.');
}

// From here on every reply is logged for the web UI. "PING" is reserved for
// diagnostics and is not shown on the librarian's screen.
if ($code !== 'PING') {
    $scanContext = ['device' => $device, 'mode' => $mode];
}

try {
    ensure_scan_events_schema($pdo);
    ensure_teacher_schema($pdo);
    ensure_student_account_status_schema($pdo);
    photo_col($pdo);
    ensure_book_request_schema($pdo);

    if ($mode === 'attendance') {
        if (strpos($code, 'TCH:') === 0) {
            scan_reply('denied', 'invalid', 'Attendance is for students only.');
        }
        [$student] = scan_validate_person($pdo, $code);
        $now = date('Y-m-d H:i:s');

        $query = $pdo->prepare(
            'SELECT * FROM attendance WHERE student_id = ? AND DATE(time_in) = CURDATE() ORDER BY id DESC LIMIT 1'
        );
        $query->execute([(int)$student['id']]);
        $lastEntry = $query->fetch(PDO::FETCH_ASSOC);

        if ($lastEntry && empty($lastEntry['time_out'])) {
            $elapsed = time() - strtotime($lastEntry['time_in']);
            if ($elapsed < 180) {
                scan_reply('denied', 'cooldown', 'Time-out available in ' . (180 - $elapsed) . ' seconds.');
            }
            $pdo->prepare('UPDATE attendance SET time_out = ? WHERE id = ?')
                ->execute([$now, (int)$lastEntry['id']]);
            $photo = !empty($student['photo']) && photo_path_ok($student['photo']) &&
                is_file(dirname(__DIR__) . '/' . $student['photo'])
                ? $student['photo']
                : '';
            scan_reply('ok', 'out', 'Time-out recorded for ' . $student['name'] . '.', [
                'type' => 'TIME-OUT',
                'name' => $student['name'],
                'student_no' => $student['student_no'],
                'photo' => $photo,
                'grade' => $student['grade'] ?? '',
                'section' => $student['section'] ?? '',
                'time' => date('h:i A'),
            ]);
        }

        if ($lastEntry && !empty($lastEntry['time_out']) &&
            time() - strtotime($lastEntry['time_out']) < SCAN_COOLDOWN) {
            scan_reply('denied', 'cooldown', 'Please wait before scanning again.');
        }
        $pdo->prepare('INSERT INTO attendance (student_id, time_in) VALUES (?, ?)')
            ->execute([(int)$student['id'], $now]);
        $photo = !empty($student['photo']) && photo_path_ok($student['photo']) &&
            is_file(dirname(__DIR__) . '/' . $student['photo'])
            ? $student['photo']
            : '';
        scan_reply('ok', 'in', 'Time-in recorded for ' . $student['name'] . '.', [
            'type' => 'TIME-IN',
            'name' => $student['name'],
            'student_no' => $student['student_no'],
            'photo' => $photo,
            'grade' => $student['grade'] ?? '',
            'section' => $student['section'] ?? '',
            'time' => date('h:i A'),
        ]);
    }

    if ($mode === 'borrow') {
        $borrowerCode = trim((string)($_POST['borrower'] ?? ''));
        if ($borrowerCode === '' && (strpos($code, 'STU:') === 0 || strpos($code, 'TCH:') === 0)) {
            [$person, $isTeacher] = scan_validate_person($pdo, $code);
            scan_reply('ok', 'identified', 'Borrower: ' . $person['name'] . '. Scan a book.',
                scan_person_info($pdo, $person, $isTeacher));
        }
        if ($borrowerCode === '') {
            scan_reply('denied', 'borrower', 'Scan the student or teacher QR first.');
        }

        [$person, $isTeacher] = scan_validate_person($pdo, $borrowerCode);
        [$book, $ambiguous] = scan_find_book($pdo, $code);
        if ($ambiguous) {
            scan_reply('denied', 'ambiguous', 'Book QR matches multiple books.');
        }
        if (!$book) {
            scan_reply('denied', 'invalid', 'Unknown book QR.');
        }

        settings_init($pdo);
        $loanDays = max(1, min(60, (int)setting($pdo, 'loan_days', LOAN_DAYS)));
        $maxLoans = max(1, min(20, (int)setting($pdo, 'max_loans', MAX_LOANS)));
        $borrowerColumn = $isTeacher ? 'teacher_id' : 'student_id';
        $borrowerTable = $isTeacher ? 'teachers' : 'students';
        $dueDate = $isTeacher ? null : date('Y-m-d', strtotime('+' . $loanDays . ' days'));
        $failure = '';

        $pdo->beginTransaction();
        try {
            $pdo->prepare("SELECT id FROM {$borrowerTable} WHERE id = ? FOR UPDATE")
                ->execute([(int)$person['id']]);
            $bookQuery = $pdo->prepare('SELECT * FROM books WHERE id = ? FOR UPDATE');
            $bookQuery->execute([(int)$book['id']]);
            $book = $bookQuery->fetch(PDO::FETCH_ASSOC);
            if (!$book) {
                throw new RuntimeException('Book disappeared while processing the scan.');
            }

            $reservation = null;
            if (!$isTeacher) {
                $query = $pdo->prepare(
                    "SELECT id FROM book_requests WHERE student_id = ? AND book_id = ? AND status = 'approved' FOR UPDATE"
                );
                $query->execute([(int)$person['id'], (int)$book['id']]);
                $reservation = $query->fetch(PDO::FETCH_ASSOC);
            }
            $query = $pdo->prepare("SELECT COUNT(*) FROM book_requests WHERE book_id = ? AND status = 'approved'");
            $query->execute([(int)$book['id']]);
            $heldCopies = (int)$query->fetchColumn();

            if ((int)$book['available'] < 1 ||
                (!$reservation && (int)$book['available'] - $heldCopies < 1)) {
                $failure = 'No copy available.';
            } else {
                $query = $pdo->prepare(
                    "SELECT COUNT(*) FROM borrowings WHERE {$borrowerColumn} = ? AND returned_at IS NULL"
                );
                $query->execute([(int)$person['id']]);
                if (!$isTeacher && (int)$query->fetchColumn() >= $maxLoans) {
                    $failure = 'Borrowing limit reached.';
                } else {
                    $query = $pdo->prepare(
                        "SELECT COUNT(*) FROM borrowings WHERE {$borrowerColumn} = ? AND book_id = ? AND returned_at IS NULL"
                    );
                    $query->execute([(int)$person['id'], (int)$book['id']]);
                    if ((int)$query->fetchColumn() > 0) {
                        $failure = 'This borrower already has this book.';
                    } else {
                        $studentId = $isTeacher ? null : (int)$person['id'];
                        $teacherId = $isTeacher ? (int)$person['id'] : null;
                        $pdo->prepare(
                            'INSERT INTO borrowings (student_id, teacher_id, book_id, borrowed_at, due_date) VALUES (?, ?, ?, ?, ?)'
                        )->execute([$studentId, $teacherId, (int)$book['id'], date('Y-m-d H:i:s'), $dueDate]);
                        $pdo->prepare('UPDATE books SET available = available - 1 WHERE id = ?')
                            ->execute([(int)$book['id']]);
                        if ($reservation) {
                            $pdo->prepare(
                                "UPDATE book_requests SET status = 'fulfilled', reviewed_at = NOW() WHERE id = ?"
                            )->execute([(int)$reservation['id']]);
                        }
                    }
                }
            }

            if ($failure !== '') {
                $pdo->rollBack();
                scan_reply('denied', 'borrow', $failure);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Confirmation email (best-effort; failures are logged in email_logs).
        email_send_person(
            $pdo,
            $isTeacher ? 'teacher' : 'student',
            (int)$person['id'],
            'ESMARTLIB - Book Borrowing Confirmation',
            '<h2>Book Borrowing Confirmation</h2><p>Hello ' . h($person['name']) . ',</p>'
                . '<p>You successfully borrowed <strong>' . h($book['title']) . '</strong>.</p>'
                . ($dueDate ? '<p><strong>Due date:</strong> ' . h(date('M j, Y', strtotime($dueDate))) . '</p>' : '')
                . '<p>Thank you for using ESMARTLIB.</p>',
            'borrow_notification'
        );

        scan_reply(
            'ok',
            'borrow',
            'Borrowed ' . $book['title'] . ($dueDate ? '; due ' . $dueDate : '; no due date.'),
            scan_person_info($pdo, $person, $isTeacher) + [
                'title' => (string)$book['title'],
                'borrowed_display' => date('M j, Y · h:i A'),
                'due_display' => $dueDate ? date('M j, Y', strtotime($dueDate)) : '',
                'copies_left' => max(0, (int)$book['available'] - 1),
            ]
        );
    }

    // ------------------------------------------------------------------
    // RETURN MODE (CHANGED): the student/teacher ID must be scanned first,
    // then the book. The loan closed is that person's own loan of that
    // book, and the loan row is locked so a double scan cannot raise
    // books.available twice. Inactive accounts may still return books.
    // ------------------------------------------------------------------
    $returnerCode = trim((string)($_POST['borrower'] ?? ''));
    if ($returnerCode === '' && (strpos($code, 'STU:') === 0 || strpos($code, 'TCH:') === 0)) {
        [$person] = scan_find_person($pdo, $code);
        if (!$person) {
            scan_reply('denied', 'invalid', 'Unknown student or teacher QR.');
        }
        scan_reply('ok', 'identified', 'Returning: ' . $person['name'] . '. Scan the book.',
            scan_person_info($pdo, $person, strpos($code, 'TCH:') === 0));
    }
    if ($returnerCode === '') {
        scan_reply('denied', 'borrower', 'Scan the student or teacher QR first.');
    }

    [$person, $isTeacher] = scan_find_person($pdo, $returnerCode);
    if (!$person) {
        scan_reply('denied', 'invalid', 'Unknown student or teacher QR.');
    }

    [$book, $ambiguous] = scan_find_book($pdo, $code);
    if ($ambiguous) {
        scan_reply('denied', 'ambiguous', 'Book QR matches multiple books.');
    }
    if (!$book) {
        scan_reply('denied', 'invalid', 'Unknown book QR.');
    }

    $borrowerColumn = $isTeacher ? 'teacher_id' : 'student_id';

    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare(
            "SELECT * FROM borrowings
             WHERE book_id = ? AND {$borrowerColumn} = ? AND returned_at IS NULL
             ORDER BY borrowed_at LIMIT 1 FOR UPDATE"
        );
        $query->execute([(int)$book['id'], (int)$person['id']]);
        $borrowing = $query->fetch(PDO::FETCH_ASSOC);

        if (!$borrowing) {
            $pdo->rollBack();
            scan_reply('denied', 'return', 'No active borrowing of this book for ' . $person['name'] . '.');
        }

        $pdo->prepare('UPDATE borrowings SET returned_at = ? WHERE id = ? AND returned_at IS NULL')
            ->execute([date('Y-m-d H:i:s'), (int)$borrowing['id']]);
        $pdo->prepare('UPDATE books SET available = available + 1 WHERE id = ?')
            ->execute([(int)$book['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    // Return confirmation email (best-effort; failures are logged in email_logs).
    email_send_person(
        $pdo,
        $isTeacher ? 'teacher' : 'student',
        (int)$person['id'],
        'ESMARTLIB - Book Return Confirmation',
        '<h2>Book Return Confirmation</h2><p>Hello ' . h($person['name']) . ',</p>'
            . '<p><strong>' . h($book['title']) . '</strong> has been returned successfully.</p>'
            . '<p>Thank you for using ESMARTLIB.</p>',
        'return_notification'
    );

    $late = !empty($borrowing['due_date']) && $borrowing['due_date'] < date('Y-m-d');
    scan_reply(
        'ok',
        'return',
        'Returned ' . $book['title'] . ' from ' . $person['name'] . ($late ? ' (overdue).' : '.'),
        scan_person_info($pdo, $person, $isTeacher) + [
            'title' => (string)$book['title'],
            'borrowed_display' => date('M j, Y', strtotime((string)$borrowing['borrowed_at'])),
            'due_display' => !empty($borrowing['due_date']) ? date('M j, Y', strtotime($borrowing['due_date'])) : '',
            'returned_display' => date('M j, Y · h:i A'),
            'late' => $late,
        ]
    );
} catch (Throwable $e) {
    error_log('api/scan.php (' . $device . '): ' . $e->getMessage());
    http_response_code(500);
    scan_reply('error', 'server', 'Server error while processing the scan.');
}