<?php
session_start();
require_once '../config/db.php';

// Only logged-in customers can delete reviews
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

$review_id = (int)($_POST['review_id'] ?? 0);

if ($review_id <= 0) {
    die("Invalid review.");
}

try {
    // Find review belonging to the logged-in customer
    $reviews_stmt = $pdo->prepare("
        SELECT id, product_id
        FROM reviews
        WHERE id = ? AND user_id = ?
    ");

    $reviews_stmt->execute([$review_id, $user_id]);
    $review = $reviews_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$review) {
        die("Review not found or you are not allowed to delete it.");
    }
    $product_id = (int)$review['product_id'];

    // Delete only this customer's review
    $delete_stmt = $pdo->prepare("
        DELETE FROM reviews
        WHERE id = ? AND user_id = ?
    ");
    $delete_stmt->execute([$review_id, $user_id]);
    header("Location: product_details.php?id=" . $product_id . "&review_status=deleted");
    exit();
} catch (PDOException $e) {
    error_log("Review deletion error: " . $e->getMessage());
    header("Location: ../frontend/php/index.php");
    exit();
}