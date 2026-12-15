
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

    $mail->Subject = $subject;
    $mail->Body = "Name: $name\nEmail: $email\n\nMessage:\n$message";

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

    $mail2->Subject = "We received your message - CozaStore";
    $mail2->Body = "Hello $name,\n\nThank you for contacting CozaStore. We have received your message and will get back to you soon.\n\nRegards,\nCozaStore Support";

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
