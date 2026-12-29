
<?php
session_start();
require_once '../config/db.php';

// Check customer login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$review_id = (int) ($_GET['id'] ?? 0);

if ($review_id <= 0) {
    die("Invalid review.");
}

// Fetch customer's own review
$stmt = $pdo->prepare("
    SELECT id, product_id, rating, comment
    FROM reviews
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$review_id, $user_id]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    die("Review not found or access denied.");
}

// Generate CSRF token
if (empty($_SESSION['review_csrf_token'])) {
    $_SESSION['review_csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['review_csrf_token'];

// Load common header
require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Your Review | CozaStore</title>

    <!-- CozaStore Stylesheets -->
    <link rel="stylesheet" type="text/css"
          href="../assests/vendor/bootstrap/css/bootstrap.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/fonts/iconic/css/material-design-iconic-font.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/css/util.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/css/main.css">
</head>

<body>

<section class="bg0 p-t-75 p-b-85">
    <div class="container">

        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-7">

                <div class="bor10 p-lr-40 p-t-40 p-b-40">

                    <h3 class="mtext-109 cl2 p-b-30">
                        Edit Your Review
                    </h3>

                    <form method="POST" action="edit_review.php">

                        <input type="hidden" name="review_id"
                               value="<?php echo (int)$review['id']; ?>">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo htmlspecialchars($csrf_token); ?>">

                        <div class="form-group m-b-25">
                            <label class="stext-102 cl3">
                                Update Rating
                            </label>

                            <select name="rating"
                                    class="form-control"
                                    required>

                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?php echo $i; ?>"
                                        <?php echo ((int)$review['rating'] === $i) ? 'selected' : ''; ?>>
                                        <?php echo $i; ?> Stars
                                    </option>
                                <?php endfor; ?>

                            </select>
                        </div>

                        <div class="form-group m-b-30">
                            <label class="stext-102 cl3">
                                Update Comment
                            </label>

                            <textarea name="comment"
                                      class="form-control"
                                      rows="5"
                                      maxlength="2000"
                                      required><?php echo htmlspecialchars($review['comment']); ?></textarea>
                        </div>

                        <button type="submit"
                                class="flex-c-m stext-101 cl0 size-121 bg3 bor1 hov-btn3 p-lr-15 trans-04">
                            Save Changes
                        </button>

                        <a href="product_details.php?id=<?php echo (int)$review['product_id']; ?>"
                           class="flex-c-m stext-101 cl2 size-121 bg8 bor1 hov-btn3 p-lr-15 trans-04 m-t-15">
                            Cancel
                        </a>

                    </form>

                </div>

            </div>
        </div>

    </div>
</section>

<?php
// Load common footer
require_once '../includes/footer.php';
?>

</body>
</html>
