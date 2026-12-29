
<?php
session_start();
require_once '../config/db.php';

// Admin authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Delete subscriber
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    try {
        $stmt = $pdo->prepare(
            "DELETE FROM assignment_subscribers WHERE id = ?"
        );
        $stmt->execute([$id]);

        header("Location: subscribers.php?message=deleted");
        exit();

    } catch (PDOException $e) {
        $message = "Unable to delete subscriber.";
        $message_type = "danger";
    }
}

// Success message after deletion
if (isset($_GET['message']) && $_GET['message'] === 'deleted') {
    $message = "Subscriber deleted successfully.";
    $message_type = "success";
}

// Search subscribers by email
$search = trim($_GET['search'] ?? '');

try {
    if ($search !== '') {
        $stmt = $pdo->prepare("
            SELECT * FROM assignment_subscribers
            WHERE email LIKE ?
            ORDER BY id DESC
        ");
        $stmt->execute(["%$search%"]);
        $subscribers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->query("
            SELECT * FROM assignment_subscribers
            ORDER BY id DESC
        ");
        $subscribers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Total subscriber count
    $total_stmt = $pdo->query(
        "SELECT COUNT(*) FROM assignment_subscribers"
    );
    $total_subscribers = $total_stmt->fetchColumn();

} catch (PDOException $e) {
    $subscribers = [];
    $total_subscribers = 0;
    $message = "Database error. Please try again.";
    $message_type = "danger";
}

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    try {
        $rows = $pdo->query("
            SELECT id, name, email, created_at
            FROM assignment_subscribers
            ORDER BY id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="assignment_subscribers.csv"');

        $out = fopen('php://output', 'w');

        fputcsv($out, ['ID', 'Name', 'Email', 'Subscribed At']);

        foreach ($rows as $row) {
            fputcsv($out, $row);
        }

        fclose($out);
        exit();

    } catch (PDOException $e) {
        die("Unable to export subscribers.");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Newsletter Subscribers | CozaStore</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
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
            padding: 3rem;
            min-width: 0;
        }

        .card-stat {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            background-color: #fff;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 180px;
            }

            .main-content {
                padding: 1rem;
            }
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

        <span class="text-uppercase text-muted px-2 mb-2 small">
            Core Menu
        </span>

        <ul class="nav nav-pills flex-column mb-3">

            <li class="nav-item">
                    <a href="dashboard.php" class="nav-link"><i class="fa-solid fa-chart-pie me-3"></i>Dashboard</a>
                </li>
                <li>
                    <a href="manage_customers.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Customers</a>
                </li>
                <li>
                    <a href="manage_products.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Products</a>
                </li>
                <li>
                    <a href="all_orders.php" class="nav-link"><i class="fa-solid fa-receipt me-3"></i>View Orders</a>
                </li>
                <li>
                    <a href="manage_reviews.php" class="nav-link">
                       <i class="fa-solid fa-star me-3"></i>Manage Reviews
                    </a>
                </li>
                <li>
                    <a href="subscribers.php" class="nav-link active"><i class="fa-solid fa-envelope me-3"></i>Subscribers</a>
                </li>
                <li>
                    <a href="add_coupon.php" class="nav-link"><i class="fa-solid fa-ticket me-3"></i>Manage Coupons</a>
                </li>
                <li>
                    <a href="add_product.php" class="nav-link"><i class="fa-solid fa-circle-plus me-3"></i>Add Product</a>
                </li>
                <li>
                    <a href="add_color.php" class="nav-link"><i class="fa-solid fa-palette me-3"></i>Add New Color</a>
                </li>
                <li>
                    <a href="add_size.php" class="nav-link"><i class="fa-solid fa-ruler-combined me-3"></i>Add New Size</a>
                </li>
                <li>
                    <a href="delete_attribute.php" class="nav-link"><i class="fa-solid fa-palette me-3"></i>Delete Size and Color</a>
                </li>
                <li>
                     <a href="contact_messages.php" class="nav-link">
                       <i class="fa-solid fa-envelope me-3"></i>Customers Messages
                     </a>
                </li>

        </ul>

        <hr class="text-muted">

        <a href="logout.php" class="nav-link text-danger">
            <i class="fa-solid fa-arrow-right-from-bracket me-3"></i>Logout
        </a>

    </div>

    <!-- Main Content -->
    <div class="main-content">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

            <div>
                <h1 class="fw-bold text-dark">Newsletter Subscribers</h1>

                <p class="text-muted">
                    Manage assignment newsletter subscriptions.
                </p>
            </div>

            <div class="card card-stat p-3">
                <span class="text-muted small">Total Subscribers</span>
                <h3 class="fw-bold m-0">
                    <?php echo $total_subscribers; ?>
                </h3>
            </div>

        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Search and Export -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

            <form method="GET" class="d-flex gap-2">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search by email..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-search"></i> Search
                </button>

                <a href="subscribers.php" class="btn btn-secondary">
                    Reset
                </a>

            </form>

        </div>

        <!-- Subscribers Table -->
        <div class="card card-stat overflow-hidden">

            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th class="ps-4 py-3">#</th>
                                <th>Name</th>
                                <th>Email Address</th>
                                <th>Subscribed Date</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($subscribers)): ?>

                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    No subscribers found.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($subscribers as $i => $sub): ?>

                                <tr>

                                    <td class="ps-4">
                                        <?php echo $i + 1; ?>
                                    </td>

                                    <td class="fw-semibold">
                                        <?php echo htmlspecialchars($sub['name']); ?>
                                    </td>

                                    <td>
                                        <i class="fa-regular fa-envelope text-primary me-2"></i>
                                        <?php echo htmlspecialchars($sub['email']); ?>
                                    </td>

                                    <td class="text-muted">
                                        <?php echo date('d M Y, h:i A', strtotime($sub['created_at'])); ?>
                                    </td>

                                    <td class="text-end pe-4">

                                        <a
                                            href="edit_subscriber.php?id=<?php echo (int)$sub['id']; ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </a>

                                        <a
                                            href="subscribers.php?delete=<?php echo (int)$sub['id']; ?>"
                                            onclick="return confirm('Delete this subscriber?');"
                                            class="btn btn-sm btn-outline-danger"
                                        >
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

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
