<?php
require 'config.php';
require 'Ui2026.PHP';
auth(['admin','librarian']);
$email_ensure = email_ensure_schema($pdo);
$message = '';
$ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_token_valid($_POST['csrf_token'] ?? null)) {
        $message = 'Session expired. Refresh and try again.';
    } else {
        $recipient = trim((string)($_POST['email'] ?? ''));
        if (!filter_var($recipient,FILTER_VALIDATE_EMAIL)) {
            $message = 'Enter a valid email address.';
        } else {
            $result = email_send($pdo,$recipient,'ESMARTLIB Test Recipient',
                'ESMARTLIB - Test Email',
                '<h2>ESMARTLIB email test successful</h2><p>Your Brevo SMTP connection is working.</p>',
                'smtp_test','manual',null);
            $ok = !empty($result['ok']);
            $message = $ok ? 'Test email accepted by Brevo. Check the recipient inbox and Spam folder.' :
                ($result['error'] ?? 'Test email failed. Check the SMTP configuration and PHP error log.');
        }
    }
}
head('Test Email'); ui_css();
?>
<div class="pg"><div class="card">
  <div class="ph"><span class="pico"><?=ic('mail')?></span><div><h3>Test Brevo Email</h3><p>Send a test message to verify your SMTP configuration.</p></div></div>
  <?php if($message!==''): ?><div class="note <?=$ok?'':'bad'?>"><?=h($message)?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>">
    <label>Recipient email address
      <input type="email" name="email" maxlength="254" placeholder="yourname@gmail.com" required>
    </label>
    <button type="submit">Send test email</button>
  </form>
  <p class="help">This page is available to librarians only. Do not enter your SMTP key here.</p>
  <p><a href="email_logs.php">View email sending logs</a></p>
</div></div>
<?php foot(''); ?>
