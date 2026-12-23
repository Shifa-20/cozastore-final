
<?php
session_start();
require_once '../../config/db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../customer/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Wishlist count
$wishlist_count = 0;

try {
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        WHERE w.user_id = :user_id AND p.status = 1
    ");
    $count_stmt->execute(['user_id' => $user_id]);
    $wishlist_count = (int)$count_stmt->fetchColumn();
} catch (PDOException $e) {
    $wishlist_count = 0;
}

// Cart count
$cart_count = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity']) ? (int)$item['quantity'] : 1;
    }
}

// Fetch customer's messages
$error = '';

try {
    $stmt = $pdo->prepare("
        SELECT id, name, email, subject, message, created_at
        FROM contact_messages
        WHERE user_id = :user_id
        ORDER BY created_at DESC
    ");

    $stmt->execute(['user_id' => $user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $messages = [];
    $error = "Unable to load your messages. Please try again.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Messages - CozaStore</title>

    <link rel="icon" type="image/png" href="../../assests/images/icons/favicon.png"/>

    <link rel="stylesheet" href="../../assests/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../../assests/fonts/iconic/css/material-design-iconic-font.min.css">
    <link rel="stylesheet" href="../../assests/fonts/linearicons-v1.0.0/icon-font.min.css">
    <link rel="stylesheet" href="../../assests/vendor/animate/animate.css">
    <link rel="stylesheet" href="../../assests/vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" href="../../assests/vendor/animsition/css/animsition.min.css">
    <link rel="stylesheet" href="../../assests/css/util.css">
    <link rel="stylesheet" href="../../assests/css/main.css">

    <style>
        .messages-container {
            background: #f8f9fa;
            min-height: 100vh;
        }

        .message-card {
            background: #fff;
            border-radius: 14px;
            border: 1px solid #eee;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
    </style>
</head>

<body class="animsition">

<!-- Common Header -->
<?php
$show_cart = true;
$show_wishlist = true;
$show_notifications = true;

include_once __DIR__ . '/../../includes/header.php';
?>

<!-- MY MESSAGES -->
<div class="messages-container py-5">
    <div class="container">

        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

            <div>
                <h3 class="fw-bold text-dark">My Messages</h3>
                <p class="text-muted">
                    View the messages you have sent to CozaStore.
                </p>
            </div>

            <a href="profile.php"
               class="btn btn-outline-dark rounded-pill px-4 py-2">
                <i class="fa fa-arrow-left me-2"></i>Back to Profile
            </a>

        </div>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php elseif (!empty($messages)): ?>

            <p class="text-muted mb-3">
                Total Messages:
                <strong><?php echo count($messages); ?></strong>
            </p>

            <?php foreach ($messages as $msg): ?>

                <div class="message-card mb-4 p-4">

                    <div class="d-flex justify-content-between flex-wrap mb-3">

                        <h5 class="fw-bold text-dark mb-2">
                            <?php echo htmlspecialchars($msg['subject']); ?>
                        </h5>

                        <small class="text-muted">
                            <?php echo date(
                                'd M Y, h:i A',
                                strtotime($msg['created_at'])
                            ); ?>
                        </small>

                    </div>

                    <p class="text-muted small mb-2">
                        Sent by:
                        <?php echo htmlspecialchars($msg['name']); ?>
                        (<?php echo htmlspecialchars($msg['email']); ?>)
                    </p>

                    <hr>

                    <p class="mb-0 text-dark" style="white-space: pre-wrap;"><?php
                        echo htmlspecialchars($msg['message']);
                    ?></p>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="text-center bg-white rounded-4 p-5 shadow-sm">

                <i class="fa fa-envelope-o fa-3x text-muted mb-3"></i>

                <h5 class="fw-bold">No Messages Found</h5>

                <p class="text-muted">
                    You haven't sent any messages to us yet.
                </p>

                <a href="contact.php"
                   class="btn btn-dark rounded-pill px-4">
                    Contact Us
                </a>

            </div>

        <?php endif; ?>

    </div>
</div>

<!-- FOOTER -->
<?php include '../../includes/footer.php'; ?>

<div class="btn-back-to-top" id="myBtn">
    <span class="symbol-btn-back-to-top">
        <i class="zmdi zmdi-chevron-up"></i>
    </span>
</div>

<script src="../../assests/vendor/jquery/jquery-3.2.1.min.js"></script>
<script src="../../assests/vendor/animsition/js/animsition.min.js"></script>
<script src="../../assests/vendor/bootstrap/js/popper.js"></script>
<script src="../../assests/vendor/bootstrap/js/bootstrap.min.js"></script>
<script src="../../assests/vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>
<script src="../../assests/js/main.js"></script>

</body>
</html>
