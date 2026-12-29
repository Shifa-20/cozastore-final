
<?php
session_start();
require_once '../config/db.php';

// Only logged-in customers can edit reviews
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frontend/php/index.php");
    exit();
}

// Verify CSRF token
if (
    !isset($_POST['csrf_token'], $_SESSION['review_csrf_token']) ||
    !hash_equals($_SESSION['review_csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request. Please go back and try again.");
}

// Get submitted values
$review_id = (int)($_POST['review_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

if ($review_id <= 0 || $rating < 1 || $rating > 5 || $comment === '') {
    die("Please provide a valid rating and comment.");
}

try {
    // Find the review belonging to the logged-in customer
    $reviews_stmt = $pdo->prepare("
        SELECT id, product_id
        FROM reviews
        WHERE id = ? AND user_id = ?
    ");

    $reviews_stmt->execute([$review_id, $user_id]);
    $review = $reviews_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$review) {
        die("Review not found or you are not allowed to edit it.");
    }

    $product_id = (int)$review['product_id'];

    // Update review and send it back for admin approval
    $update_stmt = $pdo->prepare("
        UPDATE reviews
        SET rating = ?,
            comment = ?,
            status = 'Pending'
        WHERE id = ? AND user_id = ?
    ");

    $update_stmt->execute([
        $rating,
        $comment,
        $review_id,
        $user_id
    ]);

    header("Location: product_details.php?id=" . $product_id . "&review_status=updated");
    exit();

} catch (PDOException $e) {
    error_log("Review update error: " . $e->getMessage());
    header("Location: ../frontend/php/index.php");
    exit();
}
