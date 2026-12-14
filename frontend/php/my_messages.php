
<?php
session_start();
require_once '../../config/db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../customer/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch customer's messages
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

    <link rel="stylesheet" href="../../assests/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../../assests/css/util.css">
    <link rel="stylesheet" href="../../assests/css/main.css">
</head>

<body>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h3 class="fw-bold">My Messages</h3>
            <p class="text-muted">
                View the messages you have sent to CozaStore.
            </p>
        </div>

        <a href="profile.php"
           class="btn btn-outline-dark rounded-pill px-4">
            <i class="fa fa-arrow-left me-2"></i>Back to Profile
        </a>
    </div>

    <?php if (isset($error)): ?>

        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php elseif (!empty($messages)): ?>

        <p class="text-muted mb-3">
            Total Messages: <strong><?php echo count($messages); ?></strong>
        </p>

        <?php foreach ($messages as $msg): ?>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">

                    <div class="d-flex justify-content-between flex-wrap mb-3">
                        <h5 class="fw-bold mb-2">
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

                    <p class="mb-0" style="white-space: pre-wrap;"><?php
                        echo htmlspecialchars($msg['message']);
                    ?></p>

                </div>
            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="text-center bg-light rounded-4 p-5">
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

<?php include '../../includes/footer.php'; ?>

<script src="../../assests/vendor/jquery/jquery-3.2.1.min.js"></script>
<script src="../../assests/vendor/bootstrap/js/bootstrap.min.js"></script>
<script src="../../assests/js/main.js"></script>

</body>
</html>
