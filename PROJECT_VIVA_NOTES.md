# Contact Form Project Viva Notes

## 1. Project Overview

This project is a secure web-based contact form built with PHP, HTML, CSS, and JavaScript. It allows a visitor to enter their name, email, subject, and message, then submit that data to the server. The server validates the request, checks multiple anti-bot and anti-abuse mechanisms, and sends the message to a configured email address.

The project is intentionally small and focused. It does not use a database, framework, or admin panel. Instead, it demonstrates how a lightweight PHP application can still implement important security and usability features such as CSRF protection, rate limiting, CAPTCHA, server-side validation, and SMTP-based mail delivery.

## 2. Problem Statement

Many portfolio or small business websites need a contact form so users can send inquiries directly from the site. A basic form is easy to create, but an insecure form can suffer from:

- spam submissions
- bot attacks
- forged requests
- invalid or malicious input
- email delivery failures

This project solves that by combining frontend validation, backend validation, configuration-based email delivery, and multiple layers of security.

## 3. Main Objective

The main objective of this project is to build a contact form that is:

- easy for users to fill
- visually modern and responsive
- secure against common abuse
- configurable for local development and deployment
- capable of sending mail through SMTP using PHPMailer

## 4. Tech Stack

### Frontend

- HTML5
- CSS3
- Vanilla JavaScript

### Backend

- PHP
- PHP Sessions
- PHPMailer via Composer

### Security / External Services

- Google reCAPTCHA v2
- CSRF token protection
- Honeypot field
- Session-based rate limiting

### Environment / Runtime

- XAMPP or any Apache/PHP server
- Composer for dependency management
- Gmail SMTP or another SMTP provider

## 5. Why This Tech Stack Was Chosen

### HTML

HTML is used to define the form structure. It is simple, browser-native, and enough for this use case because the form UI is not complex.

### CSS

CSS is used for styling the form with a glassmorphism-inspired look, gradients, spacing, mobile responsiveness, and button states.

### JavaScript

JavaScript improves user experience by validating input before submission, displaying inline messages, and sending the form asynchronously using `fetch()` without a page reload.

### PHP

PHP is used because it integrates naturally with Apache/XAMPP, supports sessions easily, and is well suited for form processing and email workflows.

### PHPMailer

PHPMailer is used because sending email with SMTP is more reliable and configurable than relying only on PHP's native `mail()` function. It supports authentication, TLS, and better error handling.

### Google reCAPTCHA

reCAPTCHA helps distinguish real users from bots. This reduces spam and automated misuse of the contact form.

## 6. Project Structure

Current important files:

- `index.php`
- `style.css`
- `script.js`
- `send.php`
- `config.php`
- `.env` or `.env.example`
- `vendor/autoload.php`

### File Responsibilities

#### `index.php`

- starts the session
- loads configuration
- creates a CSRF token if one does not exist
- renders the form UI
- conditionally displays the reCAPTCHA widget
- includes CSS and JavaScript files

#### `style.css`

- styles the page background
- styles the glass card container
- styles inputs, textarea, error text, and button
- adds responsive adjustments for small screens

#### `script.js`

- intercepts form submission
- performs client-side validation
- checks whether reCAPTCHA is completed
- sends the form to `send.php` using `fetch()`
- shows success or error status messages
- restores button state after completion

#### `send.php`

- starts the session
- loads environment configuration
- loads Composer autoloader if available
- performs rate limiting
- validates CSRF token
- checks honeypot field
- verifies reCAPTCHA when configured
- sanitizes and validates user input
- sends email using PHPMailer if available
- falls back to PHP `mail()` if PHPMailer is unavailable
- returns response messages with proper HTTP status codes

#### `config.php`

- reads key-value configuration from `.env`, `.env.local`, or `.env.example`
- loads those values into environment variables for runtime use

## 7. Architecture

This project uses a simple layered architecture.

### 1. Presentation Layer

Handled by:

- `index.php`
- `style.css`
- `script.js`

