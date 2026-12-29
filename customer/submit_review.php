<?php 
session_start();
require_once '../config/db.php';

//Only logged-in customers can submit reviews
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

//Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frontend/php/index.php");
    exit();
}

// Validate CSRF token
if (
    !isset($_POST['csrf_token'], $_SESSION['review_csrf_token']) ||
    !hash_equals($_SESSION['review_csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request. Please go back and try again.");
}

// Get submitted values
$product_id = (int)($_POST['product_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

if ($product_id <= 0 || $rating < 1 || $rating > 5 || $comment === ''){
    header("Location: product_details.php?id=" . $product_id . "&review_status=invalid");
    exit();
}

try {
    // Check whether the product exists and is active
    $product_stmt = $pdo->prepare("
        SELECT id FROM products
        WHERE id = ? AND status = 1
    ");
    $product_stmt->execute([$product_id]);
    if (!$product_stmt->fetch()) {
        header("Location: ../frontend/php/index.php");
        exit();
    }

    // Check whether this customer purchased this product
    // Only Dispatched orders are eligible
    $purchase_stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ?
            AND oi.product_id = ?
            AND o.status = 'Dispatched'
    ");
    $purchase_stmt->execute([$user_id, $product_id]);
    if((int)$purchase_stmt->fetchColumn() === 0) {
        header("Location: product_details.php?id=" . $product_id . "&review_status=not_eligible");
        exit();
    }

    // Check whether the customer has already reviewed this product
    $existing_stmt = $pdo->prepare("
        SELECT id FROM reviews
        WHERE user_id = ? AND product_id = ?
    ");

    $existing_stmt->execute([$user_id, $product_id]);
    if($existing_stmt->fetch()) {
        header("Location: product_details.php?id=" . $product_id . "&review_status=already_exists");
        exit();
    }
    // Save the review as Pending for admin approval
    $insert_stmt = $pdo->prepare("
        INSERT INTO reviews (user_id, product_id, rating, comment, status)
        VALUES (?, ?, ?, ?, 'Pending')
    ");
    $insert_stmt->execute([
        $user_id,
        $product_id,
        $rating,
        $comment
    ]);
    header("Location: product_details.php?id=" . $product_id . "&review_status=submitted");
    exit();

} catch (PDOException $e) {
    error_log("Review submission error: " . $e->getMessage());
    header("Location: product_details.php?id=" . $product_id . "&review_status=error");
    exit();
}