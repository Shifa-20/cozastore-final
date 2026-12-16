
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
session_start();
require_once '../../PHPMailer/Exception.php';
require_once '../../PHPMailer/PHPMailer.php';
require_once '../../PHPMailer/SMTP.php';

require_once '../../config/db.php';
require_once '../../config/email_config.php';

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: contact.php");
    exit();
}

// Get form values
// Get form values
$user_id = $_SESSION['user_id'] ?? null;
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validate name
if ($name === '' || strlen($name) > 100) {
    $_SESSION['contact_error'] = "Please enter a valid name.";
    header("Location: contact.php");
    exit();
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $_SESSION['contact_error'] = "Please enter a valid email address.";
    header("Location: contact.php");
    exit();
}

// Validate subject
if ($subject === '' || strlen($subject) > 200) {
    $_SESSION['contact_error'] = "Please enter a valid subject.";
    header("Location: contact.php");
    exit();
}

// Validate message
if ($message === '') {
    $_SESSION['contact_error'] = "Please enter your message.";
    header("Location: contact.php");
    exit();
}


try {
    // Save contact message in database
    $stmt = $pdo->prepare("
        INSERT INTO contact_messages (user_id, name, email, subject, message)
        VALUES (:user_id, :name, :email, :subject, :message)
    ");

    $stmt->execute([
        ':user_id' => $user_id,
        ':name' => $name,
        ':email' => $email,
        ':subject' => $subject,
        ':message' => $message
    ]);

    // Send email to admin
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;

    $mail->setFrom(ADMIN_EMAIL, ADMIN_NAME);
    $mail->addAddress(ADMIN_EMAIL);
    $mail->addReplyTo($email, $name);
    $mail->isHTML(true);
    $mail->Subject = "New Customer Message - CozaStore";
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $safeMessage = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF=8'));
    $mail->Body = <<<HTML
<div style="background-color:#f4f4f4; padding:20px; font-family:Arial,sans-serif;">
    <div style="max-width:600px; margin:auto; background:#ffffff; border-radius:8px; overflow:hidden;">
        <div style="background:#222222; padding:25px; text-align:center;">
            <h1 style="color:#ffffff; margin:0; letter-spacing:3px;">COZASTORE</h1>
            <p style="color:#cccccc; margin:8px 0 0;">CUSTOMER SUPPORT</p>
        </div>
        <div style="padding:30px;">
            <h2 style="color:#222222;">New Customer Message!</h2>
            <p style="color:#555555;">A customer has submitted a new message through your website.</p>
            <div style="background:#f7f7f7;padding:20px;border-radius:6px;">
                <p><strong>Customer Name:</strong> {$safeName}</p>
                <p><strong>Email Address:</strong> {$safeEmail}</p>
                <p><strong>Subject:</strong> {$safeSubject}</p>
                <hr style="border:0;border-top:1px solid #dddddd;">
                <p><strong>Message:</strong></p>
                <p style="color:#555555;line-height:1.7;">{$safeMessage}</p>
            </div>

            <p style="margin-top:25px;color:#555555;">
                You can reply directly to this email to contact the customer.
            </p>
        </div>

        <div style="background:#222222;padding:18px;text-align:center;">
            <p style="color:#ffffff;margin:0;">CozaStore Admin Notification</p>
            <p style="color:#aaaaaa;font-size:12px;">This is an automated email.</p>
        </div>

    </div>
</div>
HTML;
$mail->AltBody = "New customer message\nName: $name\nEmail: $email\nSubject: $subject\nMessage: $message";

    $mail->send();

    // Send confirmation email to customer
    $mail2 = new PHPMailer(true);

    $mail2->isSMTP();
    $mail2->Host = SMTP_HOST;
    $mail2->SMTPAuth = true;
    $mail2->Username = SMTP_USERNAME;
    $mail2->Password = SMTP_PASSWORD;
    $mail2->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail2->Port = SMTP_PORT;

    $mail2->setFrom(ADMIN_EMAIL, ADMIN_NAME);
    $mail2->addAddress($email, $name);
    $mail2->isHTML(true);
    $mail2->Subject = "We Received Your Message - CozaStore";
    $safeCustomerName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeCustomerSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $mail2->Body = <<<HTML
    <div style="background-color:#f4f4f4;padding:30px;font-family:Arial,sans-serif;">
        <div style="max-width:600px;margin:auto;background:#ffffff;border-radius:8px;overflow:hidden;">
            <div style="background:#222222;padding:25px;text-align:center;">
                <h1 style="color:#ffffff;margin:0;letter-spacing:3px;">COZASTORE</h1>
                <p style="color:#cccccc;margin:8px 0 0;">FASHION • STYLE • COMFORT</p>
            </div>
            <div style="padding:30px;">
                <h2 style="color:#222222;">Thank You for Contacting Us!</h2>
                <p style="color:#555555;">Hello {$safeCustomerName},</p>
                <p style="color:#555555;line-height:1.7;">
                    Thank you for reaching out to CozaStore.
                    Our support team will review your enquiry and get back to you as soon as possible.
                </p>
                <div style="background:#f7f7f7;padding:18px;border-radius:6px;margin-top:20px;">
                    <p style="margin-top:0;color:#222222;"><strong>Your Message Details</strong></p>
                    <p style="color:#555555;"><strong>Subject:</strong> {$safeCustomerSubject}</p>
                    <p style="color:#555555;"><strong>Status:</strong> Received</p>
                </div>
                <p style="color:#555555;line-height:1.7;margin-top:25px;">
                    We appreciate your interest in CozaStore and look forward to assisting you.
                </p>
                <p style="color:#222222;">
                    Best Regards,<br>
                    <strong>CozaStore Support Team</strong>
                </p>

            </div>
<div style="background:#222222;padding:18px;text-align:center;">
                <p style="color:#ffffff;margin:0;">Thank you for choosing CozaStore!</p>
                <p style="color:#aaaaaa;font-size:12px;margin-bottom:0;">
                    This is an automated confirmation email.
                </p>
            </div>

        </div>
    </div>
HTML;

    $mail2->AltBody = "Hello $name,\n\nThank you for contacting CozaStore. We have received your message regarding: $subject.\nOur support team will get back to you soon.\n\nRegards,\nCozaStore Support Team";

    $mail2->send();

    $_SESSION['contact_success'] =
        "Your message has been sent successfully!";

} catch (PDOException $e) {
    $_SESSION['contact_error'] =
        "Something went wrong. Please try again.";

} catch (Exception $e) {
    $_SESSION['contact_error'] =
        "Your message was saved, but email could not be sent. Please try again.";
}


if (isset($_SESSION['contact_success'])) {
    if ($user_id !== null) {
        header("Location: my_messages.php");
    } else {
        header("Location: contact.php");
    }
} else {
    header("Location: contact.php");
}
exit();
