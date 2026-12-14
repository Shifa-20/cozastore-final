
<?php
session_start();
require_once '../config/db.php';

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Get subscriber ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid subscriber ID.");
}

// Fetch subscriber
$stmt = $pdo->prepare(
    "SELECT * FROM assignment_subscribers WHERE id = ?"
);
$stmt->execute([$id]);
$subscriber = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subscriber) {
    die("Subscriber not found.");
}

// Update subscriber
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($name === '' || strlen($name) > 100) {
        $message = "Please enter a valid name (maximum 100 characters).";
        $message_type = "danger";

    } elseif (
        strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $message = "Please enter a valid email address.";
        $message_type = "danger";

    } else {
        try {
            $update = $pdo->prepare("
                UPDATE assignment_subscribers
                SET name = ?, email = ?
                WHERE id = ?
            ");

            $update->execute([$name, $email, $id]);

            header("Location: subscribers.php?message=updated");
            exit();

        } catch (PDOException $e) {

            if ($e->getCode() == '23000') {
                $message = "This email address is already subscribed.";
            } else {
                $message = "Unable to update subscriber.";
            }

            $message_type = "danger";
        }
    }

    $subscriber['name'] = $name;
    $subscriber['email'] = $email;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Subscriber | CozaStore</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

    <div class="card shadow-sm mx-auto" style="max-width: 600px;">

        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Edit Newsletter Subscriber</h4>
        </div>

        <div class="card-body">

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Name</label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($subscriber['name']); ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        maxlength="150"
                        value="<?php echo htmlspecialchars($subscriber['email']); ?>"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Changes
                </button>

                <a href="subscribers.php" class="btn btn-secondary">
                    Cancel
                </a>

            </form>

        </div>

    </div>

</div>

</body>
</html>
