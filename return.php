<?php require 'config.php';require 'Ui2026.PHP';auth();ensure_teacher_schema($pdo);
$returnLimit=(($_GET['download']??'')==='history')?'':' LIMIT 200';
$rows=$pdo->query("SELECT COALESCE(s.student_no,t.teacher_no) AS borrower_no,
  COALESCE(s.name,t.name) AS borrower_name,CASE WHEN r.teacher_id IS NULL THEN 'Student' ELSE 'Teacher' END AS borrower_type,
  b.title,r.borrowed_at,r.due_date,r.returned_at
  FROM borrowings r LEFT JOIN students s ON s.id=r.student_id
  LEFT JOIN teachers t ON t.id=r.teacher_id JOIN books b ON b.id=r.book_id
  WHERE r.returned_at IS NOT NULL ORDER BY r.returned_at DESC,r.id DESC".$returnLimit)->fetchAll();
if (($_GET['download'] ?? '') === 'history') {
  require_once 'export_helper.php';
  $exportRows=[];
  foreach($rows as $r){
    $late=!empty($r['due_date'])&&strtotime(substr($r['returned_at'],0,10))>strtotime($r['due_date']);
    $exportRows[]=[
      $r['borrower_no'],$r['borrower_name'].' ('.$r['borrower_type'].')',$r['title'],
      'Borrowed: '.date('M j, Y · h:i A',strtotime($r['borrowed_at'])),
      $r['due_date']?'Due: '.date('M j, Y',strtotime($r['due_date'])):'',
      'Returned: '.date('M j, Y · h:i A',strtotime($r['returned_at'])),$late?'Late':'On time'
    ];
  }
  export_excel_download('Return_History',
    ['Borrower ID','Borrower','Book','Borrowed','Due','Returned','Status'],$exportRows);
}
head('Return Books (QR Scan)');ui_css();?>
<style>
.pg .history-heading{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.pg .history-heading .ph{margin:0}
.pg .history-heading .badge{margin-left:auto}
.pg .print-heading{display:none}
@media print{
  .pg>.noprint{display:none!important}
  .pg .print-history{display:block!important;overflow:visible!important;border:0!important;padding:0!important;break-inside:auto!important}
  .pg .print-history .ph{display:none!important}
  .pg .print-history .tw{overflow:visible!important;margin:0;padding:0}
  .pg .print-history table{width:100%;min-width:0;font-size:10px;border-collapse:collapse;border-spacing:0}
  .pg .print-history th,.pg .print-history td{padding:6px;border:1px solid #999}
  .pg .print-history th{background:#eee!important;color:#111!important}
  .pg .print-history .pill{background:transparent!important;color:#111!important;padding:0}
  .pg .print-history tr{break-inside:avoid}
  .pg .print-heading{display:block!important;margin:0 0 14px}
  .pg .print-heading h2{margin:0;font-size:20px}
}
</style>
<div class="pg">

<div class="card scan noprint">
  <div class="ph"><span class="pico"><?=ic('return')?></span><div><h3>Return a book</h3><p>Run <b>scan-bridge.py</b>; opening this page switches the ESP32 to <b>return</b> mode by itself (3 long blinks). Scan the borrower’s student/teacher QR first, then the book QR with the GM65. Keep this page open for results.</p></div></div>
  <div class="steps">
    <span class="step on" id="s1"><i>1</i>Scan student QR or teacher pass</span>
    <span class="step" id="s2"><i>2</i>Scan each book QR being returned</span>
  </div>
  <div class="scanwrap"><?=ic('scan')?><input id="scan" class="big" placeholder="Manual fallback: scan book QR here..." autocomplete="off" autofocus></div>
  <p id="tx-live" class="tx-live" role="status" aria-live="polite">Connecting to the scanner feed...</p>
</div>

<div class="card noprint" id="who"><div class="whocard"><div class="av off">?</div><div><div class="nm">No one identified yet.</div><div class="sub">Scan a student QR or teacher pass to begin.</div></div></div></div>

<div id="log" class="noprint"></div>
<div class="card print-history">
  <div class="history-heading">
    <div class="ph"><span class="pico"><?=ic('history')?></span><div><h3>Return History</h3><p>All returned books.</p></div></div>
    <span class="badge" id="history-count"><?=count($rows)?> record<?=count($rows)==1?'':'s'?></span>
    <a class="btn ghost noprint" href="history.php?type=return"><?=ic('history')?>All Return History</a>
    <a class="btn ghost noprint" href="?download=history"><?=ic('download')?>Download History (Excel)</a>
  </div>
  <div class="print-heading">
    <h2>Return History</h2>
    <div>Printed <?=h(date('M j, Y · h:i A'))?></div>
  </div>
  <div class="tw">
  <table>
    <tr><th>Borrower ID</th><th>Borrower</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th></tr>
    <tbody id="history-rows">
    <?php foreach($rows as $r):
      $late=!empty($r['due_date'])&&strtotime(substr($r['returned_at'],0,10))>strtotime($r['due_date']);?>
      <tr>
        <td><?=h($r['borrower_no'])?></td>
        <td><?=h($r['borrower_name'])?> <small class="muted">(<?=h($r['borrower_type'])?>)</small></td>
        <td><?=h($r['title'])?></td>
        <td class="muted"><?=h(date('M j, Y',strtotime($r['borrowed_at'])))?></td>
        <td class="muted"><?= $r['due_date']?h(date('M j, Y',strtotime($r['due_date']))):'—' ?></td>
        <td><?=h(date('M j, Y · h:i A',strtotime($r['returned_at'])))?></td>
        <td><span class="pill <?=$late?'late':'ok'?>"><?=$late?'Late':'On time'?></span></td>
      </tr>
    <?php endforeach;?>
    <?php if(!$rows):?><tr><td colspan="7" class="muted" style="text-align:center;padding:28px">No returns recorded yet.</td></tr><?php endif;?>
    </tbody>
  </table>
  </div>
</div>

</div>
<?php foot('<script src="scan-sound.js" defer></script><script src="scan-mode.js" data-mode="return" defer></script><script src="scan-tx.js" data-mode="return" defer></script><script>
async function handle(v){
 ScanTx.unlock();
 const r=await api("return",{code:v});
 flash(r.ok,r.ok?"QR SCAN COMPLETE — "+r.msg:r.msg);
 if(!r.ok){ScanTx.sound("error");return;}
 ScanTx.sound("ok");
 ScanTx.popup({kind:"ok",title:"Book returned",message:"Return recorded successfully.",name:r.profile&&r.profile.name,id:r.profile&&r.profile.student_no,photo:(r.profile&&r.profile.photo)||"",detail:r.title});
 setTimeout(()=>location.reload(),2600);
}
bindScanner(scan,handle);</script>');