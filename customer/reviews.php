
<?php
session_start();
require_once '../config/db.php';

$user_id = $_SESSION['user_id'] ?? null;

// Validate product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header("Location: ../frontend/php/index.php");
    exit();
}

// Fetch product details
$product_stmt = $pdo->prepare("
    SELECT id, name, image, price
    FROM products
    WHERE id = ? AND status = 1
");
$product_stmt->execute([$product_id]);
$product = $product_stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header("Location: ../frontend/php/index.php");
    exit();
}

// Fetch average rating and review count
$rating_stmt = $pdo->prepare("
    SELECT AVG(rating) AS average_rating, COUNT(*) AS total_reviews
    FROM reviews
    WHERE product_id = ? AND status = 'Approved'
");
$rating_stmt->execute([$product_id]);
$rating_summary = $rating_stmt->fetch(PDO::FETCH_ASSOC);

$average_rating = (float)($rating_summary['average_rating'] ?? 0);
$total_reviews = (int)($rating_summary['total_reviews'] ?? 0);

// Fetch approved customer reviews
$reviews_stmt = $pdo->prepare("
    SELECT
        r.rating,
        r.comment,
        r.created_at,
        CONCAT(u.first_name, ' ', u.last_name) AS customer_name
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.product_id = ?
      AND r.status = 'Approved'
    ORDER BY r.created_at DESC
");
$reviews_stmt->execute([$product_id]);
$approved_reviews = $reviews_stmt->fetchAll(PDO::FETCH_ASSOC);

// Check customer's review eligibility and existing review
$can_review = false;
$existing_review = false;

if ($user_id !== null) {

    $purchase_stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ?
          AND oi.product_id = ?
          AND o.status = 'Dispatched'
    ");

    $purchase_stmt->execute([$user_id, $product_id]);
    $can_review = (int)$purchase_stmt->fetchColumn() > 0;

    $existing_review_stmt = $pdo->prepare("
        SELECT id, rating, comment, status
        FROM reviews
        WHERE user_id = ? AND product_id = ?
    ");

    $existing_review_stmt->execute([$user_id, $product_id]);
    $existing_review = $existing_review_stmt->fetch(PDO::FETCH_ASSOC);
}

// Generate CSRF token
if (empty($_SESSION['review_csrf_token'])) {
    $_SESSION['review_csrf_token'] = bin2hex(random_bytes(32));
}

$review_csrf_token = $_SESSION['review_csrf_token'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Customer Reviews - <?php echo htmlspecialchars($product['name']); ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="icon" type="image/png" href="../assests/images/icons/favicon.png">
    <link rel="stylesheet" href="../assests/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assests/fonts/iconic/css/material-design-iconic-font.min.css">
    <link rel="stylesheet" href="../assests/fonts/linearicons-v1.0.0/icon-font.min.css">
    <link rel="stylesheet" href="../assests/vendor/animate/animate.css">
    <link rel="stylesheet" href="../assests/vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" href="../assests/vendor/animsition/css/animsition.min.css">
    <link rel="stylesheet" href="../assests/vendor/select2/select2.min.css">
    <link rel="stylesheet" href="../assests/css/util.css">
    <link rel="stylesheet" href="../assests/css/main.css">
</head>

<body class="animsition customer-reviews-page">

<?php
$show_cart = true;
$show_wishlist = true;
$show_notifications = true;
include_once __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <div class="bread-crumb flex-w p-t-30 p-b-30">
        <a href="../frontend/php/index.php" class="stext-109 cl8 hov-cl1 trans-04">
            Home
            <i class="fa fa-angle-right m-l-9 m-r-10"></i>
        </a>

        <a href="product_details.php?id=<?php echo $product_id; ?>"
           class="stext-109 cl8 hov-cl1 trans-04">
            <?php echo htmlspecialchars($product['name']); ?>
        </a>

        <i class="fa fa-angle-right m-l-9 m-r-10"></i>

        <span class="stext-109 cl4">Customer Reviews</span>
    </div>

    <div class="p-t-30 p-b-50">

        <h3 class="ltext-103 cl5 p-b-20">
            Customer Reviews & Feedback
        </h3>

        <div class="review-product-card m-b-40">

            <h4 class="mtext-105 cl2">
                <?php echo htmlspecialchars($product['name']); ?>
            </h4>

            <div class="row align-items-center p-t-20">

                <div class="col-md-3">
                    <img
                        src="../uploads/products/<?php echo rawurlencode(trim($product['image'] ?: 'placeholder.jpg')); ?>"
                        alt="<?php echo htmlspecialchars($product['name']); ?>"
                        class="review-product-image">
                </div>

                <div class="col-md-9">

                    <h2 class="mtext-106 cl2">
                        <?php echo number_format($average_rating, 1); ?> / 5
                    </h2>

                    <div style="color:#f5a623;font-size:25px;">
                        <?php
                        echo str_repeat('★', (int)round($average_rating));
                        echo str_repeat('☆', 5 - (int)round($average_rating));
                        ?>
                    </div>

                    <p class="stext-102 cl6">
                        Based on <?php echo $total_reviews; ?> approved review(s).
                    </p>

                </div>
            </div>
        </div>

        <!-- Customer's Own Review -->
        <?php if ($user_id !== null && $existing_review): ?>

            <div class="customer-review-card m-b-40">

                <h4 class="mtext-105 cl2 p-b-15">Your Review</h4>

                <p>
                    Rating:
                    <strong><?php echo (int)$existing_review['rating']; ?> / 5</strong>
                </p>

                <div style="color:#f5a623;font-size:22px;">
                    <?php
                    echo str_repeat('★', (int)$existing_review['rating']);
                    echo str_repeat('☆', 5 - (int)$existing_review['rating']);
                    ?>
                </div>

                <p class="m-t-15">
                    <?php echo nl2br(htmlspecialchars($existing_review['comment'])); ?>
                </p>

                <p class="review-status-line">
    Status:

    <span class="review-status-badge review-status-<?php echo strtolower($existing_review['status']); ?>">
        <?php echo htmlspecialchars($existing_review['status']); ?>
    </span>
</p>

                <a href="edit_review_form.php?id=<?php echo (int)$existing_review['id']; ?>"
                   class="btn btn-primary m-t-10">
                    Edit Review
                </a>

                <form method="POST"
                      action="delete_review.php"
                      class="m-t-15"
                      onsubmit="return confirm('Are you sure you want to delete your review?');">

                    <input type="hidden" name="review_id"
                           value="<?php echo (int)$existing_review['id']; ?>">

                    <input type="hidden" name="csrf_token"
                           value="<?php echo htmlspecialchars($review_csrf_token); ?>">

                    <button type="submit" class="btn btn-danger">
                        Delete Review
                    </button>
                </form>

            </div>

        <?php elseif ($user_id !== null && $can_review): ?>

            <!-- Submit Review -->
            <div class="customer-review-card m-b-40">

                <h4 class="mtext-105 cl2 p-b-20">Write Your Review</h4>

                <form method="POST" action="submit_review.php">

                    <input type="hidden" name="product_id"
                           value="<?php echo $product_id; ?>">

                    <input type="hidden" name="csrf_token"
                           value="<?php echo htmlspecialchars($review_csrf_token); ?>">

                    <div class="form-group">
                        <label>Rating</label>

                        <select name="rating" class="form-control" required>
                            <option value="">Select Rating</option>
                            <option value="5">★★★★★ - Excellent</option>
                            <option value="4">★★★★ - Very Good</option>
                            <option value="3">★★★ - Good</option>
                            <option value="2">★★ - Fair</option>
                            <option value="1">★ - Poor</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Your Comment</label>

                        <textarea name="comment"
                                  class="form-control"
                                  rows="4"
                                  maxlength="2000"
                                  placeholder="Share your experience with this product..."
                                  required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Submit Review
                    </button>

                </form>
            </div>

        <?php elseif ($user_id === null): ?>

            <div class="review-notice-card m-b-40">
                <p>
                    Please <a href="login.php">login</a> to write a review.
                </p>
            </div>

        <?php else: ?>

            <div class="review-notice-card m-b-40">
                <p>
                    Only customers with a dispatched order containing this product
                    can submit a review.
                </p>
            </div>

        <?php endif; ?>

        <!-- Approved Customer Feedback -->
        <h4 class="mtext-105 cl2 p-b-20">
            Customer Feedback
        </h4>

        <?php if (!empty($approved_reviews)): ?>

            <?php foreach ($approved_reviews as $review): ?>

                <div class="feedback-review-cart m-b-20">

                    <h5 class="mtext-102 cl2">
                        <?php echo htmlspecialchars($review['customer_name']); ?>
                    </h5>

                    <div style="color:#f5a623;font-size:22px;">
                        <?php
                        echo str_repeat('★', (int)$review['rating']);
                        echo str_repeat('☆', 5 - (int)$review['rating']);
                        ?>
                    </div>

                    <p class="m-t-15">
                        <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                    </p>

                    <small class="text-muted">
                        <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                    </small>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="text-muted">
                No approved reviews yet. Be the first to share your experience!
            </p>

        <?php endif; ?>

        <a href="product_details.php?id=<?php echo $product_id; ?>"
           class="btn btn-secondary m-t-30">
            Back to Product
        </a>

    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script src="../assests/vendor/jquery/jquery-3.2.1.min.js"></script>
<script src="../assests/vendor/animsition/js/animsition.min.js"></script>
<script src="../assests/vendor/bootstrap/js/popper.js"></script>
<script src="../assests/vendor/bootstrap/js/bootstrap.min.js"></script>
<script src="../assests/vendor/select2/select2.min.js"></script>
<script src="../assests/js/main.js"></script>

</body>
</html>