This layer is responsible for user interaction, form layout, and frontend validation.

### 2. Application / Processing Layer

Handled by:

- `send.php`

This layer is responsible for business logic such as request validation, abuse prevention, and email sending.

### 3. Configuration Layer

Handled by:

- `config.php`
- `.env`

This layer separates sensitive values from source code. Examples include SMTP credentials and reCAPTCHA keys.

### 4. External Service Layer

Includes:

- Gmail SMTP or any SMTP provider
- Google reCAPTCHA API

This layer provides email delivery and bot verification.

## 8. High-Level Flow

### Step 1: User opens the page

The browser requests `index.php`.

`index.php`:

- starts a session
- loads environment values
- generates a CSRF token if needed
- checks whether `RECAPTCHA_SITE_KEY` exists
- renders the form

### Step 2: User fills the form

The user enters:

- name
- email
- subject
- message

If reCAPTCHA is configured, the checkbox is shown.

### Step 3: Client-side validation

When the submit button is clicked, `script.js`:

- prevents normal form submission
- validates field lengths
- validates email format
- shows inline field errors
- checks that reCAPTCHA is solved when enabled

If validation fails, the request is not sent.

### Step 4: AJAX submission

If validation passes, JavaScript sends the form data to `send.php` using `fetch()` and `FormData`.

This improves usability because the page does not reload.

### Step 5: Server-side security checks

`send.php` receives the POST request and performs checks in this order:

1. rate limiting
2. CSRF validation
3. honeypot validation
4. CAPTCHA verification
5. input sanitization and validation

This order is useful because cheap checks are done first before expensive external API calls.

### Step 6: Email sending

After validation:

- if PHPMailer and SMTP credentials are available, the app sends email through SMTP
- otherwise it attempts fallback delivery using PHP `mail()`

### Step 7: Response to frontend

The server returns a plain text success or error message along with an HTTP status code.

`script.js` reads the response and updates the status area in the UI.

## 9. Detailed Security Features

### A. CSRF Protection

CSRF means Cross-Site Request Forgery. It happens when an attacker tricks a logged-in user or session-holding browser into submitting an unwanted request.

Implementation:

- `index.php` creates a random session token using `random_bytes(32)`
- the token is stored in `$_SESSION['token']`
- the token is also inserted into a hidden form field
- `send.php` verifies the submitted token using `hash_equals()`

Why it matters:

- only forms generated by the application should submit successfully
- helps prevent forged cross-site submissions

### B. Honeypot Anti-Bot Field

A honeypot is a hidden field that human users do not fill, but bots often do.

Implementation:

- the form contains a hidden text field named `website`
- CSS places it off screen
- if `send.php` sees any value in this field, it rejects the request

Why it matters:

- blocks simple bots at almost zero cost

### C. Rate Limiting

Rate limiting prevents repeated rapid submissions.

Implementation:

- the last submission time is stored in `$_SESSION['last_submit']`
- if the next request comes within 30 seconds, the server rejects it with HTTP `429`

Why it matters:

- reduces spam
- lowers server load
- discourages brute-force or repeated abuse

### D. Google reCAPTCHA

reCAPTCHA protects against automated bots using a challenge-response system.

Implementation:

- if `RECAPTCHA_SITE_KEY` exists, `index.php` renders the widget
- if `RECAPTCHA_SECRET_KEY` exists, `send.php` verifies the token using Google API

Why it matters:

- stronger bot detection than only frontend checks
- especially useful for public forms

### E. Input Validation and Sanitization

Validation is done on both client and server.

Client-side checks:

- name must be at least 2 characters
- email must match a pattern
- subject must be at least 3 characters
- message must be at least 10 characters

Server-side checks:

- trims all fields
- sanitizes email
- validates email with `FILTER_VALIDATE_EMAIL`
- validates field lengths again

Why both are needed:

- client-side validation improves user experience
- server-side validation is mandatory because client-side checks can be bypassed

