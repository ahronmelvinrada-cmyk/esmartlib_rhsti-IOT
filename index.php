<?php
require 'config.php';
if (empty($_SESSION['u'])) {
    header('Location: home.php');
    exit;
}
require 'Ui2026.PHP';
auth();
ensure_teacher_schema($pdo);
ensure_book_request_schema($pdo);
if (($_SESSION['u']['role'] ?? '') === 'librarian') ensure_recovery_schema($pdo);

$todayStart = date('Y-m-d 00:00:00');
$tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

function dashboard_stats($pdo, $todayStart, $tomorrowStart) {
    $query = $pdo->prepare("SELECT
        (SELECT COUNT(*) FROM books) AS book_titles,
        (SELECT COALESCE(SUM(quantity),0) FROM books) AS book_copies,
        (SELECT COUNT(*) FROM students) AS students,
        (SELECT COUNT(*) FROM teachers) AS teachers,
        (SELECT COALESCE(SUM(GREATEST(0,COALESCE(b.available,0)-(
            SELECT COUNT(*) FROM book_requests r WHERE r.book_id=b.id AND r.status='approved'
        ))),0) FROM books b) AS available_books,
        (SELECT COUNT(*) FROM borrowings WHERE returned_at IS NULL) AS books_out,
        (SELECT COUNT(*) FROM borrowings WHERE returned_at IS NULL AND due_date < CURDATE()) AS overdue,
        (SELECT COUNT(*) FROM borrowings WHERE
            (borrowed_at >= ? AND borrowed_at < ?) OR (returned_at >= ? AND returned_at < ?)) AS scanned_today,
        (SELECT COUNT(*) FROM attendance WHERE time_in >= ? AND time_in < ?) AS visits_today,
        (SELECT COUNT(*) FROM book_requests WHERE status='pending') AS pending_requests");
    $query->execute([$todayStart, $tomorrowStart, $todayStart, $tomorrowStart, $todayStart, $tomorrowStart]);
    return array_map('intval', $query->fetch(PDO::FETCH_ASSOC));
}

if (isset($_GET['stats'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode(dashboard_stats($pdo, $todayStart, $tomorrowStart));
    exit;
}

head('Dashboard');
ui_side();

$dc = dashboard_stats($pdo, $todayStart, $tomorrowStart);
$bookCopies = $dc['book_copies'];

/* ---------- Stat cards: label => [value, icon] ---------- */
$c = [
    'Total Book Titles'       => [$dc['book_titles'], 'book'],
    'Total Book Copies'       => [$bookCopies, 'copies'],
    'Registered Students'     => [$dc['students'], 'users'],
    'Registered Teachers'     => [$dc['teachers'], 'teacher'],
    'Available Books'         => [$dc['available_books'], 'available'],
    'Books Currently Borrowed'=> [$dc['books_out'], 'out'],
    'Overdue Books'           => [$dc['overdue'], 'alert'],
    'Scanned Today'           => [$dc['scanned_today'], 'scan'],
    'Library Visits Today'    => [$dc['visits_today'], 'door'],
    'Pending Requests'        => [$dc['pending_requests'], 'request'],
];
$sub = [
    'Total Book Titles'    => 'unique titles in the catalog',
    'Total Book Copies'    => 'copies recorded in inventory',
    'Registered Students'  => 'student library accounts',
    'Registered Teachers'  => 'teacher library accounts',
    'Available Books'      => 'available after approved reservations',
    'Books Currently Borrowed' => 'active borrowing transactions',
    'Overdue Books'        => 'need follow-up today',
    'Scanned Today'        => 'borrow and return transactions',
    'Library Visits Today' => 'student time-ins recorded',
    'Pending Requests'     => 'waiting for staff review',
];

$icons = [
    'book'  => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5Z"/><path d="M19 19v2H6"/>',
    'copies'=> '<path d="M8 7V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-2"/><rect x="3" y="7" width="13" height="14" rx="2"/><path d="M7 11h5m-5 4h5"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
    'teacher'=> '<circle cx="12" cy="7" r="3.5"/><path d="M4 21a8 8 0 0 1 16 0M18 8h4m-2-2v4"/>',
    'available'=>'<path d="M5 12h14M13 6l6 6-6 6"/><path d="M3 5v14"/>',
    'out'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'alert' => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17.5v.01"/>',
    'scan'  => '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/>',
    'door'  => '<path d="M5 21V4a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v17M3 21h18M12 12v.01"/>',
    'request'=>'<path d="M8 6h13M8 12h13M8 18h13"/><path d="m3 6 1 1 2-2m-3 7 1 1 2-2m-3 7 1 1 2-2"/>',
];
$svg = fn($k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $icons[$k] . '</svg>';
$statKeys = [
    'Total Book Titles'=>'book_titles','Total Book Copies'=>'book_copies',
    'Registered Students'=>'students','Registered Teachers'=>'teachers',
    'Available Books'=>'available_books','Books Currently Borrowed'=>'books_out',
    'Overdue Books'=>'overdue','Scanned Today'=>'scanned_today',
    'Library Visits Today'=>'visits_today','Pending Requests'=>'pending_requests',
];

/* ---------- Last 7 days ---------- */
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i day"))] = [0, 0];
}
$weekStart = date('Y-m-d 00:00:00', strtotime('-6 days'));
$weeklyBorrows = $pdo->prepare("SELECT DATE(borrowed_at) AS d, COUNT(*) AS n FROM borrowings
                                WHERE borrowed_at >= ? AND borrowed_at < ? GROUP BY d");
$weeklyBorrows->execute([$weekStart, $tomorrowStart]);
foreach ($weeklyBorrows as $r) {
    if (isset($days[$r['d']])) $days[$r['d']][0] = (int)$r['n'];
}
$attendanceDays = $pdo->prepare("SELECT DATE(time_in) AS d, COUNT(*) AS n FROM attendance
                                 WHERE time_in >= ? AND time_in < ? GROUP BY d");
$attendanceDays->execute([$weekStart, $tomorrowStart]);
foreach ($attendanceDays as $r) {
    if (isset($days[$r['d']])) $days[$r['d']][1] = (int)$r['n'];
}
$labels = array_map(fn($d) => date('D j', strtotime($d)), array_keys($days));

$monthKeys = [];
for ($i = 5; $i >= 0; $i--) $monthKeys[date('Y-m', strtotime(date('Y-m-01')." -$i months"))] = 0;
$monthStart = date('Y-m-01 00:00:00', strtotime('-5 months'));
$monthEnd = date('Y-m-d H:i:s');
$monthlyBorrows = $pdo->prepare("SELECT DATE_FORMAT(borrowed_at,'%Y-%m') AS m,COUNT(*) AS n
                                 FROM borrowings WHERE borrowed_at>=? AND borrowed_at<? GROUP BY m");
$monthlyBorrows->execute([$monthStart, $monthEnd]);
foreach ($monthlyBorrows as $r) if (isset($monthKeys[$r['m']])) $monthKeys[$r['m']] = (int)$r['n'];
$monthLabels = array_map(fn($month) => date('M Y', strtotime($month.'-01')), array_keys($monthKeys));
$monthValues = array_values($monthKeys);
$currentMonthBorrows = end($monthValues) ?: 0;
$previousMonthBorrows = count($monthValues) > 1 ? $monthValues[count($monthValues)-2] : 0;
$monthChange = $previousMonthBorrows > 0
    ? round((($currentMonthBorrows - $previousMonthBorrows) / $previousMonthBorrows) * 100)
    : null;
$monthChangeLabel = $monthChange === null
    ? 'No prior month'
    : (($monthChange >= 0 ? '+' : '').$monthChange.'% vs. prior month');

$topBooks = $pdo->query("SELECT b.title,COUNT(r.id) AS borrows FROM books b
                         JOIN borrowings r ON r.book_id=b.id
                         GROUP BY b.id,b.title ORDER BY borrows DESC,b.title LIMIT 5")->fetchAll();
$categories = $pdo->query("SELECT COALESCE(NULLIF(b.category,''),'Uncategorized') AS category,COUNT(r.id) AS borrows
                           FROM books b JOIN borrowings r ON r.book_id=b.id
                           GROUP BY COALESCE(NULLIF(b.category,''),'Uncategorized')
                           ORDER BY borrows DESC,category LIMIT 6")->fetchAll();
$stockStatus = [
    'Available' => $dc['available_books'],
    'Borrowed' => $dc['books_out'],
    'Reserved' => (int)$pdo->query("SELECT COUNT(*) FROM book_requests WHERE status='approved'")->fetchColumn(),
];
$stockQuery = $pdo->query("SELECT * FROM (
    SELECT b.id,b.title,b.accession_no,
      GREATEST(0,COALESCE(b.available,0)-(SELECT COUNT(*) FROM book_requests r WHERE r.book_id=b.id AND r.status='approved')) AS available
    FROM books b
) AS inventory WHERE available<=1 ORDER BY available,title LIMIT 5");
$lowStockBooks = $stockQuery->fetchAll();

$recentActivity = $pdo->query("SELECT activity_type,person_name,item_name,status,event_at,event_id FROM (
    SELECT 'Borrowed' AS activity_type,COALESCE(s.name,t.name,'Unknown borrower') AS person_name,
      b.title AS item_name,IF(r.returned_at IS NOT NULL,'Complete',IF(r.due_date<CURDATE(),'Overdue','Issued')) AS status,
      r.borrowed_at AS event_at,r.id AS event_id
      FROM borrowings r LEFT JOIN students s ON s.id=r.student_id
      LEFT JOIN teachers t ON t.id=r.teacher_id JOIN books b ON b.id=r.book_id
    UNION ALL
    SELECT 'Returned',COALESCE(s.name,t.name,'Unknown borrower'),b.title,
      IF(r.due_date IS NOT NULL AND DATE(r.returned_at)>r.due_date,'Returned late','Complete'),
      r.returned_at,r.id
      FROM borrowings r LEFT JOIN students s ON s.id=r.student_id
      LEFT JOIN teachers t ON t.id=r.teacher_id JOIN books b ON b.id=r.book_id
      WHERE r.returned_at IS NOT NULL
    UNION ALL
    SELECT 'Library visit',s.name,'Library attendance','Time-in',a.time_in,a.id
      FROM attendance a JOIN students s ON s.id=a.student_id
    UNION ALL
    SELECT 'Request submitted',s.name,b.title,'Pending',r.requested_at,r.id
      FROM book_requests r JOIN students s ON s.id=r.student_id JOIN books b ON b.id=r.book_id
      WHERE r.status='pending'
    ) AS activity ORDER BY event_at DESC,event_id DESC LIMIT 10")->fetchAll();
$recentDirectoryActivity = [
    $pdo->query("SELECT 'Student added' AS activity_type,s.name AS person_name,'Student account' AS item_name,
        'Registered' AS status,NULL AS event_at,s.id AS event_id FROM students s ORDER BY s.id DESC LIMIT 1")->fetch(),
    $pdo->query("SELECT 'Book added' AS activity_type,'Library catalog' AS person_name,b.title AS item_name,
        'Cataloged' AS status,NULL AS event_at,b.id AS event_id FROM books b ORDER BY b.id DESC LIMIT 1")->fetch(),
];
$recentActivity = array_merge($recentActivity,array_values(array_filter($recentDirectoryActivity)));

$pendingRequests = $pdo->query("SELECT r.id,s.name AS student_name,b.title,r.requested_at
    FROM book_requests r JOIN students s ON s.id=r.student_id JOIN books b ON b.id=r.book_id
    WHERE r.status='pending' ORDER BY r.requested_at DESC LIMIT 5")->fetchAll();
$activeUsers = $pdo->query("SELECT person_name,SUM(borrows) AS borrows FROM (
    SELECT 'student' AS person_type,s.id AS person_id,s.name AS person_name,COUNT(*) AS borrows
      FROM borrowings r JOIN students s ON s.id=r.student_id GROUP BY s.id,s.name
    UNION ALL
    SELECT 'teacher',t.id,t.name,COUNT(*) FROM borrowings r JOIN teachers t ON t.id=r.teacher_id GROUP BY t.id,t.name
) AS borrowers GROUP BY person_type,person_id,person_name ORDER BY borrows DESC,person_name LIMIT 5")->fetchAll();

$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM (
    SELECT GREATEST(0,COALESCE(b.available,0)-(SELECT COUNT(*) FROM book_requests r WHERE r.book_id=b.id AND r.status='approved')) AS available
    FROM books b
) AS inventory WHERE available<=1")->fetchColumn();
$resetCount = 0;
if (in_array($_SESSION['u']['role'] ?? '', ['admin','librarian'], true)) {
    $resetCount = (int)$pdo->query("SELECT COUNT(*) FROM password_reset_codes
        WHERE code_hash IS NULL AND requested_at>=DATE_SUB(NOW(),INTERVAL 1 DAY)")->fetchColumn();
}

$searchQuery = trim((string)($_GET['q'] ?? ''));
if (function_exists('mb_substr')) $searchQuery = mb_substr($searchQuery, 0, 100, 'UTF-8');
else $searchQuery = substr($searchQuery, 0, 100);
$bookMatches = $studentMatches = [];
if ($searchQuery !== '') {
    $like = '%'.$searchQuery.'%';
    $bookSearch = $pdo->prepare("SELECT id,title,accession_no FROM books
        WHERE title LIKE ? OR accession_no LIKE ? OR author LIKE ? ORDER BY title LIMIT 8");
    $bookSearch->execute([$like,$like,$like]);
    $bookMatches = $bookSearch->fetchAll();
    $studentSearch = $pdo->prepare("SELECT id,name,student_no FROM students
        WHERE name LIKE ? OR student_no LIKE ? ORDER BY name LIMIT 8");
    $studentSearch->execute([$like,$like]);
    $studentMatches = $studentSearch->fetchAll();
}

$overdue = $pdo->query("SELECT COALESCE(s.name,t.name,'Unknown borrower') AS name,b.title,r.due_date,
                        DATEDIFF(CURDATE(),r.due_date) AS late
                        FROM borrowings r
                        LEFT JOIN students s ON s.id=r.student_id
                        LEFT JOIN teachers t ON t.id=r.teacher_id
                        JOIN books b ON b.id=r.book_id
                        WHERE r.returned_at IS NULL AND r.due_date < CURDATE()
                        ORDER BY r.due_date LIMIT 10")->fetchAll();
?>

<style>
.dash{
  --muted:var(--mute); --surface:var(--card);
  --brand:var(--g); --brand-ink:var(--gd); --radius:20px;
  color:var(--ink); font-feature-settings:"tnum"; display:grid; gap:20px;
}
.dash *{box-sizing:border-box}

/* Hero */
.dash .dhero{display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; background:none; border:0; padding:0; box-shadow:none; color:inherit; min-height:0}
.dash .dhero p{margin:0; color:var(--muted); font-size:14px}
.dash .dhero-copy{display:grid;gap:3px}
.dash .dhero-copy strong{font-size:15px}
.dash .toolbar{display:flex;align-items:center;gap:10px;width:auto}
.dash .global-search{display:flex;align-items:center;gap:8px;width:min(34vw,360px);min-width:190px;height:44px;margin:0;padding:0 12px;border:1px solid var(--line);border-radius:14px;background:var(--card);box-shadow:0 4px 14px rgba(20,43,77,.05)}
.dash .global-search svg{width:18px;height:18px;flex:none;color:var(--mute)}
.dash .global-search input{width:100%;min-width:0;height:100%;margin:0;padding:0;border:0;background:transparent;box-shadow:none;font-size:13px}
.dash .global-search input:focus{outline:0}
.dash .global-search .search-submit{display:grid;place-items:center;width:28px;height:30px;margin:0;padding:0;border:0;background:transparent;color:var(--mute);box-shadow:none}
.dash .global-search .search-submit:hover{background:transparent;color:var(--g);filter:none}
.dash .icon-button{position:relative;display:grid;place-items:center;width:44px;height:44px;margin:0;padding:0;border:1px solid var(--line);border-radius:14px;background:var(--card);color:var(--brand-ink);box-shadow:0 4px 14px rgba(20,43,77,.05)}
.dash .icon-button:hover{background:var(--leaf);filter:none}
.dash .icon-button svg{width:19px;height:19px}
.dash .notification-wrap{position:relative}
.dash .notification-dot{position:absolute;top:8px;right:9px;width:8px;height:8px;border:2px solid var(--card);border-radius:50%;background:#ef4444}
.dash .notification-panel{position:absolute;z-index:10;top:52px;right:0;width:min(330px,calc(100vw - 32px));padding:16px;border:1px solid var(--line);border-radius:16px;background:var(--card);box-shadow:0 18px 48px rgba(20,43,77,.16)}
.dash .notification-panel[hidden]{display:none}
.dash .notification-panel h3{margin:0 0 10px;font-size:15px}
.dash .notification-panel a{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid var(--line);color:var(--ink);font-size:13px;font-weight:600;text-decoration:none}
.dash .notification-panel a:hover{color:var(--g)}
.dash .notification-panel b{color:var(--g)}
.dash .sidebar-toggle{font-size:0}
.dash .sidebar-toggle svg{width:19px;height:19px}
.dash .live{display:inline-flex; align-items:center; gap:8px; padding:8px 14px; border-radius:999px;
  background:var(--leaf); color:var(--brand-ink); font-weight:600; font-size:13px; border:1px solid var(--line)}
.dash .live i{width:8px; height:8px; border-radius:50%; background:var(--brand)}
@keyframes ping{70%{box-shadow:0 0 0 8px var(--leaf)}100%{box-shadow:0 0 0 0 var(--leaf)}}

/* Stat cards */
.dash .stats{display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:14px}
.dash .stat{--tone:var(--g); --tone-bg:var(--leaf); position:relative; overflow:hidden; background:var(--surface); border:1px solid var(--line);
  border-radius:var(--radius); padding:17px; display:flex; flex-direction:column; gap:12px;
  box-shadow:0 8px 24px rgba(20,43,77,.035);transition:transform .2s, box-shadow .2s, border-color .2s}
.dash .stat::after{content:""; position:absolute; inset:auto -30% -60% auto; width:160px; height:160px; border-radius:50%;
  background:var(--tone-bg); opacity:.42; filter:blur(28px); pointer-events:none}
.dash .stat:hover{transform:translateY(-3px); box-shadow:0 18px 36px -18px rgba(20,43,77,.26); border-color:var(--tone)}
.dash .ico{width:42px; height:42px; border-radius:13px; display:grid; place-items:center; background:var(--tone-bg); color:var(--tone)}
.dash .ico svg{width:21px; height:21px}
.dash .stat .lbl{font-size:13px; color:var(--muted); font-weight:600}
.dash .stat .num{font-size:34px; line-height:1; font-weight:800; letter-spacing:-.04em; margin-top:2px}
.dash .stat .hint{font-size:12px; color:var(--muted); margin-top:6px}
.dash .stat.hot{--tone:var(--red); --tone-bg:var(--redbg); border-color:var(--red)}
.dash .stats .stat:nth-child(2){--tone:#6d72db;--tone-bg:#efefff}
.dash .stats .stat:nth-child(3){--tone:#2580dc;--tone-bg:#e8f3ff}
.dash .stats .stat:nth-child(4){--tone:#109b83;--tone-bg:#e3f7f2}
.dash .stats .stat:nth-child(5){--tone:#1b9a69;--tone-bg:#e5f7ed}
.dash .stats .stat:nth-child(6){--tone:#3286d8;--tone-bg:#e8f3ff}
.dash .stats .stat:nth-child(7){--tone:#dc514c;--tone-bg:#fff0ee}
.dash .stats .stat:nth-child(8){--tone:#7861d8;--tone-bg:#f0edff}
.dash .stats .stat:nth-child(9){--tone:#138c9e;--tone-bg:#e4f7fa}
.dash .stats .stat:nth-child(10){--tone:#e29a2d;--tone-bg:#fff4df}

/* Quick actions */
.dash .actions{display:flex; flex-wrap:wrap; gap:10px}
.dash .act{display:inline-flex; align-items:center; gap:9px; padding:10px 14px; border-radius:13px; text-decoration:none;
  font-weight:700; font-size:13px; color:var(--brand-ink); background:var(--card); border:1px solid var(--line);
  transition:all .2s}
.dash .act svg{width:17px;height:17px;flex:none}
.dash .act:hover{background:var(--leaf); color:var(--brand-ink); border-color:#b8d2f6; transform:translateY(-2px)}
.dash .act.primary{background:var(--g); color:#fff; border:0; box-shadow:0 10px 24px -10px var(--g)}
.dash .act.primary:hover{filter:brightness(1.08)}
.dash .act span{opacity:.6; transition:transform .2s}
.dash .act:hover span{transform:translateX(3px); opacity:1}

/* Panels */
.dash .panel{min-width:0;background:var(--surface); border:1px solid var(--line); border-radius:var(--radius); padding:22px;box-shadow:0 8px 24px rgba(20,43,77,.035)}
.dash .analytics-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(280px,1fr);gap:16px}
.dash .analytics-grid.secondary{grid-template-columns:repeat(3,minmax(0,1fr))}
.dash .content-grid{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(280px,1fr);align-items:start;gap:16px}
.dash .chart-box{position:relative;height:290px;min-width:0}
.dash .chart-box.compact{height:245px}
.dash .chart-unavailable{display:grid;place-items:center;height:100%;margin:0;color:var(--muted);font-size:13px;text-align:center}
.dash .panel-h{display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; gap:10px; flex-wrap:wrap}
.dash .panel-h h3{margin:0; font-size:16px; font-weight:800; letter-spacing:-.02em}
.dash .panel-h p{margin:3px 0 0;color:var(--muted);font-size:12px}
.dash .badge{font-size:12px; font-weight:700; padding:5px 10px; border-radius:999px; background:var(--leaf); color:var(--brand-ink)}
.dash .badge.bad{background:#ffe4e6; color:#be123c}
.dash .summary{display:flex;align-items:center;gap:10px;color:var(--muted);font-size:12px}
.dash .summary strong{color:var(--ink);font-size:22px}
.dash .summary .positive{color:#16834f}
.dash .summary .negative{color:#c2413b}

/* Table */
.dash .tbl{width:100%; border-collapse:separate; border-spacing:0 6px}
.dash .tbl{border:0; background:transparent; border-radius:0; overflow:visible}
.dash .tbl th{background:transparent; border-bottom:0; color:var(--muted)}
.dash .tbl td{border-bottom:0}
.dash .tbl th{text-align:left; font-size:12px; text-transform:uppercase; letter-spacing:.06em; color:var(--muted); font-weight:700; padding:6px 14px}
.dash .tbl td{padding:14px; background:var(--bg); font-size:14px}
.dash .tbl td:first-child{border-radius:14px 0 0 14px; font-weight:600}
.dash .tbl td:last-child{border-radius:0 14px 14px 0}
.dash .tbl tr:hover td{background:var(--leaf)}
.dash .pill{display:inline-block; padding:4px 10px; border-radius:999px; background:#ffe4e6; color:#be123c; font-weight:700; font-size:12px}
.dash .empty{text-align:center; padding:36px 10px; color:var(--muted)}
.dash .empty b{display:block; color:var(--ink); font-size:16px; margin-bottom:4px}
.dash .empty .ok{width:52px; height:52px; margin:0 auto 12px; border-radius:50%; background:var(--leaf); color:var(--g); display:grid; place-items:center; font-size:24px}
.dash .activity-list,.dash .rank-list,.dash .request-list,.dash .stock-list{display:grid;gap:8px}
.dash .activity-item{display:grid;grid-template-columns:38px minmax(0,1fr) auto;align-items:center;gap:11px;padding:10px;border-radius:13px;background:var(--bg)}
.dash .activity-icon{display:grid;place-items:center;width:36px;height:36px;border-radius:11px;background:var(--leaf);color:var(--g)}
.dash .activity-icon svg{width:18px;height:18px}
.dash .activity-copy{min-width:0}
.dash .activity-copy strong,.dash .activity-copy span{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dash .activity-copy strong{font-size:12px}
.dash .activity-copy span,.dash .activity-time{color:var(--muted);font-size:11px}
.dash .activity-time{text-align:right}
.dash .status-chip{display:inline-flex;align-items:center;padding:4px 8px;border-radius:999px;background:var(--leaf);color:var(--brand-ink);font-size:10px;font-weight:800;white-space:nowrap}
.dash .status-chip.danger{background:var(--redbg);color:var(--red)}
.dash .rank-item,.dash .request-item,.dash .stock-item{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line)}
.dash .rank-item:last-child,.dash .request-item:last-child,.dash .stock-item:last-child{border-bottom:0}
.dash .rank-number{display:grid;place-items:center;width:30px;height:30px;flex:none;border-radius:10px;background:var(--leaf);color:var(--brand-ink);font-size:12px;font-weight:800}
.dash .rank-copy,.dash .request-copy,.dash .stock-copy{min-width:0;flex:1}
.dash .rank-copy strong,.dash .request-copy strong,.dash .stock-copy strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px}
.dash .rank-copy small,.dash .request-copy small,.dash .stock-copy small{color:var(--muted);font-size:11px}
.dash .rank-count{color:var(--brand-ink);font-size:12px;font-weight:800}
.dash .request-item a{color:inherit;text-decoration:none}
.dash .request-item a:hover strong{color:var(--g)}
.dash .panel-link{color:var(--g);font-size:12px;font-weight:800;text-decoration:none}
.dash .panel-link:hover{text-decoration:underline}
.dash .search-results{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.dash .search-results h3{margin:0 0 6px;font-size:13px}
.dash .search-results a{display:block;padding:8px 0;border-bottom:1px solid var(--line);color:var(--ink);font-size:12px;text-decoration:none}
.dash .search-results a:hover{color:var(--g)}
.dash .search-results small{display:block;color:var(--muted)}
.dash .stock-item .badge{background:var(--redbg);color:var(--red)}
.dashboard-app{transition:grid-template-columns .2s ease}
@media(min-width:801px){
  .dashboard-app.dashboard-collapsed{grid-template-columns:82px minmax(0,1fr)}
  .dashboard-app.dashboard-collapsed aside{align-items:center;padding-right:10px;padding-left:10px}
  .dashboard-app.dashboard-collapsed .brand{justify-content:center;padding:0}
  .dashboard-app.dashboard-collapsed .brand>span,
  .dashboard-app.dashboard-collapsed aside nav a .nav-label,
  .dashboard-app.dashboard-collapsed .who-info,
  .dashboard-app.dashboard-collapsed .who-actions{display:none}
  .dashboard-app.dashboard-collapsed aside nav{width:100%}
  .dashboard-app.dashboard-collapsed aside nav a{justify-content:center;padding:12px 8px}
  .dashboard-app.dashboard-collapsed aside nav a .nav-alert-dot{top:5px;right:8px;transform:none}
  .dashboard-app.dashboard-collapsed .who{display:flex;padding:7px;border:0;box-shadow:none;background:transparent}
}
@media(max-width:1100px){
  .dash .stats{grid-template-columns:repeat(4,minmax(0,1fr))}
  .dash .analytics-grid.secondary{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:800px){
  .dash .sidebar-toggle{display:none}
  .dash .analytics-grid,.dash .content-grid{grid-template-columns:minmax(0,1fr)}
  .dash .analytics-grid.secondary{grid-template-columns:repeat(2,minmax(0,1fr))}
  .dash .stats{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media(max-width:640px){
  .dash .panel{padding:16px}
  .dash .stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  .dash .analytics-grid.secondary{grid-template-columns:minmax(0,1fr)}
  .dash .toolbar{width:100%;justify-content:space-between}
  .dash .global-search{width:auto;min-width:0;flex:1}
  .dash .search-results{grid-template-columns:minmax(0,1fr)}
  .dash .chart-box{height:250px}
  .dash .chart-box.compact{height:230px}
  .dash .activity-item{grid-template-columns:34px minmax(0,1fr)}
  .dash .activity-time{grid-column:2;text-align:left}
  .dash .activity-item>.status-chip{grid-column:2;justify-self:start}
}
@media(max-width:380px){.dash .stats{grid-template-columns:minmax(0,1fr)}}
[data-theme="dark"] .dash .stats .stat:not(.hot){--tone-bg:#203149}
@media (prefers-reduced-motion:reduce){ .dash *{animation:none!important; transition:none!important} }
</style>

<div class="dash">

  <!-- Hero -->
  <div class="dhero">
    <div class="dhero-copy">
      <strong>Welcome back, <?=h($_SESSION['u']['username'] ?? 'Librarian')?>.</strong>
      <p><?= date('l, F j, Y') ?> · Here’s what’s happening across your library.</p>
      <span class="live"><i></i>System online</span>
    </div>
    <div class="toolbar">
      <button class="icon-button sidebar-toggle" id="sidebar-toggle" type="button" aria-label="Collapse sidebar" title="Collapse sidebar">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/><path d="M9 6v12"/></svg>
      </button>
      <form class="global-search" method="get" role="search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
        <input type="search" name="q" value="<?=h($searchQuery)?>" placeholder="Search books or students..." aria-label="Search books and students">
        <button class="search-submit" type="submit" aria-label="Search"><span>↵</span></button>
      </form>
      <div class="notification-wrap">
        <button class="icon-button" id="notification-toggle" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notification-panel">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
          <?php if($dc['overdue']+$lowStockCount+$dc['pending_requests']+$resetCount>0):?><span class="notification-dot"></span><?php endif;?>
        </button>
        <div class="notification-panel" id="notification-panel" hidden>
          <h3>Library alerts</h3>
          <a href="#overdue-books"><span>Overdue books</span><b><?=number_format($dc['overdue'])?></b></a>
          <a href="books.php"><span>Low-stock titles</span><b><?=number_format($lowStockCount)?></b></a>
          <?php if(in_array($_SESSION['u']['role']??'', ['admin','librarian'], true)):?>
            <a href="account.php?tab=bookings"><span>Pending requests</span><b><?=number_format($dc['pending_requests'])?></b></a>
            <a href="account.php?tab=resets"><span>Password resets</span><b><?=number_format($resetCount)?></b></a>
          <?php endif;?>
        </div>
      </div>
    </div>
  </div>

  <?php if($searchQuery!==''):?>
    <section class="panel" aria-label="Search results">
      <div class="panel-h"><div><h3>Search results for “<?=h($searchQuery)?>”</h3><p>Matches from the live books and student records.</p></div><a class="panel-link" href="index.php">Clear search</a></div>
      <div class="search-results">
        <div><h3>Books</h3>
          <?php if($bookMatches):foreach($bookMatches as $book):?>
            <a href="books.php?q=<?=urlencode($searchQuery)?>"><?=h($book['title'])?><small><?=h($book['accession_no'])?></small></a>
          <?php endforeach;else:?><small>No matching books.</small><?php endif;?>
        </div>
        <div><h3>Students</h3>
          <?php if($studentMatches):foreach($studentMatches as $student):?>
            <a href="students.php?q=<?=urlencode($searchQuery)?>"><?=h($student['name'])?><small><?=h($student['student_no'])?></small></a>
          <?php endforeach;else:?><small>No matching students.</small><?php endif;?>
        </div>
      </div>
    </section>
  <?php endif;?>

  <!-- Stats -->
  <div class="stats">
    <?php foreach ($c as $k => [$v, $ic]): ?>
      <div class="stat <?= ($k === 'Overdue Books' && $v > 0) ? 'hot' : '' ?>">
        <div class="ico"><?= $svg($ic) ?></div>
        <div>
          <div class="lbl"><?= h($k) ?></div>
          <div class="num" data-count="<?= (int)$v ?>" data-stat-key="<?=h($statKeys[$k])?>"><?=number_format($v)?></div>
          <div class="hint"><?= h($sub[$k]) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Quick actions -->
  <div class="actions">
    <a class="act primary" href="borrow.php"><?=ic('scan')?>Issue New Borrow</a>
    <a class="act" href="return.php"><?=ic('return')?>Process Book Return</a>
    <a class="act" href="attendance.php"><?=ic('clock')?>Time-In / Time-Out</a>
    <a class="act" href="books.php"><?=ic('plus')?>Add New Book</a>
    <a class="act" href="students.php"><?=ic('user-circle')?>Manage Students</a>
    <a class="act" href="history.php?type=borrow"><?=ic('history')?>View Reports</a>
  </div>

  <div class="analytics-grid">
    <section class="panel">
      <div class="panel-h"><div><h3>Weekly borrowing activity</h3><p>Borrowings and library visits over the last 7 days.</p></div><span class="badge">Last 7 days</span></div>
      <div class="chart-box"><canvas id="ch" aria-label="Chart of weekly borrowing and library visits" role="img"></canvas></div>
    </section>
    <section class="panel">
      <div class="panel-h"><div><h3>Monthly borrowing trends</h3><p>New borrow transactions by month.</p></div>
        <span class="badge"><?=h($monthChangeLabel)?></span>
      </div>
      <div class="chart-box"><canvas id="monthly-chart" aria-label="Monthly borrowing trend chart" role="img"></canvas></div>
    </section>
  </div>

  <div class="analytics-grid secondary">
    <section class="panel">
      <div class="panel-h"><div><h3>Popular categories</h3><p>Categories ranked by borrow transactions.</p></div></div>
      <div class="chart-box compact"><?php if($categories):?><canvas id="category-chart" aria-label="Most borrowed book categories" role="img"></canvas><?php else:?><p class="chart-unavailable">Category trends will appear after the first book borrowing.</p><?php endif;?></div>
    </section>
    <section class="panel">
      <div class="panel-h"><div><h3>Available vs. borrowed</h3><p>Current copy status, including reserved copies.</p></div></div>
      <div class="chart-box compact"><?php if(array_sum($stockStatus)>0):?><canvas id="stock-chart" aria-label="Available, borrowed, and reserved copies" role="img"></canvas><?php else:?><p class="chart-unavailable">Inventory totals will appear after books are added.</p><?php endif;?></div>
    </section>
    <section class="panel">
      <div class="panel-h"><div><h3>Most borrowed books</h3><p>All-time borrowing transaction totals.</p></div><a class="panel-link" href="books.php">View all</a></div>
      <?php if($topBooks):?><div class="rank-list">
        <?php foreach($topBooks as $rank=>$book):?>
          <div class="rank-item"><span class="rank-number"><?=($rank+1)?></span><div class="rank-copy"><strong><?=h($book['title'])?></strong><small>Borrowed <?=number_format((int)$book['borrows'])?> times</small></div><span class="rank-count"><?=number_format((int)$book['borrows'])?></span></div>
        <?php endforeach;?>
      </div><?php else:?><div class="empty"><b>No borrowing data yet</b>Book popularity will appear after the first transaction.</div><?php endif;?>
    </section>
  </div>

  <div class="content-grid">
    <section class="panel">
      <div class="panel-h"><div><h3>Recent activities</h3><p>Latest recorded transactions and system records.</p></div><a class="panel-link" href="history.php?type=borrow">View all</a></div>
      <?php if($recentActivity):?><div class="activity-list">
        <?php foreach($recentActivity as $activity):
          $activityIcon=['Borrowed'=>'books','Returned'=>'return','Library visit'=>'clock','Request submitted'=>'send','Student added'=>'user','Book added'=>'book'][$activity['activity_type']]??'info';
          $statusClass=in_array($activity['status'],['Overdue','Returned late'],true)?' danger':'';
        ?>
          <div class="activity-item">
            <span class="activity-icon"><?=ic($activityIcon)?></span>
            <div class="activity-copy"><strong><?=h($activity['activity_type'])?> · <?=h($activity['item_name'])?></strong><span><?=h($activity['person_name'])?></span></div>
            <span class="activity-time"><?=!empty($activity['event_at'])?h(date('M j, g:i A',strtotime($activity['event_at']))):'Date not recorded'?></span>
            <span class="status-chip<?=$statusClass?>"><?=h($activity['status'])?></span>
          </div>
        <?php endforeach;?>
      </div><?php else:?><div class="empty"><b>No activity yet</b>New transactions will appear here.</div><?php endif;?>
    </section>

    <div class="dash">
      <section class="panel">
        <div class="panel-h"><div><h3>Pending book requests</h3><p>Requests waiting for staff review.</p></div>
          <?php if(in_array($_SESSION['u']['role']??'', ['admin','librarian'], true)):?><a class="panel-link" href="account.php?tab=bookings">View all</a><?php endif;?>
        </div>
        <?php if($pendingRequests):?><div class="request-list">
          <?php foreach($pendingRequests as $request):?>
            <div class="request-item"><span class="activity-icon"><?=ic('send')?></span><div class="request-copy"><strong><?=h($request['title'])?></strong><small><?=h($request['student_name'])?> · <?=h(date('M j',strtotime($request['requested_at'])))?></small></div></div>
          <?php endforeach;?>
        </div><?php else:?><div class="empty"><b>No pending requests</b>All requests are up to date.</div><?php endif;?>
      </section>

      <section class="panel">
        <div class="panel-h"><div><h3>Low-stock alerts</h3><p>Titles with one or fewer available copies.</p></div><span class="badge<?=$lowStockCount?' bad':''?>"><?=number_format($lowStockCount)?></span></div>
        <?php if($lowStockBooks):?><div class="stock-list">
          <?php foreach($lowStockBooks as $book):?>
            <div class="stock-item"><div class="stock-copy"><strong><?=h($book['title'])?></strong><small><?=h($book['accession_no'])?></small></div><span class="badge"><?=number_format((int)$book['available'])?> left</span></div>
          <?php endforeach;?>
        </div><?php else:?><div class="empty"><b>Inventory looks good</b>No titles are running low.</div><?php endif;?>
      </section>

      <section class="panel">
        <div class="panel-h"><div><h3>Most active users</h3><p>Ranked by recorded borrowing activity.</p></div></div>
        <?php if($activeUsers):?><div class="rank-list">
          <?php foreach($activeUsers as $rank=>$person):?>
            <div class="rank-item"><span class="rank-number"><?=($rank+1)?></span><div class="rank-copy"><strong><?=h($person['person_name'])?></strong><small>Borrow transactions</small></div><span class="rank-count"><?=number_format((int)$person['borrows'])?></span></div>
          <?php endforeach;?>
        </div><?php else:?><div class="empty"><b>No activity yet</b>User activity will appear here.</div><?php endif;?>
      </section>
    </div>
  </div>

  <!-- Overdue -->
  <div class="panel" id="overdue-books">
    <div class="panel-h">
      <div><h3>Overdue books</h3><p>Open loans past their due date.</p></div>
      <span class="badge <?= $overdue ? 'bad' : '' ?>"><?= count($overdue) ?> <?= count($overdue) === 1 ? 'item' : 'items' ?></span>
    </div>

    <?php if (!$overdue): ?>
      <div class="empty">
        <div class="ok">✓</div>
        <b>All clear!</b>
        No books are overdue today.
      </div>
    <?php else: ?>
      <table class="tbl">
        <thead><tr><th>Borrower</th><th>Book</th><th>Due</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($overdue as $r): ?>
            <tr>
              <td><?= h($r['name']) ?></td>
              <td><?= h($r['title']) ?></td>
              <td><?= h(date('M j, Y', strtotime($r['due_date']))) ?></td>
              <td><span class="pill"><?= (int)$r['late'] ?> day<?= $r['late'] == 1 ? '' : 's' ?> late</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php
$chartScript = '
<script>
(function(){
  document.querySelectorAll("[data-count]").forEach(function(el){
    var end = Number(el.dataset.count), t0 = performance.now(), dur = 700;
    if(!end || document.visibilityState === "hidden") return;
    (function tick(t){
      var p = Math.min((t - t0) / dur, 1), e = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(end * e).toLocaleString();
      if(p < 1) requestAnimationFrame(tick);
    })(t0);
  });

  function initializeCharts(){
    if(typeof Chart === "undefined")throw new Error("Chart.js did not initialize.");
    var chartTextScale = parseFloat(getComputedStyle(document.documentElement).getPropertyValue("--text-scale")) || 1;
    var rootStyle=getComputedStyle(document.documentElement);
    var accent=rootStyle.getPropertyValue("--g").trim();
    var chartColors=[accent,"#5aa5f6","#7b70df","#16a085","#f0a43c","#df6472"];
    var chartInstances=[];
    Chart.defaults.font.family=getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size=12*chartTextScale;
    Chart.defaults.color=rootStyle.getPropertyValue("--mute").trim();
    var commonPlugins={legend:{position:"top",align:"end",labels:{usePointStyle:true,pointStyle:"circle",boxWidth:8,padding:14,font:{weight:"600"}}},
      tooltip:{padding:12,cornerRadius:10,boxPadding:5}};
    var commonOptions={responsive:true,maintainAspectRatio:false,interaction:{mode:"index",intersect:false},
      plugins:commonPlugins,animation:window.matchMedia("(prefers-reduced-motion: reduce)").matches?false:{duration:650}};
    function addChart(id,type,data,options){
      var canvas=document.getElementById(id);
      if(!canvas)return;
      chartInstances.push(new Chart(canvas.getContext("2d"),{type:type,data:data,options:options}));
    }
    addChart("ch","bar",{
      labels: ' . json_encode($labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ',
      datasets:[
        {label:"Borrowed",data:' . json_encode(array_column($days,0)) . ',backgroundColor:accent,borderRadius:8,borderSkipped:false,maxBarThickness:30},
        {label:"Library visits",data:' . json_encode(array_column($days,1)) . ',backgroundColor:"#8cbaf2",borderRadius:8,borderSkipped:false,maxBarThickness:30}
      ]
    },Object.assign({},commonOptions,{scales:{x:{grid:{display:false},border:{display:false},ticks:{font:{weight:"600"}}},
      y:{beginAtZero:true,border:{display:false},grid:{color:"#e8eef6"},ticks:{precision:0,stepSize:1}}}}));
    addChart("monthly-chart","line",{
      labels:' . json_encode($monthLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ',
      datasets:[{label:"Borrowings",data:' . json_encode($monthValues) . ',borderColor:accent,backgroundColor:"rgba(40,118,229,.12)",
        pointBackgroundColor:accent,pointBorderColor:"#fff",pointBorderWidth:2,pointRadius:4,tension:.35,fill:true}]
    },Object.assign({},commonOptions,{plugins:Object.assign({},commonPlugins,{legend:{display:false}}),
      scales:{x:{grid:{display:false},border:{display:false}},y:{beginAtZero:true,border:{display:false},grid:{color:"#e8eef6"},ticks:{precision:0}}}}));
    addChart("category-chart","bar",{
      labels:' . json_encode(array_column($categories,"category"), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ',
      datasets:[{label:"Borrowings",data:' . json_encode(array_map('intval',array_column($categories,"borrows"))) . ',
        backgroundColor:chartColors,borderRadius:7,borderSkipped:false,maxBarThickness:22}]
    },Object.assign({},commonOptions,{indexAxis:"y",plugins:Object.assign({},commonPlugins,{legend:{display:false}}),
      scales:{x:{beginAtZero:true,grid:{color:"#e8eef6"},border:{display:false},ticks:{precision:0}},
        y:{grid:{display:false},border:{display:false}}}}));
    addChart("stock-chart","doughnut",{
      labels:["Available","Borrowed","Reserved"],
      datasets:[{data:' . json_encode(array_values($stockStatus)) . ',backgroundColor:[accent,"#f0a43c","#a7bce0"],
        borderColor:getComputedStyle(document.documentElement).getPropertyValue("--card").trim(),borderWidth:4,hoverOffset:5}]
    },Object.assign({},commonOptions,{cutout:"68%",plugins:Object.assign({},commonPlugins,{legend:{position:"bottom",align:"center"}})}));

    function paintCharts(){
      var dark=document.documentElement.dataset.theme==="dark";
      var ink=getComputedStyle(document.documentElement).getPropertyValue("--ink").trim();
      var mute=getComputedStyle(document.documentElement).getPropertyValue("--mute").trim();
      Chart.defaults.color=mute;
      chartInstances.forEach(function(chart){
        chart.options.plugins.tooltip.backgroundColor=dark?"#0b1220":"#142b4d";
        chart.options.plugins.tooltip.titleColor="#fff";
        chart.options.plugins.tooltip.bodyColor="#fff";
        if(chart.options.plugins.legend&&chart.options.plugins.legend.labels)chart.options.plugins.legend.labels.color=ink;
        if(chart.options.scales){
          Object.keys(chart.options.scales).forEach(function(key){
            var scale=chart.options.scales[key];
            if(scale.ticks)scale.ticks.color=mute;
            if(scale.grid&&scale.grid.display!==false)scale.grid.color=dark?"#2d3b50":"#e8eef6";
          });
        }
        chart.update("none");
      });
    }
    paintCharts();
    new MutationObserver(paintCharts).observe(document.documentElement,{attributes:true,attributeFilter:["data-theme"]});
  }

  function showChartUnavailable(error){
    console.error("Chart.js could not be loaded; analytics charts are unavailable.",error);
    document.querySelectorAll(".chart-box canvas").forEach(function(canvas){
      var message=document.createElement("p");
      message.className="chart-unavailable";
      message.textContent="Charts are unavailable. Check your internet connection and reload.";
      canvas.replaceWith(message);
    });
  }
  function loadCharts(){
    loadExternalScript("https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js","Chart","Chart.js could not be loaded.")
      .then(initializeCharts)
      .catch(showChartUnavailable);
  }
  var chartAnchor=document.querySelector(".chart-box");
  if(chartAnchor&&"IntersectionObserver" in window){
    var chartObserver=new IntersectionObserver(function(entries){
      if(entries.some(function(entry){return entry.isIntersecting;})){
        chartObserver.disconnect();
        loadCharts();
      }
    },{rootMargin:"300px"});
    chartObserver.observe(chartAnchor);
  }else loadCharts();

  var app=document.querySelector(".app");
  var sidebarToggle=document.getElementById("sidebar-toggle");
  if(app&&sidebarToggle){
    app.classList.add("dashboard-app");
    try{app.classList.toggle("dashboard-collapsed",localStorage.getItem("rhsti-dashboard-sidebar")==="collapsed");}
    catch(error){console.error("Could not load sidebar preference:",error);}
    function syncSidebarButton(){
      var collapsed=app.classList.contains("dashboard-collapsed");
      sidebarToggle.setAttribute("aria-expanded",collapsed?"false":"true");
      sidebarToggle.setAttribute("aria-label",collapsed?"Expand sidebar":"Collapse sidebar");
      sidebarToggle.title=collapsed?"Expand sidebar":"Collapse sidebar";
    }
    syncSidebarButton();
    sidebarToggle.addEventListener("click",function(){
      var collapsed=app.classList.toggle("dashboard-collapsed");
      try{localStorage.setItem("rhsti-dashboard-sidebar",collapsed?"collapsed":"expanded");}
      catch(error){console.error("Could not save sidebar preference:",error);}
      syncSidebarButton();
    });
  }

  var notificationToggle=document.getElementById("notification-toggle");
  var notificationPanel=document.getElementById("notification-panel");
  if(notificationToggle&&notificationPanel){
    function setNotificationsOpen(open){
      notificationPanel.hidden=!open;
      notificationToggle.setAttribute("aria-expanded",open?"true":"false");
    }
    notificationToggle.addEventListener("click",function(event){
      event.stopPropagation();
      setNotificationsOpen(notificationPanel.hidden);
    });
    notificationPanel.addEventListener("click",function(event){event.stopPropagation();});
    document.addEventListener("click",function(){setNotificationsOpen(false);});
    document.addEventListener("keydown",function(event){if(event.key==="Escape")setNotificationsOpen(false);});
  }

  var refreshPending = false;
  function checkForDashboardUpdates(){
    if(refreshPending || document.visibilityState === "hidden") return;
    fetch("index.php?stats=1", {cache:"no-store", credentials:"same-origin"})
      .then(function(response){
        if(!response.ok) throw new Error("Dashboard refresh check failed.");
        return response.json();
      })
      .then(function(latest){
        var changed = Array.from(document.querySelectorAll("[data-stat-key]")).some(function(el){
          return Number(el.dataset.count) !== Number(latest[el.dataset.statKey]);
        });
        if(changed){refreshPending=true;location.reload();}
      })
      .catch(function(error){console.error(error);});
  }
  window.addEventListener("pageshow", checkForDashboardUpdates);
  window.setInterval(checkForDashboardUpdates, 60000);
})();
</script>';

foot($chartScript);
?>