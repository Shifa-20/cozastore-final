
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

        $mail->isHTML(true);
        $mail->Subject = 'Welcome to CozaStore!';
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $mail->Body = <<<HTML
        <div style="background:#f4f4f4; padding:30px;font-family:Arial,sans-serif;">
            <div style="max-width:600px;margin:auto;background:#ffffff;border-radius:8px;overflow:hidden;">
                <div style="background:#222222;padding:25px;text-align:center;">
                    <h1 style="color:#ffffff;margin:0;letter-spacing:3px;">COZASTORE</h1>
                    <p style="color:#cccccc;margin:8px 0 0;">FASHION • STYLE • COMFORT</p>
                </div>
                <div style="padding:35px 30px;">
                    <h2 style="color:#222222;">Thank You for Subscribing!</h2>
                    <p style="color:#555555;">Hello {$safeName},</p>
                    <p style="color:#555555;linw-height:1.8;">
                        You will receive our latest updates, news, and exciting offers.
                        Stay connected with us!
                    </p> 
                    <div style="text-align:center;margin:30px 0;">
                        <a href="https://cozastore.site.je/"
                           style="background:#222222;color:#ffffff;text-decoration:none;
                           padding:14px 30px;display:inline-block;border-radius:4px;
                           font-weight:bold;">
                           VISIT COZASTORE
                        </a>
                    </div>
                    <p style="color:#555555;line-height:1.7;">
                        Regard,<br>
                        <strong>CozaStore Support Team</strong>
                    </p>
                </div>
                <div style="backgorund:#222222;padding:20px;text-align:center;">
                  <p style="color:#ffffff;margin:0;">Thank you for choosing CozaStore!</p>
                  <p style="color:#aaaaaa;font-size:12px;margin-bottom:0;">
                    You are receiving this email because you subscribed to CozaStore.
                  </p>
                </div>

            </div>  
        </div> 
        HTML;
        
        $mail->AltBody = "Hello $name,

Thank you for subscribing to the CozaStore !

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
