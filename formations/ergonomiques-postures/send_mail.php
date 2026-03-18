<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../phpmailer/src/Exception.php';
require_once __DIR__ . '/../../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../../phpmailer/src/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: candidature.php");
    exit();
}

/* =========================
   Google reCAPTCHA v3
   ========================= */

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

/* =========================
   Anti-spam (honeypot + timer)
   ========================= */
if (!empty($_POST['website'] ?? '')) {
    exit(); // bot
}

$formTime = (int)($_POST['form_time'] ?? 0);
if ($formTime > 0 && (time() - $formTime) < 3) {
    exit(); // envoyé trop vite = bot
}

/* =========================
   Récupération / nettoyage
   ========================= */
$civilite     = strip_tags($_POST['civilite'] ?? '');
$nom          = trim($_POST['nom'] ?? '');
$email        = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$telephone    = strip_tags($_POST['telephone'] ?? '');
$code_postal  = strip_tags($_POST['code_postal'] ?? '');
$objet        = strip_tags($_POST['objet'] ?? '');
$message_text = trim($_POST['message'] ?? '');

/* =========================
   Validations (anti-robots)
   ========================= */
if (!in_array($civilite, ['Monsieur', 'Madame'], true)) {
    exit();
}

if (!preg_match("/^[a-zA-ZÀ-ÿ\s'-]{2,60}$/u", $nom)) {
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit();
}

// Bloquer vrais liens
if (preg_match('/https?:\/\/|www\./i', $message_text)) {
    exit();
}

// Bloquer domaines suspects seulement si message long
if (
    preg_match('/\b[a-z0-9.-]+\.(fr|com|net|cc|info|xyz)\b/i', $message_text)
    && strlen($message_text) > 50
) {
    exit();
}

// Bloquer chaînes très longues sans espace (spam auto)
if (preg_match('/[a-zA-Z0-9]{35,}/', $message_text)) {
    exit();
}

// Sujet anormalement long
if (strlen($subject) > 150) {
    exit();
}

$mail = new PHPMailer(true);

try {
    // SMTP Microsoft 365
    $mail->isSMTP();
    $mail->Host       = 'smtp.office365.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'formation@safeevents.fr';
    $mail->Password   = 'FS2026@DspBaraka**';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->CharSet = 'UTF-8';

    // Expéditeur / destinataire
    $mail->setFrom('formation@safeevents.fr', 'SafeEvents');
    $mail->addAddress('formation@safeevents.fr');
    $mail->addReplyTo($email, $nom);

    // Contenu
    $mail->isHTML(false);
    $mail->Subject = "Nouvelle candidature - $objet";

    $mail->Body =
        "Nouvelle candidature reçue :\n\n" .
        "Civilité : $civilite\n" .
        "Nom : $nom\n" .
        "Email : $email\n" .
        "Téléphone : $telephone\n" .
        "Code postal : $code_postal\n" .
        "Objet : $objet\n\n" .
        "Message :\n" . ($message_text !== '' ? $message_text : '(Aucun message)') . "\n";

    $mail->send();

    header("Location: candidature.php?success=1");
    exit();

} catch (Exception $e) {
    // Affiche une erreur lisible (tu peux commenter en prod)
    echo "Erreur SMTP : " . $mail->ErrorInfo;
}
