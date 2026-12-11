SETUP (XAMPP)
1. Copy this folder to C:\xampp\htdocs\esmartlib (rename if you like).
2. Start Apache + MySQL. In phpMyAdmin, create/select the `database` database and import database.sql.
3. The local XAMPP defaults are host `localhost`, database `database`, user `root`, and no password. For InfinityFree, copy `hosting-config.example.php` to `hosting-config.php`, enter the exact MySQL hostname, database name, username, and password from the hosting control panel, then upload `hosting-config.php` to the same `htdocs` folder as `config.php`. Do not share or commit this file. For an existing hosted database, back it up and import the applicable schema-only migration using hosting phpMyAdmin; do not import the local database.sql dump if it contains local account or student records. Environment variables `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` are also supported.
4. Open http://localhost/esmartlib/ to view the Home page. Use the language selector to switch between Filipino and English. Students can register there; teachers and library staff should sign in with credentials provided by the library administrator.
5. Add students/books, print QR codes, then use Borrow / Return / Attendance pages.
QR formats: students "STU:<student_no>", books "BK:<accession_no>".
USB barcode/QR scanners work as keyboards: keep the scan box focused. Phone/laptop camera also supported (camera needs localhost or HTTPS).
QR libraries load from CDN (internet needed on first use).

GM65 + ESP32 SCANNER
====================
- Use esp32_gm65_scan.ino with GM65 TX -> ESP32 GPIO 16 (RX) and GM65 RX -> ESP32 GPIO 17 (TX), plus a shared ground. The scanner UART is 9600 baud.
- USB version (no Wi-Fi): upload esp32_gm65_scan.ino, connect the ESP32 to the PC with a USB DATA cable, and run `python ` (needs `pip install pyserial`). Close the Arduino Serial Monitor first; only one program can use the COM port.
- The shared device key lives in `scan-device-key.php` (32+ characters, not committed).  reads it automatically, and api/scan.php uses it when Apache has no `ESMARTLIB_SCAN_DEVICE_KEY` of 32+ characters.
- Flow: GM65 -> ESP32 -> USB serial -> scan-bridge.py -> http://127.0.0.1/esmartlib_rhsti/api/scan.php -> scan_events table -> scan-feedback.js on attendance.php, and api/scan_feed.php + scan-tx.js on borrow.php/return.php (borrower card, popup, sound, history row). Sounds are generated in the browser by scan-sound.js; click once anywhere on the page after opening it, because browsers block sound until then. The mode follows the page: opening attendance.php, borrow.php or return.php makes the page tell api/scan_mode.php, and scan-bridge.py (checks every second) sends MODE:<x> to the ESP32 (1 long blink = attendance, 2 = borrow, 3 = return). Clicking back into an already-open page does not reset the ID held by the ESP32. The BOOT button or `mode borrow` in the bridge console still work as a manual override until the next page is opened. Borrow and return need the student/teacher QR first, then the book QR. Keep the matching librarian page open on the PC that runs XAMPP.
- Website login still requires a username and password.

