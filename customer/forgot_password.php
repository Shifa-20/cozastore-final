
<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

session_start();

require_once '../config/db.php';
require_once '../config/email_config.php';
require_once '../PHPMailer/Exception.php';
require_once '../PHPMailer/PHPMailer.php';
require_once '../PHPMailer/SMTP.php';

// User session
$user_id = $_SESSION['user_id'] ?? null;

$message = '';
$message_type = '';

// Cart counter
$cart_count = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity'])
            ? (int)$item['quantity']
            : 1;
    }
}

// Wishlist counter
$wishlist_count = 0;

if ($user_id !== null) {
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
}


// Process forgot password form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = filter_var(
        trim($_POST['email'] ?? ''),
        FILTER_VALIDATE_EMAIL
    );

    if (!$email || strlen($email) > 150) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } else {

        try {

            // Check whether customer exists
            $stmt = $pdo->prepare(
                "SELECT email FROM users WHERE email = :email LIMIT 1"
            );

            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Same message for existing and non-existing accounts
            $message = "If an account exists with this email, a password reset link will be sent.";
            $message_type = "success";

            if ($user) {

                // Generate secure random token
                $token = bin2hex(random_bytes(32));

                // Hash token before storing
                $tokenHash = hash('sha256', $token);

                // Token expires after 30 minutes
                $expiresAt = date('Y-m-d H:i:s', time() + 1800);

                // Invalidate previous unused tokens
                $update = $pdo->prepare(
                    "UPDATE password_resets
                     SET used_at = NOW()
                     WHERE email = :email AND used_at IS NULL"
                );

                $update->execute(['email' => $email]);

                // Store new reset token
                $insert = $pdo->prepare(
                    "INSERT INTO password_resets
                     (email, token_hash, expires_at)
                     VALUES (:email, :token_hash, :expires_at)"
                );

                $insert->execute([
                    'email' => $email,
                    'token_hash' => $tokenHash,
                    'expires_at' => $expiresAt
                ]);

                // LOCAL reset link for XAMPP testing
                $resetLink = 'http://localhost/cozastore-master/cozastore-master/customer/reset_password.php?token='
                    . urlencode($token);

                // Send reset email
                try {

                    $mail = new PHPMailer(true);

                    $mail->isSMTP();
                    $mail->Host = SMTP_HOST;
                    $mail->SMTPAuth = true;
                    $mail->Username = SMTP_USERNAME;
                    $mail->Password = SMTP_PASSWORD;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = SMTP_PORT;

                    $mail->setFrom(ADMIN_EMAIL, ADMIN_NAME);
                    $mail->addAddress($email);

                    $mail->isHTML(true);
                    $mail->Subject = 'CozaStore Password Reset';

                    $safeResetLink = htmlspecialchars(
                        $resetLink,
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    $mail->Body = <<<HTML
                    <h2>Reset Your CozaStore Password</h2>

                    <p>We received a request to reset your password.</p>

                    <p>
                        <a href="{$safeResetLink}">
                            RESET PASSWORD
                        </a>
                    </p>

                    <p>This link expires in 30 minutes and can only be used once.</p>

                    <p>If you did not request this, ignore this email.</p>

                    <p>Regards,<br>CozaStore Support Team</p>
                    HTML;

                    $mail->AltBody = "Reset your CozaStore password using this link:
                    {$resetLink}
                    This link expires in 30 minutes.";

                    $mail->send();

                } catch (Exception $e) {

    $message = "Email Error: " . $e->getMessage();
    $message_type = "error";

    error_log(
        "Password reset email error: " . $e->getMessage()
    );
}
            }

        } catch (PDOException $e) {

            error_log(
                "Password reset error: " . $e->getMessage()
            );

            $message = "Something went wrong. Please try again later.";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <title>Forgot Password - CozaStore</title>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="icon" type="image/png"
          href="../assests/images/icons/favicon.png">

    <link rel="stylesheet" type="text/css"
          href="../assests/vendor/bootstrap/css/bootstrap.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/fonts/iconic/css/material-design-iconic-font.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/fonts/linearicons-v1.0.0/icon-font.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/vendor/animate/animate.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/vendor/css-hamburgers/hamburgers.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/vendor/animsition/css/animsition.min.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/css/util.css">

    <link rel="stylesheet" type="text/css"
          href="../assests/css/main.css">

</head>


<body class="animsition">

    <!-- Header -->
    <header>

        <div class="container-menu-desktop">

            <!-- Topbar -->
            <div class="top-bar">

                <div class="content-topbar flex-sb-m h-full container">

                    <div class="left-top-bar">
                        Free shipping for standard order over $100
                    </div>

                    <div class="right-top-bar flex-w h-full">

                        <a href="../frontend/php/contact.php"
                           class="flex-c-m trans-04 p-lr-25">
                            Help & FAQs
                        </a>

                        <a href="<?php echo ($user_id !== null)
                            ? '../frontend/php/profile.php'
                            : 'login.php'; ?>"
                           class="flex-c-m trans-04 p-lr-25">
                            My Account
                        </a>

                    </div>

                </div>

            </div>


            <!-- Desktop Menu -->
            <div class="wrap-menu-desktop">

                <nav class="limiter-menu-desktop container">

                    <!-- Logo -->
                    <a href="../frontend/php/index.php" class="logo">

                        <img src="../assests/images/icons/logo-01.png"
                             alt="IMG-LOGO">

                    </a>


                    <!-- Navigation -->
                    <div class="menu-desktop">

                        <ul class="main-menu">

                            <li>
                                <a href="../frontend/php/index.php">
                                    Home
                                </a>
                            </li>

                            <li>
                                <a href="../frontend/php/product.php">
                                    Shop
                                </a>
                            </li>

                            <li>
                                <a href="../frontend/php/blog.php">
                                    Blog
                                </a>
                            </li>

                            <li>
                                <a href="../frontend/php/about.php">
                                    About
                                </a>
                            </li>

                            <li>
                                <a href="../frontend/php/contact.php">
                                    Contact
                                </a>
                            </li>

                        </ul>

                    </div>


                    <!-- Header Icons -->
                    <div class="wrap-icon-header flex-w flex-r-m">

                        <a href="../frontend/php/shoping-cart.php"
                           class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11"
                           style="font-size: 22px;">

                            <i class="zmdi zmdi-shopping-cart"></i>

                        </a>


                        <a href="../frontend/php/wishlist.php"
                           class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti"
                           data-notify="<?php echo $wishlist_count; ?>">

                            <i class="zmdi zmdi-favorite-outline"></i>

                        </a>


                        <a href="<?php echo ($user_id !== null)
                            ? '../frontend/php/profile.php'
                            : 'login.php'; ?>"
                           class="icon-header-item cl2 hov-cl1 trans-04 p-l-5 p-r-11"
                           style="font-size: 24px;">

                            <i class="zmdi zmdi-account"></i>

                        </a>

                    </div>

                </nav>

            </div>

        </div>

    </header>


    <!-- Forgot Password Form -->
    <section class="bg0 p-t-104 p-b-116">

        <div class="container">

            <div class="flex-w flex-tr">

                <div class="size-210 bor10 p-lr-70 p-t-55 p-b-70 respon1 m-lr-auto">

                    <h4 class="mtext-105 cl2 txt-center p-b-30">
                        Forgot Password
                    </h4>


                    <!-- Success and Error Messages -->
                    <?php if ($message !== ''): ?>

                        <div class="alert <?php echo $message_type === 'success'
                            ? 'alert-success'
                            : 'alert-danger'; ?>">

                            <?php
                            echo htmlspecialchars(
                                $message,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>

                        </div>

                    <?php endif; ?>


                    <!-- Email Form -->
                    <form method="POST" action="forgot_password.php">

                        <div class="bor8 m-b-20">

                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="email"
                                   name="email"
                                   placeholder="Enter your registered email"
                                   maxlength="150"
                                   required>

                        </div>


                        <button type="submit"
                                class="flex-c-m stext-101 cl0 size-121 bg3 bor1 hov-btn3 p-lr-15 trans-04 w-100">

                            Send Reset Link

                        </button>

                    </form>


                    <div class="text-center m-t-20">

                        <a href="login.php">
                            Back to Login
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>


    <!-- Back to Top -->
    <div class="btn-back-to-top" id="myBtn">

        <span class="symbol-btn-back-to-top">
            <i class="zmdi zmdi-chevron-up"></i>
        </span>

    </div>


    <!-- JavaScript -->
    <script src="../assests/vendor/jquery/jquery-3.2.1.min.js"></script>

    <script src="../assests/vendor/animsition/js/animsition.min.js"></script>

    <script src="../assests/vendor/bootstrap/js/popper.js"></script>

    <script src="../assests/vendor/bootstrap/js/bootstrap.min.js"></script>

    <script src="../assests/js/main.js"></script>

</body>
</html>
