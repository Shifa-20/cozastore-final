
<?php
session_start();
require_once '../config/db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$notification_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$notification_id) {
    die("Invalid notification ID.");
}

try {

    // 1. Get the order ID for this customer's notification
    $stmt = $pdo->prepare("
        SELECT order_id
        FROM notifications
        WHERE id = :id AND user_id = :user_id
        LIMIT 1
    ");

    $stmt->execute([
        ':id' => $notification_id,
        ':user_id' => $user_id
    ]);

    $notification = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$notification) {
    header("Location: ../frontend/php/index.php");
    exit();
}

    $order_id = (int) $notification['order_id'];

    // 2. Delete the clicked notification
    $delete = $pdo->prepare("
        DELETE FROM notifications
        WHERE id = :id AND user_id = :user_id
    ");

    $delete->execute([
        ':id' => $notification_id,
        ':user_id' => $user_id
    ]);

    if ($delete->rowCount() !== 1) {
        die("Notification could not be deleted.");
    }

    // 3. Open the corresponding Order Details page
    header("Location: ../frontend/php/frontend_order%20details.php?id=" . $order_id);
    exit();

} catch (PDOException $e) {
    error_log("Notification error: " . $e->getMessage());
    die("Database error: " . htmlspecialchars($e->getMessage()));
}
?>
