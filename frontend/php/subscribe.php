
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

require_once '../../config/db.php';
require_once '../../config/email_config.php';

require_once '../../PHPMailer/Exception.php';
require_once '../../PHPMailer/PHPMailer.php';
require_once '../../PHPMailer/SMTP.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request.'
    ]);
    exit();
}

// Validate email
$email = filter_var(
    trim($_POST['email'] ?? ''),
    FILTER_VALIDATE_EMAIL
);

if (!$email) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please enter a valid email address.'
    ]);
    exit();
}

try {
    // Save subscriber in database
    $stmt = $pdo->prepare(
        "INSERT INTO newsletter_subscribers (email)
         VALUES (:email)"
    );

    $stmt->execute([':email' => $email]);

    // Send confirmation email
    try {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;

        $mail->setFrom(ADMIN_EMAIL, ADMIN_NAME);
        $mail->addAddress($email);

        $mail->Subject = 'Welcome to CozaStore Newsletter';
        $mail->Body = "Hello!\n\nThank you for subscribing to the CozaStore newsletter. You will receive our latest updates and news.\n\nRegards,\nCozaStore Support";

        $mail->send();

        echo json_encode([
            'status' => 'success',
            'message' => 'Thanks for subscribing! A confirmation email has been sent.'
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Thanks for subscribing! Your subscription was saved, but the confirmation email could not be sent.'
        ]);
    }

} catch (PDOException $e) {

    if ($e->getCode() == '23000') {
        echo json_encode([
            'status' => 'info',
            'message' => 'You are already subscribed!'
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Could not subscribe right now. Please try again.'
        ]);
    }
}
