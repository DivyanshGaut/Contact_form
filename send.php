<?php
session_start();
require_once __DIR__ . '/config.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require $autoloadPath;
}

function fail(string $message, int $statusCode = 400): void
{
    http_response_code($statusCode);
    exit($message);
}

/* =========================
   1. RATE LIMITING
========================= */
if(isset($_SESSION['last_submit'])){
    if(time() - $_SESSION['last_submit'] < 30){
        fail("Too many requests. Try again later.", 429);
    }
}
$_SESSION['last_submit'] = time();

/* =========================
   2. CSRF CHECK
========================= */
if(!isset($_POST['token'], $_SESSION['token']) || !hash_equals($_SESSION['token'], $_POST['token'])){
    fail("Invalid request", 403);
}

/* =========================
   3. HONEYPOT CHECK
========================= */
if(!empty($_POST['website'])){
    fail("Invalid request", 400); // bot detected
}

/* =========================
   4. CAPTCHA VERIFY
========================= */
$recaptcha_secret = getenv('RECAPTCHA_SECRET_KEY') ?: '';

if ($recaptcha_secret !== '') {
    $captcha_response = $_POST['g-recaptcha-response'] ?? '';

    if ($captcha_response === '') {
        fail("Captcha verification failed", 400);
    }

    $verify = @file_get_contents(
        "https://www.google.com/recaptcha/api/siteverify?secret=" . urlencode($recaptcha_secret) . "&response=" . urlencode($captcha_response)
    );

    if ($verify === false) {
        fail("Captcha verification could not be completed.", 500);
    }

    $captcha_success = json_decode($verify);

    if (empty($captcha_success->success)) {
        fail("Captcha verification failed", 400);
    }
}

/* =========================
   5. INPUT VALIDATION
========================= */
$name = trim($_POST['name'] ?? '');
$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if(strlen($name) < 2 || strlen($subject) < 3 || strlen($message) < 10){
    fail("Invalid input", 422);
}

if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    fail("Invalid email format", 422);
}

/* =========================
   6. SMTP MAIL (PHPMailer)
========================= */
$smtpUser = getenv('SMTP_USER') ?: '';
$smtpPass = getenv('SMTP_PASS') ?: '';
$recipient = getenv('CONTACT_TO') ?: $smtpUser;

if ($recipient === '') {
    fail("Email delivery is not configured yet.", 500);
}

$subjectLine = "Contact Form: " . $subject;
$htmlBody = "
    <h3>New Contact Message</h3>
    <p><b>Name:</b> " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</p>
    <p><b>Email:</b> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</p>
    <p><b>Subject:</b> " . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "</p>
    <p><b>Message:</b><br>" . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . "</p>
";

$plainBody = "New Contact Message\n\n"
    . "Name: {$name}\n"
    . "Email: {$email}\n"
    . "Subject: {$subject}\n\n"
    . "Message:\n{$message}\n";

try {
    if (class_exists(PHPMailer::class) && $smtpUser !== '' && $smtpPass !== '') {
        $mail = new PHPMailer(true);

        // SMTP CONFIG
        $mail->isSMTP();
        $mail->Host       = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = getenv('SMTP_SECURE') ?: 'tls';
        $mail->Port       = (int) (getenv('SMTP_PORT') ?: 587);

        // HEADERS
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';

        // EMAIL SETTINGS
        $mail->setFrom($smtpUser, 'Portfolio Contact');
        $mail->addAddress($recipient);
        $mail->addReplyTo($email, $name);

        $mail->isHTML(true);
        $mail->Subject = $subjectLine;
        $mail->Body = $htmlBody;
        $mail->AltBody = $plainBody;
        $mail->send();
    } else {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/plain; charset=UTF-8',
            'From: ' . $recipient,
            'Reply-To: ' . $name . ' <' . $email . '>',
        ];

        if (!mail($recipient, $subjectLine, $plainBody, implode("\r\n", $headers))) {
            fail("Message could not be sent.", 500);
        }
    }

    echo "Message sent successfully!";
} catch (Exception $e) {
    error_log($e->getMessage());
    fail("Something went wrong. Try again later.", 500);
}
