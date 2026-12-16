
<?php

use PHPMailer\PHPMailer\PHPMailer;

session_start();
require_once '../config/db.php';

require_once '../config/email_config.php';

require_once '../PHPMailer/Exception.php';
require_once '../PHPMailer/PHPMailer.php';
require_once '../PHPMailer/SMTP.php';

$message = "";
$message_type = "";

// Validate the return destination
function getSafeReturn($url) {
    $url = trim($url ?? '');

    if ($url === '') {
        return '';
    }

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

// Preserve destination from GET or POST
$redirect = (
    ($_POST['redirect'] ?? $_GET['redirect'] ?? '') === 'checkout'
) ? 'checkout' : '';

$return_url = getSafeReturn(
    $_POST['return'] ?? $_GET['return'] ?? ''
);

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $mobile     = trim($_POST['mobile'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (
        empty($first_name) || empty($last_name) ||
        empty($email) || empty($mobile) || empty($password)
    ) {
        $message = "All fields are required!";
        $message_type = "danger";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "danger";

    } else {
        try {
            // Check whether email or mobile already exists
            $check_sql = "SELECT id FROM users
                          WHERE email = :email OR mobile = :mobile";

            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([
                'email' => $email,
                'mobile' => $mobile
            ]);

            if ($check_stmt->fetch()) {
                $message = "Email or Mobile number is already registered!";
                $message_type = "danger";

            } else {
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $insert_sql = "INSERT INTO users
                    (first_name, last_name, email, mobile, password, status)
                    VALUES
                    (:first_name, :last_name, :email, :mobile, :password, 1)";

                $insert_stmt = $pdo->prepare($insert_sql);

                
$insert_stmt->execute([
    'first_name' => $first_name,
    'last_name' => $last_name,
    'email' => $email,
    'mobile' => $mobile,
    'password' => $hashed_password
]);

// Send welcome email to newly registered customer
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

    // Customer email address
    $mail->addAddress($email, $first_name . ' ' . $last_name);

    // Email content
    
    // Attractive CozaStore Welcome Email
    $mail->isHTML(true);
    $mail->Subject = 'Welcome to CozaStore!';

    $safeFirstName = htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8');
    $safeLastName = htmlspecialchars($last_name, ENT_QUOTES, 'UTF-8');

    $mail->Body = <<<HTML
    <div style="background:#f4f4f4;padding:30px;font-family:Arial,sans-serif;">
        <div style="max-width:600px;margin:auto;background:#ffffff;border-radius:8px;overflow:hidden;">

            <div style="background:#222222;padding:25px;text-align:center;">
                <h1 style="color:#ffffff;margin:0;letter-spacing:3px;">COZASTORE</h1>
                <p style="color:#cccccc;margin:8px 0 0;">FASHION • STYLE • COMFORT</p>
            </div>

            <div style="padding:35px 30px;">
                <h2 style="color:#222222;">Welcome to CozaStore!</h2>

                <p style="color:#555555;">Hello {$safeFirstName} {$safeLastName},</p>

                <p style="color:#555555;line-height:1.8;">
                    Thank you for joining CozaStore!
                    Your account has been successfully created.
                </p>

                <p style="color:#555555;line-height:1.8;">
                    We're excited to have you as part of our shopping community.
                    Explore our collection and discover styles you'll love.
                </p>

                <div style="text-align:center;margin:30px 0;">
                    <a href="https://cozastore.site.je/"
                       style="background:#222222;color:#ffffff;text-decoration:none;
                       padding:14px 30px;display:inline-block;border-radius:4px;
                       font-weight:bold;">
                        START SHOPPING
                    </a>
                </div>

                <p style="color:#555555;line-height:1.7;">
                    Happy Shopping!<br>
                    <strong>CozaStore Support Team</strong>
                </p>
            </div>

            <div style="background:#222222;padding:20px;text-align:center;">
                <p style="color:#ffffff;margin:0;">Thank you for choosing CozaStore!</p>
                <p style="color:#aaaaaa;font-size:12px;margin-bottom:0;">
                    This is an automated welcome email.
                </p>
            </div>

        </div>
    </div>
    HTML;

    $mail->AltBody = "Welcome to CozaStore, $first_name $last_name!\n\nYour account has been successfully created.\n\nExplore our collection at https://cozastore.site.je/\n\nHappy Shopping!\nCozaStore Support Team";

    $mail->send();


} catch (\Throwable $e) {

    error_log("Welcome email error: " . $e->getMessage());

}

// Automatically log in the new customer
$new_user_id = $pdo->lastInsertId();

session_regenerate_id(true);

$_SESSION['user_id'] = $new_user_id;
$_SESSION['user_name'] = $first_name . ' ' . $last_name;
$_SESSION['user_email'] = $email;


                // Automatically log in the new customer
                $new_user_id = $pdo->lastInsertId();

                session_regenerate_id(true);

                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                $_SESSION['user_email'] = $email;

                // Return to the original destination
                if ($redirect === 'checkout') {
                    header("Location: checkout.php");
                } elseif ($return_url !== '') {
                    header("Location: ../" . ltrim($return_url, '/'));
                } else {
                    header("Location: ../frontend/php/index.php");
                }

                exit();
            }

        } catch (PDOException $e) {
            $message = "Unable to complete registration. Please try again.";
            $message_type = "danger";
        }
    }
}

// Build Login link while preserving destination
$login_params = [];

if ($redirect === 'checkout') {
    $login_params['redirect'] = 'checkout';
} elseif ($return_url !== '') {
    $login_params['return'] = $return_url;
}

$login_link = 'login.php';

if (!empty($login_params)) {
    $login_link .= '?' . http_build_query($login_params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration</title>

    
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

        <div class="wrap-menu-desktop">
            <nav class="limiter-menu-desktop container">
                <a href="../frontend/php/index.php" class="logo">
                    <img src="../assests/images/icons/logo-01.png" alt="Logo">
                </a>

                <div class="menu-desktop">
                    <ul class="main-menu">
                        <li><a href="../frontend/php/index.php">Home</a></li>
                        <li><a href="../frontend/php/product.php">Shop</a></li>
                        <li><a href="../frontend/php/blog.php">Blog</a></li>
                        <li><a href="../frontend/php/about.php">About</a></li>
                        <li><a href="../frontend/php/contact.php">Contact</a></li>
                    </ul>
                </div>
            </nav>
        </div>
    </div>
</header>

<!-- Registration Form -->
<div class="bg0 p-t-75 p-b-85">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="bor10 p-lr-30 p-t-40 p-b-30">

                    <h4 class="mtext-109 cl2 p-b-30 text-center">
                        Customer Registration
                    </h4>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>" role="alert">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="POST">

                        <input type="hidden" name="redirect"
                               value="<?php echo htmlspecialchars($redirect); ?>">

                        <input type="hidden" name="return"
                               value="<?php echo htmlspecialchars($return_url); ?>">

                        <div class="bor8 m-b-20">
                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="text" name="first_name"
                                   placeholder="First Name" required>
                        </div>

                        <div class="bor8 m-b-20">
                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="text" name="last_name"
                                   placeholder="Last Name" required>
                        </div>

                        <div class="bor8 m-b-20">
                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="email" name="email"
                                   placeholder="Email Address" required>
                        </div>

                        <div class="bor8 m-b-20">
                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="text" name="mobile"
                                   placeholder="Mobile Number" required>
                        </div>

                        <div class="bor8 m-b-20">
                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="password" name="password"
                                   placeholder="Password" required>
                        </div>

                        <button type="submit"
                                class="flex-c-m stext-101 cl0 size-121 bg3 bor1 hov-btn3 p-lr-15 trans-04 w-100">
                            Register
                        </button>

                    </form>

                    <div class="text-center p-t-20">
                        <span class="stext-107 cl6">
                            Already have an account?
                        </span>
                        <a href="<?php echo htmlspecialchars($login_link); ?>"
                           class="stext-107 cl1 hov-cl1">
                            Login here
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

