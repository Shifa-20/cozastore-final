
<?php

use PHPMailer\PHPMailer\PHPMailer;

session_start();

require_once '../config/db.php';

require_once '../config/email_config.php';

require_once '../PHPMailer/Exception.php';
require_once '../PHPMailer/PHPMailer.php';
require_once '../PHPMailer/SMTP.php';
// Get customer session
$user_id = $_SESSION['user_id'] ?? null;

// Wishlist counter
$wishlist_count = 0;

if ($user_id !== null) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM wishlist w
            JOIN products p ON w.product_id = p.id
            WHERE w.user_id = :user_id AND p.status = 1
        ");
        $stmt->execute([':user_id' => $user_id]);
        $wishlist_count = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        $wishlist_count = 0;
    }
}

// Cart counter
$cart_count = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity'])
            ? (int)$item['quantity'] : 1;
    }
}
$message = "";
$message_type = "";

// Validate that the return destination belongs to this website
function getSafeReturn($url) {
    $url = trim($url ?? '');

    if ($url === '') {
        return '';
    }

    // Reject external URLs and unsafe paths
    if (
        preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) ||
        strpos($url, '//') === 0 ||
        strpos($url, '\\') !== false
    ) {
        return '';
    }

    $parts = parse_url($url);

    if ($parts === false || empty($parts['path'])) {
        return '';
    }

    $path = rawurldecode($parts['path']);

    if (
        strpos($path, '//') !== false ||
        preg_match('#(^|/)\.\.?(/|$)#', $path)
    ) {
        return '';
    }

    return $url;
}

// Preserve redirect information from GET or POST
$redirect = (
    ($_POST['redirect'] ?? $_GET['redirect'] ?? '') === 'checkout'
) ? 'checkout' : '';

$return_url = getSafeReturn(
    $_POST['return'] ?? $_GET['return'] ?? ''
);

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
        $message_type = "danger";

    } else {
        try {
            $sql = "SELECT * FROM users WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {

                if ($user['status'] == 1) {

                    // Store customer information in session
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['user_email'] = $user['email'];
                    // Send login notification email
try {

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;

    // Sender details
    $mail->setFrom(ADMIN_EMAIL, ADMIN_NAME);

    // Customer email
    $mail->addAddress(
        $user['email'],
        $user['first_name'] . ' ' . $user['last_name']
    );

    // Email content
    $mail->isHTML(true);
    $mail->Subject = 'New Login to Your CozaStore Account';

    $mail->Body = "
        <h2>Hello " . htmlspecialchars($user['first_name']) . "!</h2>

        <p>You have successfully logged in to your CozaStore account.</p>

        <p>If this login was made by you, no action is required.</p>

        <p>If you do not recognize this activity, please change your password.</p>

        <br>
        <p>Regards,<br>CozaStore Team</p>
    ";

    $mail->AltBody = "Hello " . $user['first_name'] . "!
    You have successfully logged in to your CozaStore account.
    If this was not you, please change your password.";

    $mail->send();

} catch (\Throwable $e) {

    // Log email error without interrupting login
    error_log("Login notification email error: " . $e->getMessage());

}
                    // Return to the original destination
                    if ($redirect === 'checkout') {
                        header("Location: checkout.php");
                    } elseif ($return_url !== '') {
                        header("Location: ../" . ltrim($return_url, '/'));
                    } else {
                        header("Location: ../frontend/php/index.php");
                    }

                    exit();

                } else {
                    $message = "Your account has been deactivated.";
                    $message_type = "danger";
                }

            } else {
                $message = "Invalid email or password!";
                $message_type = "danger";
            }

        } catch (PDOException $e) {
            $message = "Unable to login. Please try again.";
            $message_type = "danger";
        }
    }
}

// Build the Register link while preserving the destination
$register_params = [];

if ($redirect === 'checkout') {
    $register_params['redirect'] = 'checkout';
} elseif ($return_url !== '') {
    $register_params['return'] = $return_url;
}

$register_link = 'register.php';

