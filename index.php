<?php
session_start();
require_once __DIR__ . '/config.php';
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}
$recaptcha_site_key = getenv('RECAPTCHA_SITE_KEY') ?: '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Us</title>
<link rel="stylesheet" href="style.css">
</head>

<body>

<div class="container">

<h2>Contact Us</h2>

<form id="contactForm" action="send.php" method="POST">

<div class="input-group">
<label>Name</label>
<input type="text" name="name" id="name" required>
<span class="error" id="nameError"></span>
</div>

<div class="input-group">
<label>Email</label>
<input type="email" name="email" id="email" required>
<span class="error" id="emailError"></span>
</div>

<div class="input-group">
<label>Subject</label>
<input type="text" name="subject" id="subject" required>
<span class="error" id="subjectError"></span>
</div>

<div class="input-group">
<label>Message</label>
<textarea name="message" id="message" required></textarea>
<span class="error" id="messageError"></span>
</div>

<!-- CSRF token -->
<input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['token'], ENT_QUOTES, 'UTF-8'); ?>">

<!-- Honeypot -->
<input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">

<?php if ($recaptcha_site_key !== ''): ?>
<div class="g-recaptcha" data-sitekey="<?php echo htmlspecialchars($recaptcha_site_key, ENT_QUOTES, 'UTF-8'); ?>"></div>
<?php endif; ?>

<div id="formStatus" class="form-status" role="status" aria-live="polite"></div>

<button type="submit">Send Message</button>

</form>

</div>

<?php if ($recaptcha_site_key !== ''): ?>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
<script src="script.js"></script>

</body>
</html>