BRIDGE TROUBLESHOOTING
- On start the bridge prints "[OK] Server reachable..." and "[OK] Auto-mode ready (...)". A "[!]" line says what is wrong (HTTP code, "not JSON", cannot reach). Scanning keeps working even if auto-mode does not.
- Turn auto-mode off (BOOT button / console only):  Windows cmd: set ESMARTLIB_AUTOMODE=0   PowerShell: $env:ESMARTLIB_AUTOMODE=0   then run scan-bridge.py again.
- Auto-mode needs api/scan_mode.php, api/scan_feed.php, scan-mode.js, scan-tx.js and scan-sound.js uploaded, and a signed-in browser page.
- If something still fails, copy the first 15 lines of the bridge console and the lines starting with [HTTP, [MODE] or [ERROR].

PASSWORD RECOVERY
- Users can submit a reset request from the Forgot password link on the sign-in page; no Gmail or outgoing mail setup is required.
- An administrator signs in and opens Account & Requests > Password resets, confirms the user's identity, then generates a six-digit code. Give the code directly to that user; it is displayed once and expires after 10 minutes.
- The user enters the code and chooses a new password on the Forgot password page. Codes expire after 10 minutes and are invalidated after five incorrect attempts.

ONLINE BOOK BOOKINGS
- Students can request currently unreserved books from My Dashboard and include a message to the admin. Check request status and admin replies in the same section.
- Admins can open Account & Requests > Book requests, reply, and approve or decline each request. Approved bookings hold a copy until the student borrows it using the usual student/book QR scanning workflow; the student can also cancel to release the hold.
- Existing databases are updated automatically when a student dashboard, Books page, or Book requests page is opened.

ACCOUNT AND CHAT
- Admins can manage their account, system settings, reset-code requests, and book requests in the tabs on the Account & Requests page. The old Settings, Password resets, and Book requests links redirect to the matching tab.
- Use Chat > New chat to search by student name, student ID, or username and start private conversations with another active student, librarian, or admin. New messages are checked while the chat panel is open.
- Admins see a red dot on Account & Requests when reset-code or book requests are waiting. The chat button also indicates unread messages.
- For InfinityFree updates, upload config.php and messages.php beside student.php, and upload assets/messenger.js into the existing assets folder. Do not overwrite hosting-config.php unless intentionally updating database credentials.
- Existing databases try to create the private-chat tables automatically when an authenticated page is opened. If the hosting database user cannot create tables, import migration_chat.sql into that database using phpMyAdmin.

INSTALLABLE APP
- On Android Chrome, use the browser menu and choose "Install app" or "Add to Home screen" when available.
- On iPhone/iPad, open the site in Safari, tap Share, then "Add to Home Screen".

STUDENT DASHBOARD
- Students who register on login.php create their own password and sign in with their Student ID and that password.
- Students added by library staff can sign in with their Student ID as the initial password.
- Students can change their password later from their dashboard.
- Upgrading an old database? Import migration_student_dashboard.sql first.

TEACHER BOOK LOANS
- Admins and librarians can register teachers from the Teachers page and issue their login credentials.
- Teachers sign in with their Teacher ID and use My Dashboard to show their private library pass. Staff scan the pass, then each book QR, to record a loan.
- Teacher loans have no maximum and no due date. Students keep the existing loan limit and due-date rules.
- Borrow and Return scan popups show the borrower's profile photo and available student details.
- Teachers can add or remove their own profile photo from My Account. The photo appears on the account page, teacher pass, downloaded ID, and staff scan profile.
- Student photo paths use uploads/students/; teacher photo paths use uploads/teachers/. When moving/importing the database to hosting, also copy the corresponding uploads folders so profile photos remain visible.
- Existing databases are updated automatically when login.php, Borrow / Return, History, or the Teachers page is opened.
- To update an existing hosted database without replacing its records, select that database in phpMyAdmin, back it up, then import migration_hosting_updates.sql. This schema-only migration includes the teacher/photo and related feature tables and columns; it does not contain local student, staff, or password data. It requires an existing app database with its core users, students, and borrowings tables; it is not an initial-install schema.


BREVO EMAIL NOTIFICATION SETUP
==============================
1. Create/verify a Brevo account and verify the sender email address.
2. In Brevo, open Settings > SMTP & API > SMTP and create an SMTP key.
3. Open email_config.php (already included) and set enabled=true, then enter:
   - username: the SMTP login shown by Brevo
   - password: the generated SMTP key (not the API key)
   - from_email: your verified sender email address
   - from_name: ESMARTLIB Library
4. Install PHPMailer from the project root:
      composer require phpmailer/phpmailer
   (composer.json is included.)
5. Existing student/teacher accounts must add an email address in My Account > Profile.
   New student registrations now require an email address.
6. Sign in as admin and open test_email.php to test SMTP before enabling notifications.
7. Configure send_due_reminders.php to run once daily using Windows Task Scheduler
   or your hosting cron. It sends due-tomorrow, due-today, and overdue reminders.
8. Admins can review delivery attempts in email_logs.php.

SECURITY
========
- Never share email_config.php or commit it to a public repository.
- Keep the Brevo SMTP key private. If exposed, revoke it and generate a new one.
- Back up the database and project before deployment.
- Email notifications require internet access and a valid email on the user account.
- If no email is saved or SMTP is not configured, the library transaction still
  completes; the email attempt is logged as failed.
