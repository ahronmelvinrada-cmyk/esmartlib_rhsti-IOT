<?php
require 'config.php';
require 'Ui2026.PHP';
auth(['admin','librarian']);
email_ensure_schema($pdo);
$rows = $pdo->query("SELECT * FROM email_logs ORDER BY id DESC LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);
head('Email Logs'); ui_css();
?>
<div class="pg">
  <div class="card">
    <div class="ph"><span class="pico"><?=ic('mail')?></span><div><h3>Email sending history</h3><p>Latest 300 email attempts from ESMARTLIB.</p></div><span class="badge"><?=count($rows)?> records</span></div>
    <div class="tw"><table>
      <tr><th>Date</th><th>Recipient</th><th>Email</th><th>Type</th><th>Subject</th><th>Status</th></tr>
      <?php foreach($rows as $r): ?>
      <tr>
        <td><?=h(date('M j, Y h:i A',strtotime($r['created_at'])))?></td>
        <td><?=h(ucfirst($r['recipient_type']))?> #<?=h($r['recipient_id']??'—')?></td>
        <td><?=h($r['recipient_email'])?></td>
        <td><?=h($r['email_type'])?></td>
        <td><?=h($r['subject'])?></td>
        <td><span class="pill <?=$r['success']?'ok':'late'?>"><?= $r['success']?'Accepted':'Failed' ?></span></td>
      </tr>
      <?php endforeach; ?>
      <?php if(!$rows): ?><tr><td colspan="6">No email records yet.</td></tr><?php endif; ?>
    </table></div>
  </div>
</div>
<?php foot(''); ?>
