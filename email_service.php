    <?php
    /** Brevo SMTP email helper for ESMARTLIB. Credentials stay server-side. */

    if (!function_exists('email_config')) {
        function email_config(): array {
            $defaults = [
                'enabled' => true,
                'host' => 'smtp-relay.brevo.com',
                'port' => 587,
                'username' => '',
                'password' => '',
                'from_email' => '',
                'from_name' => 'ESMARTLIB Library',
            ];
            $file = __DIR__ . '/email_config.php';
            if (is_file($file)) {
                $custom = require $file;
                if (is_array($custom)) $defaults = array_merge($defaults, $custom);
            }
            return $defaults;
        }
    }

    if (!function_exists('email_ensure_schema')) {
        function email_ensure_schema(PDO $pdo): void {
            static $done = false;
            if ($done) return;
            try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS email_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                recipient_type ENUM('student','teacher','manual') NOT NULL DEFAULT 'manual',
                recipient_id INT DEFAULT NULL,
                recipient_email VARCHAR(254) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                email_type VARCHAR(40) NOT NULL,
                success TINYINT(1) NOT NULL DEFAULT 0,
                response_text TEXT DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY k_email_created(created_at),
                KEY k_email_recipient(recipient_type,recipient_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS email_reminder_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                borrowing_id INT NOT NULL,
                reminder_type ENUM('due_tomorrow','due_today','overdue') NOT NULL,
                reminder_date DATE NOT NULL,
                email_log_id BIGINT UNSIGNED DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_loan_email_reminder(borrowing_id,reminder_type,reminder_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            } catch (Throwable $e) {
                error_log('Email log schema setup failed: '.$e->getMessage());
            }
            $done = true;
        }
    }

    if (!function_exists('email_log')) {
        function email_log(PDO $pdo, string $type, ?int $id, string $recipient, string $subject, string $emailType, bool $success, string $response = ''): int {
            try {
                email_ensure_schema($pdo);
                $q = $pdo->prepare("INSERT INTO email_logs
                    (recipient_type,recipient_id,recipient_email,subject,email_type,success,response_text)
                    VALUES(?,?,?,?,?,?,?)");
                $q->execute([$type,$id,$recipient,$subject,$emailType,$success?1:0,substr($response,0,6000)]);
                return (int)$pdo->lastInsertId();
            } catch (Throwable $e) {
                error_log('Email log failed: '.$e->getMessage());
                return 0;
            }
        }
    }

    if (!function_exists('email_send')) {
        function email_send(PDO $pdo, string $recipient, string $recipientName, string $subject, string $html, string $emailType='notification', string $recipientType='manual', ?int $recipientId=null): array {
            email_ensure_schema($pdo);
            $recipient = trim($recipient);
            if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                email_log($pdo,$recipientType,$recipientId,$recipient ?: '(missing email)',$subject,$emailType,false,'Recipient email is missing or invalid.');
                return ['ok'=>false,'error'=>'Recipient email is missing or invalid.'];
            }

            $cfg = email_config();
            if (empty($cfg['enabled']) || !$cfg['username'] || !$cfg['password'] || !$cfg['from_email']) {
                email_log($pdo,$recipientType,$recipientId,$recipient,$subject,$emailType,false,'Brevo SMTP is disabled or credentials are incomplete.');
                return ['ok'=>false,'error'=>'Brevo SMTP is not configured. Add verified sender details and SMTP credentials in email_config.php.'];
            }

            $autoload = __DIR__ . '/vendor/autoload.php';
            if (!is_file($autoload)) {
                email_log($pdo,$recipientType,$recipientId,$recipient,$subject,$emailType,false,'PHPMailer is not installed. Run composer require phpmailer/phpmailer.');
                return ['ok'=>false,'error'=>'PHPMailer is not installed. Run composer require phpmailer/phpmailer.'];
            }
            require_once $autoload;

            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = (string)$cfg['host'];
                $mail->SMTPAuth = true;
                $mail->Username = (string)$cfg['username'];
                $mail->Password = (string)$cfg['password'];
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = (int)$cfg['port'];
                $mail->CharSet = 'UTF-8';
                $mail->setFrom((string)$cfg['from_email'], (string)$cfg['from_name']);
                $mail->addAddress($recipient, $recipientName);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $html;
                $mail->AltBody = trim(strip_tags(str_replace(['</p>','<br>','<br/>','<br />'], "\n", $html)));
                $mail->send();
                $logId = email_log($pdo,$recipientType,$recipientId,$recipient,$subject,$emailType,true,'Accepted by Brevo SMTP.');
                return ['ok'=>true,'log_id'=>$logId];
            } catch (Throwable $e) {
                error_log('Brevo email send failed: '.$mail->ErrorInfo);
                email_log($pdo,$recipientType,$recipientId,$recipient,$subject,$emailType,false,$mail->ErrorInfo ?: $e->getMessage());
                return ['ok'=>false,'error'=>'Email could not be sent. Check SMTP settings and server logs.'];
            }
        }
    }

    if (!function_exists('email_send_person')) {
        function email_send_person(PDO $pdo, string $type, int $id, string $subject, string $html, string $emailType='notification'): array {
            if (!in_array($type,['student','teacher'],true)) return ['ok'=>false,'error'=>'Invalid recipient type.'];
            $role = $type;
            $q = $pdo->prepare("SELECT u.email, COALESCE(s.name,t.name) AS full_name
                FROM users u
                LEFT JOIN students s ON s.id=u.student_id
                LEFT JOIN teachers t ON t.id=u.teacher_id
                WHERE u.role=? AND ".($type==='student'?'u.student_id':'u.teacher_id')."=? LIMIT 1");
            $q->execute([$role,$id]);
            $person = $q->fetch(PDO::FETCH_ASSOC);
            if (!$person || empty($person['email'])) {
                email_log($pdo,$type,$id,'(no email on account)',$subject,$emailType,false,'No email address is saved in the user account.');
                return ['ok'=>false,'error'=>'No email address is saved in this account. Ask the user to add an email in their profile.'];
            }
            return email_send($pdo,(string)$person['email'],(string)($person['full_name']??''),$subject,$html,$emailType,$type,$id);
        }
    }

    /** Render one of the six branded ESMARTLIB templates and send it via existing Brevo SMTP. */
    if (!function_exists('email_send_template')) {
        function email_send_template(PDO $pdo, string $recipient, string $recipientName, string $templateType, array $data = [], string $emailType = 'notification', string $recipientType = 'manual', ?int $recipientId = null): array {
            require_once __DIR__ . '/email_templates/email_templates.php';
            $data['name'] = $data['name'] ?? $recipientName;
            $rendered = esl_email_template($templateType, $data);
            return email_send($pdo, $recipient, $recipientName, $rendered['subject'], $rendered['html'], $emailType, $recipientType, $recipientId);
        }
    }

    /** Look up a student's/teacher's saved email and send one branded template. */
    if (!function_exists('email_send_person_template')) {
        function email_send_person_template(PDO $pdo, string $type, int $id, string $templateType, array $data = [], string $emailType = 'notification'): array {
            if (!in_array($type, ['student', 'teacher'], true)) return ['ok' => false, 'error' => 'Invalid recipient type.'];
            $sql = "SELECT u.email, COALESCE(s.name,t.name) AS full_name
                FROM users u
                LEFT JOIN students s ON s.id=u.student_id
                LEFT JOIN teachers t ON t.id=u.teacher_id
                WHERE u.role=? AND " . ($type === 'student' ? 'u.student_id' : 'u.teacher_id') . "=? LIMIT 1";
            $q = $pdo->prepare($sql);
            $q->execute([$type, $id]);
            $person = $q->fetch(PDO::FETCH_ASSOC);
            if (!$person || empty($person['email'])) {
                email_log($pdo, $type, $id, '(no email on account)', $templateType, $emailType, false, 'No email address is saved in the user account.');
                return ['ok' => false, 'error' => 'No email address is saved in this account.'];
            }
            $name = (string)($person['full_name'] ?? '');
            $data['name'] = $data['name'] ?? $name;
            return email_send_template($pdo, (string)$person['email'], $name, $templateType, $data, $emailType, $type, $id);
        }
    }
