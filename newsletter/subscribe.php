
<?php
header('Content-Type: application/json');

require_once __DIR__ . '/config/db.php';

// Only allow POST requests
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

    echo json_encode([
        'status' => 'success',
        'message' => 'Thanks for subscribing!'
    ]);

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
