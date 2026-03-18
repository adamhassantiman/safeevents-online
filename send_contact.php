<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/phpmailer/src/Exception.php';
require __DIR__ . '/phpmailer/src/PHPMailer.php';
require __DIR__ . '/phpmailer/src/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: contact.html");
    exit();
}
// Bypass reCAPTCHA en local
$isLocal = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']);

if (!$isLocal) {

    $recaptchaSecret = "6LcLHn0sAAAAACQteB-lSqCbDOHxIIO7_EsNkWmi";
    $recaptchaToken = $_POST['recaptcha_token'] ?? '';

    if (empty($recaptchaToken)) {
        exit();
    }

    $verifyResponse = file_get_contents(
        "https://www.google.com/recaptcha/api/siteverify?secret="
        . $recaptchaSecret
        . "&response="
        . $recaptchaToken
    );

    $responseData = json_decode($verifyResponse);

    if (!$responseData->success || $responseData->score < 0.5) {
        exit();
    }
}

/* =========================
   🔥 Anti-spam
   ========================= */

// Honeypot
if (!empty($_POST['website'] ?? '')) {
    exit();
}

// Timer anti-bot
$formTime = (int)($_POST['form_time'] ?? 0);
if ($formTime > 0 && (time() - $formTime) < 3) {
    exit();
}

/* =========================
   Nettoyage
   ========================= */

$name = trim($_POST['contact-name'] ?? '');
$email = filter_var($_POST['contact-email'] ?? '', FILTER_SANITIZE_EMAIL);
$subject = strip_tags($_POST['subject'] ?? '');
$message_text = trim($_POST['contact-message'] ?? '');



/* =========================
   Validations
   ========================= */

// Nom valide (anti emojis / bots)
if (!preg_match("/^[a-zA-ZÀ-ÿ\s'-]{2,60}$/u", $name)) {
    exit();
}

// Email valide
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit();
}

// Bloquer vrais liens (http, https, www)
if (preg_match('/https?:\/\/|www\./i', $message_text)) {
    exit();
}

// Bloquer domaines suspects si combinés avec beaucoup de texte aléatoire
if (preg_match('/\b[a-z0-9.-]+\.(fr|com|net|cc|info|xyz)\b/i', $message_text)
    && strlen($message_text) > 40) {
    exit();
}

// Trop de caractères sans espace (souvent spam)
if (preg_match('/[a-zA-Z0-9]{30,}/', $message_text)) {
    exit();
}

// Sujet trop long et bizarre
if (strlen($objet) > 150) {
    exit();
}


$mail = new PHPMailer(true);

try {

    $mail->isSMTP();
    $mail->Host       = 'smtp.office365.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'formation@safeevents.fr';
    $mail->Password   = 'FS2026@DspBaraka**';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->CharSet = 'UTF-8';

    $mail->setFrom('formation@safeevents.fr', 'SafeEvents');
    $mail->addAddress('formation@safeevents.fr');
    $mail->addReplyTo($email, $name);

    $mail->isHTML(false);
    $mail->Subject = "[SAFE'EVENTS] Nouveau message - $subject";

    $mail->Body =
        "Nouveau message depuis le formulaire de contact :\n\n" .
        "Nom : $name\n" .
        "Email : $email\n" .
        "Sujet : $subject\n\n" .
        "Message :\n$message_text\n";

    $mail->send();

    header("Location: contact.html?success=1");
    exit();

} catch (Exception $e) {
    echo "Erreur SMTP : " . $mail->ErrorInfo;
}
?>
