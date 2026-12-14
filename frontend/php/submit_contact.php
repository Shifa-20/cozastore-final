
<?php
session_start();
require_once '../../config/db.php';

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

    $_SESSION['contact_success'] =
        "Your message has been sent successfully!";

} catch (PDOException $e) {
    $_SESSION['contact_error'] =
        "Something went wrong. Please try again.";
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
