
<?php
session_start();
require_once '../config/db.php';

// Admin security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Generate CSRF token
if (empty($_SESSION['admin_review_csrf'])) {
    $_SESSION['admin_review_csrf'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['admin_review_csrf'];

// Handle admin review actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['admin_review_csrf'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please try again.");
    }

    $review_id = (int)($_POST['review_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {

        if ($review_id <= 0) {
            throw new Exception("Invalid review.");
        }

        if ($action === 'approve' || $action === 'reject') {

            $new_status = ($action === 'approve') ? 'Approved' : 'Rejected';

            $stmt = $pdo->prepare("
                UPDATE reviews
                SET status = ?
                WHERE id = ?
            ");

            $stmt->execute([$new_status, $review_id]);

            if ($stmt->rowCount() > 0) {
                $message = "Review successfully marked as {$new_status}.";
                $message_type = "success";
            } else {
                $message = "Review status is already {$new_status}, or review was not found.";
                $message_type = "warning";
            }

        } elseif ($action === 'delete') {

            $stmt = $pdo->prepare("
                DELETE FROM reviews
                WHERE id = ?
            ");

            $stmt->execute([$review_id]);

            if ($stmt->rowCount() > 0) {
                $message = "Review successfully deleted.";
                $message_type = "success";
            } else {
                $message = "Review not found.";
                $message_type = "warning";
            }

        } else {
            throw new Exception("Invalid action.");
        }

    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Fetch all reviews
try {

    $stmt = $pdo->query("
        SELECT
            r.id,
            r.rating,
            r.comment,
            r.status,
            r.created_at,
            u.first_name,
            u.last_name,
            p.name AS product_name
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        JOIN products p ON r.product_id = p.id
        ORDER BY r.created_at DESC
    ");

    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log("Review fetching error: " . $e->getMessage());

    $reviews = [];
    $message = "Unable to load reviews.";
    $message_type = "danger";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Reviews | Admin Portal</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8f9fa;
        }

        .sidebar {
            width: 260px;
            min-height: 100vh;
            background-color: #1e293b;
            box-shadow: 4px 0 10px rgba(0,0,0,0.05);
        }

        .sidebar .nav-link {
            color: #94a3b8;
            padding: 10px 18px;
            border-radius: 8px;
            margin-bottom: 4px;
            font-weight: 500;
            font-size: 0.95rem;
            text-decoration: none;
            display: block;
        }

        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255,255,255,0.05);
        }

        .sidebar .nav-link.active {
            background-color: #3b82f6;
            color: #fff;
        }

        .main-content {
            flex: 1;
            background-color: #f8fafc;
            padding: 3rem;
            min-width: 0;
        }
    </style>
</head>

<body>

<div class="d-flex">

    <!-- Sidebar -->
    <div class="sidebar p-4 d-flex flex-column text-white">

        <div class="d-flex align-items-center mb-4 px-2">
            <i class="fa-solid fa-store text-primary fs-4 me-3"></i>
            <h4 class="m-0 fw-bold">CozaStore</h4>
        </div>

        <span class="text-uppercase text-muted px-2 mb-2"
              style="font-size: 10px; font-weight: 700;">
            Core Menu
        </span>

        <ul class="nav nav-pills flex-column mb-3">

            <li>
                <a href="dashboard.php" class="nav-link">
                    <i class="fa-solid fa-chart-pie me-3"></i>Dashboard
                </a>
            </li>

            <li>
                <a href="manage_customers.php" class="nav-link">
                    <i class="fa-solid fa-users me-3"></i>Manage Customers
                </a>
            </li>

            <li>
                <a href="manage_products.php" class="nav-link">
                    <i class="fa-solid fa-box-open me-3"></i>Manage Products
                </a>
            </li>

            <li>
                <a href="all_orders.php" class="nav-link">
                    <i class="fa-solid fa-receipt me-3"></i>View Orders
                </a>
            </li>

            <li>
                <a href="manage_reviews.php" class="nav-link active">
                    <i class="fa-solid fa-star me-3"></i>Manage Reviews
                </a>
            </li>

            <li>
                <a href="subscribers.php" class="nav-link">
                    <i class="fa-solid fa-envelope me-3"></i>Subscribers
                </a>
            </li>

            <li>
                <a href="add_coupon.php" class="nav-link">
                    <i class="fa-solid fa-ticket me-3"></i>Manage Coupons
                </a>
            </li>

            <li>
                <a href="add_product.php" class="nav-link">
                    <i class="fa-solid fa-circle-plus me-3"></i>Add Product
                </a>
            </li>

            <li>
                <a href="add_color.php" class="nav-link">
                    <i class="fa-solid fa-palette me-3"></i>Add New Color
                </a>
            </li>

            <li>
                <a href="add_size.php" class="nav-link">
                    <i class="fa-solid fa-ruler-combined me-3"></i>Add New Size
                </a>
            </li>

            <li>
                <a href="delete_attribute.php" class="nav-link">
                    <i class="fa-solid fa-trash me-3"></i>Delete Size and Color
                </a>
            </li>

            <li>
                <a href="contact_messages.php" class="nav-link">
                    <i class="fa-solid fa-envelope me-3"></i>Customers Messages
                </a>
            </li>

        </ul>

        <hr class="text-muted">

        <ul class="nav nav-pills flex-column">
            <li>
                <a href="logout.php" class="nav-link text-danger">
                    <i class="fa-solid fa-arrow-right-from-bracket me-3"></i>Logout
                </a>
            </li>
        </ul>

    </div>

    <!-- Main Content -->
    <div class="main-content">

        <div class="mb-4">
            <h2>Product Review Management</h2>
            <p class="text-muted">
                View customer reviews and approve or reject their feedback.
            </p>
        </div>

        <!-- Messages -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo htmlspecialchars($message_type); ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($message); ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Review Table -->
        <div class="card shadow-sm border-0 rounded-3">

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-dark">
                            <tr>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (!empty($reviews)): ?>

                            <?php foreach ($reviews as $review): ?>

                                <tr>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $review['first_name'] . ' ' . $review['last_name']
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($review['product_name']); ?>
                                    </td>

                                    <td>
                                        <span class="text-warning">
                                            <?php
                                            echo str_repeat('★', (int)$review['rating']);
                                            echo str_repeat('☆', 5 - (int)$review['rating']);
                                            ?>
                                        </span>
                                    </td>

                                    <td style="min-width: 200px;">
                                        <?php
                                        echo nl2br(htmlspecialchars($review['comment']));
                                        ?>
                                    </td>

                                    <td>
                                        <?php if ($review['status'] === 'Approved'): ?>
                                            <span class="badge bg-success">Approved</span>

                                        <?php elseif ($review['status'] === 'Rejected'): ?>
                                            <span class="badge bg-danger">Rejected</span>

                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo date(
                                            'd M Y',
                                            strtotime($review['created_at'])
                                        );
                                        ?>
                                    </td>

                                    <td style="min-width: 190px;">

                                        <!-- Approve -->
                                        <?php if ($review['status'] !== 'Approved'): ?>

                                            <form method="POST" class="d-inline">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?php echo htmlspecialchars($csrf_token); ?>">

                                                <input type="hidden"
                                                       name="review_id"
                                                       value="<?php echo (int)$review['id']; ?>">

                                                <input type="hidden"
                                                       name="action"
                                                       value="approve">

                                                <button type="submit"
                                                        class="btn btn-sm btn-success mb-1">
                                                    Approve
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                        <!-- Reject -->
                                        <?php if ($review['status'] !== 'Rejected'): ?>

                                            <form method="POST" class="d-inline">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?php echo htmlspecialchars($csrf_token); ?>">

                                                <input type="hidden"
                                                       name="review_id"
                                                       value="<?php echo (int)$review['id']; ?>">

                                                <input type="hidden"
                                                       name="action"
                                                       value="reject">

                                                <button type="submit"
                                                        class="btn btn-sm btn-warning mb-1">
                                                    Reject
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                        <!-- Delete -->
                                        <form method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete this review?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?php echo htmlspecialchars($csrf_token); ?>">

                                            <input type="hidden"
                                                   name="review_id"
                                                   value="<?php echo (int)$review['id']; ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="delete">

                                            <button type="submit"
                                                    class="btn btn-sm btn-danger mb-1">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    No customer reviews found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