### F. Secure Error Handling

The project uses a helper function:

- `fail(string $message, int $statusCode = 400)`

This function:

- sets the HTTP status code
- exits with a controlled message

Why it matters:

- keeps error responses consistent
- avoids exposing unnecessary internal details
- helps the frontend distinguish success from failure

## 10. Session Usage

Sessions are used for two important values:

- `token` for CSRF protection
- `last_submit` for rate limiting

The session is started in:

- `index.php`
- `send.php`

This makes session-backed request protection possible across page render and form submission.

## 11. Form Fields

The form contains:

- name
- email
- subject
- message
- hidden CSRF token
- hidden honeypot field
- optional reCAPTCHA widget

Each visible field has a matching error `<span>` for inline validation feedback.

## 12. UI / UX Design

The design aims to look modern while remaining simple.

Key choices:

- full-screen gradient background
- centered glass-style card
- soft translucent input fields
- hover and disabled states for button
- inline error messages
- responsive width handling

User experience improvements:

- no page reload on submit
- clear validation messages
- loading state using `Sending...`
- success/error message area with ARIA live region

## 13. Accessibility Considerations

Current accessibility-related details:

- each input has a label
- status area uses `role="status"` and `aria-live="polite"`
- honeypot field uses `aria-hidden="true"`

Possible future improvements:

- connect labels explicitly with `for` attributes
- improve color contrast further
- add keyboard focus enhancements for CAPTCHA block

## 14. Email Sending Logic

The application supports two delivery modes.

### Mode 1: PHPMailer + SMTP

Used when:

- `vendor/autoload.php` exists
- PHPMailer class is available
- `SMTP_USER` and `SMTP_PASS` are configured

Flow:

- load PHPMailer through Composer autoloader
- set SMTP host, port, encryption, username, and password
- set sender, recipient, and reply-to
- send HTML and plain text versions

Advantages:

- authenticated delivery
- more reliable than native mail
- works well with Gmail and hosted SMTP services

### Mode 2: PHP `mail()` fallback

Used when PHPMailer is unavailable.

Advantages:

- keeps the app functional in simple environments

Limitations:

- depends on server mail configuration
- less reliable on local Windows environments

## 15. Configuration Management

Sensitive values are not hardcoded directly in the main logic files. Instead, they are read from environment-style files.

Supported config sources:

- `.env`
- `.env.local`
- `.env.example`

Important configuration variables:

- `CONTACT_TO`
- `SMTP_HOST`
- `SMTP_PORT`
- `SMTP_SECURE`
- `SMTP_USER`
- `SMTP_PASS`
- `RECAPTCHA_SITE_KEY`
- `RECAPTCHA_SECRET_KEY`

Why this is good:

- easier deployment
- easier local testing
- avoids editing source code for each environment

## 16. Dependency Management

Composer is used to install PHPMailer.

Command:

`composer require phpmailer/phpmailer`

This creates:

- `composer.json`
- `composer.lock`
- `vendor/`
- `vendor/autoload.php`

Why Composer is important:

- standard PHP dependency management
- easy version control of libraries
- autoloading support

## 17. External Integrations

### Google reCAPTCHA

Used to verify human interaction.

Requirements:

- `RECAPTCHA_SITE_KEY`
- `RECAPTCHA_SECRET_KEY`
- valid allowed domains in Google reCAPTCHA admin

### SMTP Provider

Used for actual email transmission.

Possible providers:

- Gmail SMTP
- Hostinger SMTP
- Outlook SMTP
- custom domain SMTP

## 18. Folder / Request Architecture Summary

Simple flow summary:

`Browser -> index.php -> script.js -> send.php -> PHPMailer / reCAPTCHA API / SMTP server`

Expanded view:

1. Browser requests `index.php`
2. PHP builds page and CSRF token
3. User fills form
4. JavaScript validates and sends POST to `send.php`
5. PHP runs abuse protection and validation
6. PHP contacts Google reCAPTCHA if enabled
7. PHP sends message through PHPMailer SMTP or fallback `mail()`
8. PHP returns text response
9. JavaScript updates the UI

