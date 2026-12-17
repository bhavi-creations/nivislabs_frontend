<?php
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: contact.php');
    exit;
}

require_once __DIR__ . '/customer_auth.php';

function contactRedirect(string $status, array $values = []): never
{
    $_SESSION['contact_form'] = ['status' => $status, 'values' => $values];
    header('Location: contact.php#contact-form', true, 303);
    exit;
}

$name = customer_value('name');
$email = customer_value('email');
$phone = customer_value('phone');
$subject = customer_value('subject') ?: 'Website Enquiry';
$message = customer_value('message');
$values = compact('name', 'email', 'phone', 'message');

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    contactRedirect('invalid', $values);
}

$phone = $phone === '' ? 'Not provided' : $phone;

$safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
$safePhone = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
$safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
$safeMessage = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

// Prefer contact-specific settings. A host can also configure a shared SMTP sender.
$contactMail = is_file(__DIR__ . '/contact_mail.local.php') ? (require __DIR__ . '/contact_mail.local.php') : [];
$smtpUser = trim(getenv('NIVIS_CONTACT_SMTP_USER') ?: ($contactMail['user'] ?? ''));
$smtpPass = getenv('NIVIS_CONTACT_SMTP_PASS') ?: ($contactMail['pass'] ?? '');
$defaultHost = 'smtp.gmail.com';
$defaultPort = 587;
$defaultRecipient = $smtpUser;

if ($smtpUser === '' && $smtpPass === '') {
    $smtpUser = trim(getenv('NIVIS_SMTP_USER') ?: '');
    $smtpPass = getenv('NIVIS_SMTP_PASS') ?: '';
    $defaultHost = getenv('NIVIS_SMTP_HOST') ?: $defaultHost;
    $defaultPort = getenv('NIVIS_SMTP_PORT') ?: $defaultPort;
    $defaultRecipient = 'contact@nivislabs.in';
}

$smtpHost = trim(getenv('NIVIS_CONTACT_SMTP_HOST') ?: ($contactMail['host'] ?? $defaultHost));
// Accept Gmail App Passwords copied with spaces between the four-letter groups.
if (strcasecmp($smtpHost, 'smtp.gmail.com') === 0 && preg_match('/^[a-z]{4}(?:[ \t]*[a-z]{4}){3}$/iD', trim($smtpPass))) {
    $smtpPass = preg_replace('/[ \t]+/', '', trim($smtpPass));
}
$smtpPort = filter_var(getenv('NIVIS_CONTACT_SMTP_PORT') ?: ($contactMail['port'] ?? $defaultPort), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);
$toEmail = trim(getenv('NIVIS_CONTACT_TO') ?: ($contactMail['to'] ?? $defaultRecipient));

if (!filter_var($smtpUser, FILTER_VALIDATE_EMAIL) || trim($smtpPass) === ''
    || !filter_var($toEmail, FILTER_VALIDATE_EMAIL) || $smtpHost === '' || $smtpPort === false) {
    error_log('Contact form SMTP configuration is missing or invalid.');
    contactRedirect('unavailable', $values);
}

require __DIR__ . '/vendor/autoload.php';
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = $smtpHost;
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUser;
    $mail->Password = $smtpPass;
    $mail->SMTPSecure = $smtpPort === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $smtpPort;
    $mail->Timeout = 15;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom($smtpUser, 'Nivis Labs Website');
    $mail->addAddress($toEmail, 'Nivis Labs');
    $mail->addReplyTo($email, $name);

    $mail->isHTML(true);
    $mail->Subject = 'New Contact Form Enquiry - ' . $subject;
    $mail->Body = "
        <h2>New Contact Form Submission</h2>
        <table border='1' cellpadding='10' cellspacing='0' width='100%'>
            <tr><th align='left'>Name</th><td>{$safeName}</td></tr>
            <tr><th align='left'>Email</th><td>{$safeEmail}</td></tr>
            <tr><th align='left'>Phone</th><td>{$safePhone}</td></tr>
            <tr><th align='left'>Subject</th><td>{$safeSubject}</td></tr>
            <tr><th align='left'>Message</th><td>{$safeMessage}</td></tr>
        </table>
    ";
    $mail->AltBody = "New Contact Form Submission\n\nName: {$name}\nEmail: {$email}\nPhone: {$phone}\nSubject: {$subject}\nMessage:\n{$message}";

    $mail->send();

    contactRedirect('sent');
} catch (Exception $error) {
    error_log('Contact form SMTP delivery failed: ' . ($mail->ErrorInfo ?: $error->getMessage()));
    contactRedirect('unavailable', $values);
}
