
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/../config/email_config.php';

require_once __DIR__ . '/../PHPMailer/Exception.php';
require_once __DIR__ . '/../PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/SMTP.php';

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request.'
    ]);
    exit();
}

// Get and validate name
$name = trim($_POST['name'] ?? '');

if ($name === '' || strlen($name) > 100) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please enter a valid name (maximum 100 characters).'
    ]);
    exit();
}

// Get and validate email
$email = filter_var(
    trim($_POST['email'] ?? ''),
    FILTER_VALIDATE_EMAIL
);

if (!$email || strlen($email) > 150) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please enter a valid email address.'
    ]);
    exit();
}

// Save subscriber
try {
    $stmt = $pdo->prepare(
        "INSERT INTO assignment_subscribers (name, email)
         VALUES (:name, :email)"
    );

    $stmt->execute([
        ':name' => $name,
        ':email' => $email
    ]);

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
        $mail->addAddress($email, $name);

        $mail->isHTML(false);
        $mail->Subject = 'Welcome to CozaStore Newsletter';

        $mail->Body = "Hello $name,

Thank you for subscribing to the CozaStore newsletter!

You will receive our latest updates and news.

Regards,
CozaStore Support";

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
            'message' => 'This email is already subscribed!'
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Could not subscribe right now. Please try again.'
        ]);
    }
}
