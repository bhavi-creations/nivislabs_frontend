<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start(['use_strict_mode' => true, 'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'cookie_samesite' => 'Lax']);
}
// Accounts created before backend integration must sign in again.
// 'nivis' sessions come from customer_account.php (NIVIS backend accounts).
if (!empty($_SESSION['customer_id']) && !in_array($_SESSION['auth_backend'] ?? '', ['evershop', 'nivis'], true)) {
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['logged_in'], $_SESSION['website_login']);
}
function customer_db() {
    require_once __DIR__ . '/config.php';
    return new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
}
function customer_value($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}
function customer_escape($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function customer_whatsapp_phone(string $phone): string {
    $phone = trim($phone);
    return preg_match('/^[0-9]{10}$/D', $phone) ? '+91' . $phone : $phone;
}
function customer_otp_challenge_matches(string $challengeId, string $purpose, string $phone): bool {
    return $challengeId !== ''
        && hash_equals((string)($_SESSION['auth_challenge_id'] ?? ''), $challengeId)
        && ($_SESSION['auth_challenge_purpose'] ?? '') === $purpose
        && hash_equals((string)($_SESSION['auth_resend_phone_hash'] ?? ''), hash('sha256', $phone));
}
function customer_login($customer) {
    session_regenerate_id(true);
    $_SESSION['customer_id'] = (int)$customer['id'];
    $_SESSION['customer_name'] = $customer['name'];
    $_SESSION['logged_in'] = true;
    $_SESSION['website_login'] = true;
}
function customer_welcome($name, $email) {
    require_once __DIR__ . '/vendor/autoload.php';
    require __DIR__ . '/smtp_settings.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = getenv('NIVIS_SMTP_HOST') ?: 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUser;
    $mail->Password = $smtpPass;
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int)(getenv('NIVIS_SMTP_PORT') ?: 587);
    $mail->Timeout = 15;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($smtpUser, 'Nivis Labs International');
    $mail->addAddress($email, $name);
    $mail->Subject = 'Welcome to Nivis Labs International';
    $mail->Body = "Hello {$name},\n\nWelcome to Nivis Labs International. Your account has been created with {$email}.\n\nTo sign in, enter your WhatsApp number on our website and verify the code sent to you.\n\nNivis Labs International";
    $mail->send();
}