if (!empty($register_params)) {
    $register_link .= '?' . http_build_query($register_params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login</title>

    <link rel="icon" type="image/png" href="../assests/images/icons/favicon.png">

<link rel="stylesheet" href="../assests/vendor/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="../assests/fonts/iconic/css/material-design-iconic-font.min.css">
<link rel="stylesheet" href="../assests/fonts/linearicons-v1.0.0/icon-font.min.css">
<link rel="stylesheet" href="../assests/vendor/animate/animate.css">
<link rel="stylesheet" href="../assests/vendor/css-hamburgers/hamburgers.min.css">
<link rel="stylesheet" href="../assests/vendor/animsition/css/animsition.min.css">
<link rel="stylesheet" href="../assests/css/util.css">
<link rel="stylesheet" href="../assests/css/main.css">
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
                    <a href="../frontend/php/contact.php" class="flex-c-m trans-04 p-lr-25">
                        Help & FAQs
                    </a>
                </div>

            </div>
        </div>

        <!-- Main Navigation -->
        <div class="wrap-menu-desktop">
            <nav class="limiter-menu-desktop container">

                <!-- Logo -->
                <a href="../frontend/php/index.php" class="logo">
                    <img src="../assests/images/icons/logo-01.png" alt="Logo">
                </a>

                <!-- Menu -->
                <div class="menu-desktop">
                    <ul class="main-menu">

                        <li>
                            <a href="../frontend/php/index.php">Home</a>
                        </li>

                        <li>
                            <a href="../frontend/php/product.php">Shop</a>
                        </li>

                        <li>
                            <a href="../frontend/php/blog.php">Blog</a>
                        </li>

                        <li>
                            <a href="../frontend/php/about.php">About</a>
                        </li>

                        <li>
                            <a href="../frontend/php/contact.php">Contact</a>
                        </li>

                    </ul>
                </div>

                <!-- Header Icons -->
                <div class="wrap-icon-header flex-w flex-r-m">

                    <div class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart"
                         data-notify="<?php echo $cart_count; ?>">
                        <i class="zmdi zmdi-shopping-cart"></i>
                    </div>

                    <a href="../frontend/php/wishlist.php"
                       class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti"
                       data-notify="<?php echo $wishlist_count; ?>">
                        <i class="zmdi zmdi-favorite-outline"></i>
                    </a>

                </div>

            </nav>
        </div>

    </div>
</header>
<!-- Cart -->
<div class="wrap-header-cart js-panel-cart">
    <div class="s-full js-hide-cart"></div>

    <div class="header-cart flex-col-l p-l-65 p-r-25">

        <div class="header-cart-title flex-w flex-sb-m p-b-8">
            <span class="mtext-103 cl2">Your Cart</span>

            <div class="fs-35 lh-10 cl2 p-lr-5 pointer hov-cl1 trans-04 js-hide-cart">
                <i class="zmdi zmdi-close"></i>
            </div>
        </div>

        <div class="header-cart-content flex-w js-pscroll">

            <ul class="header-cart-wrapitem w-full">
                <?php
                $total_price = 0;

                if (!empty($_SESSION['cart'])):
                    foreach ($_SESSION['cart'] as $cart_item):

                        try {
                            $stmt = $pdo->prepare("
                                SELECT name, price, image
                                FROM products
                                WHERE id = :id
                            ");
                            $stmt->execute([
                                'id' => $cart_item['product_id']
                            ]);
                            $db_prod = $stmt->fetch(PDO::FETCH_ASSOC);
                        } catch (Exception $e) {
                            $db_prod = false;
                        }

                        if ($db_prod):
                            $subtotal = $db_prod['price'] * $cart_item['quantity'];
                            $total_price += $subtotal;
                ?>

                    <li class="header-cart-item flex-w flex-t m-b-12">

                        <div class="header-cart-item-img">
                            <img src="../uploads/products/<?php echo rawurlencode(trim($db_prod['image'])); ?>"
                                 alt="Product Image">
                        </div>

                        <div class="header-cart-item-txt p-t-8">

                            <a href="product_details.php?id=<?php echo (int)$cart_item['product_id']; ?>"
                               class="header-cart-item-name m-b-18 hov-cl1 trans-04">
                                <?php echo htmlspecialchars($db_prod['name']); ?>
                            </a>

                            <span class="header-cart-item-info">
                                <?php echo (int)$cart_item['quantity']; ?>
                                x $<?php echo number_format($db_prod['price'], 2); ?>
                            </span>

                        </div>

                    </li>

                <?php
                        endif;
                    endforeach;
                else:
                ?>

                    <li class="text-center p-t-20 p-b-20 text-muted">
                        Your cart is currently empty.
                    </li>

                <?php endif; ?>
            </ul>

            <div class="header-cart-total w-full p-tb-40">
                Total: $<?php echo number_format($total_price, 2); ?>
            </div>

            <div class="header-cart-buttons flex-w w-full">

                <a href="../frontend/php/shoping-cart.php"
                   class="flex-c-m stext-101 cl0 size-107 bg3 bor2 hov-btn3 p-lr-15 trans-04 m-r-8 m-b-10">
                    View Cart
                </a>

                <a href="checkout.php"
                   class="flex-c-m stext-101 cl0 size-107 bg3 bor2 hov-btn3 p-lr-15 trans-04 m-b-10">
                    Check Out
                </a>

            </div>

        </div>
    </div>
</div>

<div class="bg0 p-t-75 p-b-85">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="bor10 p-lr-30 p-t-40 p-b-30">

                    <h4 class="mtext-109 cl2 p-b-30 text-center">
                        Customer Login
                    </h4>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>" role="alert">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST">

                        <input type="hidden" name="redirect"
                               value="<?php echo htmlspecialchars($redirect); ?>">

                        <input type="hidden" name="return"
                               value="<?php echo htmlspecialchars($return_url); ?>">

                        <div class="bor8 m-b-20">
                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="email" name="email"
                                   placeholder="Your Email Address" required>
                        </div>

                        <div class="bor8 m-b-20">
                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="password" name="password"
                                   placeholder="Password" required>
                        </div>

                        <button type="submit"
                                class="flex-c-m stext-101 cl0 size-121 bg3 bor1 hov-btn3 p-lr-15 trans-04 w-100">
                            Sign In
                        </button>

                    </form>

                    <div class="text-center p-t-20">
                        <span class="stext-107 cl6">
                            Don't have an account?
                        </span>
                        <a href="<?php echo htmlspecialchars($register_link); ?>"
                           class="stext-107 cl1 hov-cl1">
                            Register here
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<?php include '../includes/footer.php'; ?>

<!-- Back to Top -->
<div class="btn-back-to-top" id="myBtn">
    <span class="symbol-btn-back-to-top">
        <i class="zmdi zmdi-chevron-up"></i>
    </span>
</div>
<script src="../assests/vendor/jquery/jquery-3.2.1.min.js"></script>
<script src="../assests/vendor/animsition/js/animsition.min.js"></script>
<script src="../assests/vendor/bootstrap/js/popper.js"></script>
<script src="../assests/vendor/bootstrap/js/bootstrap.min.js"></script>
<script src="../assests/vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>
<script src="../assests/js/main.js"></script>
</body>
</html>