## 19. Strengths of the Project

- small and easy to understand
- uses layered validation
- has multiple anti-bot protections
- supports SMTP mail delivery
- separates config from code
- responsive UI
- suitable for portfolios and small business websites

## 20. Limitations of the Current Project

- no database logging of submissions
- no dashboard or admin panel
- rate limiting is session-based, not IP- or database-based
- no attachment support
- no message history
- CAPTCHA verification currently uses `file_get_contents()` instead of cURL
- `.env.example` fallback is convenient for development but not ideal for strict production setups

## 21. Possible Future Enhancements

- store submissions in MySQL
- build admin panel for viewing messages
- stronger rate limiting using IP and database or Redis
- add cURL-based reCAPTCHA verification
- add server-side logging and monitoring
- add input escaping and templating improvements
- support multiple recipients
- add dark/light theme switch
- add unit and integration tests

## 22. Why Both Frontend and Backend Validation Are Needed

This is an important viva point.

Frontend validation:

- improves user experience
- gives instant feedback
- reduces unnecessary server requests

Backend validation:

- is the actual security layer
- cannot be skipped safely
- protects against manipulated requests sent outside the browser

Conclusion:

Frontend validation is for usability. Backend validation is for trust and security.

## 23. HTTP Status Codes Used

The backend returns meaningful response codes:

- `400` for bad request type errors
- `403` for invalid CSRF request
- `422` for validation failures
- `429` for rate limit exceeded
- `500` for configuration or delivery failures

Why this matters:

- improves API clarity
- helps debugging
- lets frontend distinguish classes of failures

## 24. Deployment Overview

For deployment, the project needs:

- a PHP-capable server
- Composer-installed dependencies
- SMTP credentials
- HTTPS
- correct reCAPTCHA domain settings

Typical deployment flow:

1. upload files to server
2. install dependencies with Composer
3. create `.env`
4. configure SMTP and reCAPTCHA
5. test the form end to end

## 25. Sample Viva Explanation

If asked "What does your project do?"

You can answer:

"This project is a secure contact form web application built with PHP, JavaScript, HTML, and CSS. It allows users to submit inquiries from a website, validates them on both client and server, protects the endpoint using CSRF token, honeypot, rate limiting, and Google reCAPTCHA, and sends the final message through SMTP using PHPMailer."

If asked "Why did you use PHPMailer?"

You can answer:

"PHPMailer provides reliable SMTP-based email sending with authentication and TLS support. It is more dependable than native PHP mail for real-world deployment."

If asked "What security features are implemented?"

You can answer:

"The project includes CSRF protection, a honeypot field, session-based rate limiting, optional Google reCAPTCHA, client-side and server-side validation, and controlled error handling with HTTP status codes."

If asked "What is the architecture?"

You can answer:

"It follows a simple layered structure. The presentation layer is handled by index.php, CSS, and JavaScript. The processing layer is handled by send.php. Configuration is separated into config.php and environment files. External services include Google reCAPTCHA and SMTP."

## 26. Short Viva Revision Points

- It is a lightweight PHP contact form project.
- No database is used in the current version.
- `index.php` renders the form and creates the CSRF token.
- `script.js` validates data and submits asynchronously.
- `send.php` handles validation, security checks, and email sending.
- `config.php` loads environment variables.
- PHPMailer is used for SMTP.
- reCAPTCHA is optional and enabled through config.
- Sessions are used for CSRF and rate limiting.
- The app returns proper HTTP response codes for errors.

## 27. Conclusion

This project demonstrates how a small web form can still follow secure development practices. Even though the application is compact, it uses layered validation, configurable infrastructure, and multiple protection mechanisms. It is a strong example of a practical mini web application that is easy to explain in a viva because every file has a clear responsibility and every feature supports either usability, security, or reliability.
