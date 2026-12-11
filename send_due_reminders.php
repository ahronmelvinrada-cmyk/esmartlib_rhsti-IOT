<?php
// Run daily from Windows Task Scheduler / cron. CLI only to prevent public triggering.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require __DIR__ . '/config.php';
email_ensure_schema($pdo);

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$sql = "SELECT r.id AS borrowing_id,r.due_date,r.student_id,s.name AS student_name,
               u.email,b.title
        FROM borrowings r
        JOIN students s ON s.id=r.student_id
        JOIN users u ON u.student_id=s.id AND u.role='student'
        JOIN books b ON b.id=r.book_id
        WHERE r.returned_at IS NULL AND r.due_date IS NOT NULL
          AND u.email IS NOT NULL AND u.email<>''
          AND (r.due_date=? OR r.due_date=? OR r.due_date<?)
        ORDER BY r.id";
$q = $pdo->prepare($sql);
$q->execute([$tomorrow,$today,$today]);
$sent = 0;
$skipped = 0;

foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $kind = $r['due_date'] === $tomorrow ? 'due_tomorrow' : ($r['due_date'] === $today ? 'due_today' : 'overdue');
    $check = $pdo->prepare("SELECT id FROM email_reminder_logs WHERE borrowing_id=? AND reminder_type=? AND reminder_date=?");
    $check->execute([(int)$r['borrowing_id'],$kind,$today]);
    if ($check->fetchColumn()) continue;

    $due = date('F j, Y',strtotime($r['due_date']));
    $title = htmlspecialchars((string)$r['title'],ENT_QUOTES,'UTF-8');
    $name = htmlspecialchars((string)$r['student_name'],ENT_QUOTES,'UTF-8');
    if ($kind === 'due_tomorrow') {
        $subject = 'ESMARTLIB - Book Due Tomorrow';
        $heading = 'Your borrowed book is due tomorrow';
        $body = 'Please return <strong>'.$title.'</strong> to the library tomorrow, '.$due.'.';
    } elseif ($kind === 'due_today') {
        $subject = 'ESMARTLIB - Book Due Today';
        $heading = 'Your borrowed book is due today';
        $body = 'Please return <strong>'.$title.'</strong> to the library today, '.$due.'.';
    } else {
        $subject = 'ESMARTLIB - Overdue Book Reminder';
        $heading = 'Your borrowed book is overdue';
        $body = '<strong>'.$title.'</strong> was due on '.$due.'. Please return it to the library as soon as possible.';
    }
    $html = '<h2>'.$heading.'</h2><p>Hello '.$name.',</p><p>'.$body.'</p><p>Thank you,<br>ESMARTLIB Library</p>';
    $result = email_send($pdo,(string)$r['email'],(string)$r['student_name'],$subject,$html,'due_reminder','student',(int)$r['student_id']);
    if (!empty($result['ok'])) {
        $ins = $pdo->prepare("INSERT IGNORE INTO email_reminder_logs(borrowing_id,reminder_type,reminder_date,email_log_id) VALUES(?,?,?,?)");
        $ins->execute([(int)$r['borrowing_id'],$kind,$today,$result['log_id']??null]);
        $sent++;
    } else {
        $skipped++;
    }
}
echo "Reminder emails sent: {$sent}; failed or missing email: {$skipped}\n";
