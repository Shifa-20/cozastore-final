
<?php

$show_cart = $show_cart ?? true;
$show_wishlist = $show_wishlist ?? true;
$show_notifications = $show_notifications ?? true;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database connection if not already loaded
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/db.php';
}

// Identify project base URL
$script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$script_dir = rtrim($script_dir, '/');

if (preg_match('#/frontend/php$#', $script_dir)) {
    $project_base = preg_replace('#/frontend/php$#', '', $script_dir);
} elseif (preg_match('#/customer$#', $script_dir)) {
    $project_base = preg_replace('#/customer$#', '', $script_dir);
} else {
    $project_base = $script_dir;
}

$project_base = rtrim($project_base, '/');

// Common page links
$home_url = $project_base . '/frontend/php/index.php';
$shop_url = $project_base . '/frontend/php/product.php';
$blog_url = $project_base . '/frontend/php/blog.php';
$about_url = $project_base . '/frontend/php/about.php';
$contact_url = $project_base . '/frontend/php/contact.php';
$profile_url = $project_base . '/frontend/php/profile.php';
$wishlist_url = $project_base . '/frontend/php/wishlist.php';
$cart_url = $project_base . '/frontend/php/shoping-cart.php';
$login_url = $project_base . '/customer/login.php';
$my_orders_url = $project_base . '/customer/my-orders.php';
$notification_url = $project_base . '/customer/open_notification.php';

// Customer information
$user_id = $_SESSION['user_id'] ?? null;

// Hide account and profile only on login and register pages
$current_page = basename($_SERVER['PHP_SELF']);

$hide_account = in_array($current_page, [
    'login.php',
    'register.php'
], true);

// Account link destination
$account_url = ($user_id !== null) ? $profile_url : $login_url;

// Cart count
$cart_count = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity'])
            ? (int) $item['quantity']
            : 1;
    }
}

// Wishlist count
$wishlist_count = 0;

// Notification information
$notification_count = 0;
$notifications = [];

// Fetch customer-specific information only when logged in
if ($user_id !== null) {
    try {

        // Wishlist count
        $wishlist_stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM wishlist
            WHERE user_id = :user_id
        ");

        $wishlist_stmt->execute(['user_id' => $user_id]);
        $wishlist_count = (int) $wishlist_stmt->fetchColumn();

        // Count unread notifications
        $notification_stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM notifications
            WHERE user_id = :user_id
            AND is_read = 0
        ");

        $notification_stmt->execute(['user_id' => $user_id]);
        $notification_count = (int) $notification_stmt->fetchColumn();

        // Fetch unread notifications only
        $notification_list_stmt = $pdo->prepare("
            SELECT id, order_id, message, is_read, created_at
            FROM notifications
            WHERE user_id = :user_id
            AND is_read = 0
            ORDER BY created_at DESC
            LIMIT 5
        ");

        $notification_list_stmt->execute(['user_id' => $user_id]);
        $notifications = $notification_list_stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Header data error: " . $e->getMessage());
    }
}
?>

<!-- COMMON HEADER -->
<header class="header-v4">

    <div class="container-menu-desktop">

        <!-- Topbar -->
        <div class="top-bar">
            <div class="content-topbar flex-sb-m h-full container">

                <div class="left-top-bar">
                    Free shipping for standard order over $100
                </div>

                <div class="right-top-bar flex-w h-full">

                    <a href="<?php echo htmlspecialchars($contact_url); ?>"
                       class="flex-c-m trans-04 p-lr-25">
                        Help & FAQs
                    </a>

                    <?php if (!$hide_account): ?>

                        <a href="<?php echo htmlspecialchars($account_url); ?>"
                           class="flex-c-m trans-04 p-lr-25">
                            My Account
                        </a>

                    <?php endif; ?>

                </div>
            </div>
        </div>

        <!-- Desktop Navigation -->
        <div class="wrap-menu-desktop how-shadow1">

            <nav class="limiter-menu-desktop container">

                <!-- Logo -->
                <a href="<?php echo htmlspecialchars($home_url); ?>"
                   class="logo">

                    <img src="<?php echo htmlspecialchars($project_base); ?>/assests/images/icons/logo-01.png"
                         alt="IMG-LOGO">

                </a>

                <!-- Menu -->
                <div class="menu-desktop">

                    <ul class="main-menu">

                        <li>
                            <a href="<?php echo htmlspecialchars($home_url); ?>">Home</a>
                        </li>

                        <li>
                            <a href="<?php echo htmlspecialchars($shop_url); ?>">Shop</a>
                        </li>

                        <li>
                            <a href="<?php echo htmlspecialchars($blog_url); ?>">Blog</a>
                        </li>

                        <li>
                            <a href="<?php echo htmlspecialchars($about_url); ?>">About</a>
                        </li>

                        <li>
                            <a href="<?php echo htmlspecialchars($contact_url); ?>">Contact</a>
                        </li>

                    </ul>

                </div>

                <!-- Header Icons -->
                <div class="wrap-icon-header flex-w flex-r-m">

                    <?php if ($show_cart): ?>

                        <!-- Cart -->
                        <a href="<?php echo htmlspecialchars($cart_url); ?>"
                           class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti"
                           data-notify="<?php echo $cart_count; ?>">

                            <i class="zmdi zmdi-shopping-cart"></i>

                        </a>

                    <?php endif; ?>

                    <?php if ($show_wishlist): ?>

                        <!-- Wishlist -->
                        <a href="<?php echo htmlspecialchars($wishlist_url); ?>"
                           class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti"
                           data-notify="<?php echo $wishlist_count; ?>">

                            <i class="zmdi zmdi-favorite-outline"></i>

                        </a>

                    <?php endif; ?>

                    <!-- Notifications: visible to all visitors -->
                    <?php if ($show_notifications): ?>

                        <div class="notification-menu">

                            <button type="button"
                                    class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti notification-toggle"
                                    data-notify="<?php echo $notification_count; ?>"
                                    title="Notifications"
                                    style="border:none; background:transparent; font-size:24px; cursor:pointer;">

                                <i class="zmdi zmdi-notifications"></i>

                            </button>

                            <div class="notification-dropdown">

                                <div class="notification-header">

                                    <strong>Notifications</strong>

                                    <span><?php echo $notification_count; ?> New</span>

                                </div>

                                <?php if (!empty($notifications)): ?>

                                    <?php foreach ($notifications as $notification): ?>

                                        <a href="<?php echo htmlspecialchars($notification_url); ?>?id=<?php echo (int) $notification['id']; ?>"
                                           class="notification-item unread">

                                            <i class="zmdi zmdi-shopping-bag"></i>

                                            <div class="notification-content">

                                                <p>
                                                    <?php echo htmlspecialchars($notification['message']); ?>
                                                </p>

                                                <small>
                                                    <?php echo date(
                                                        'd M Y, h:i A',
                                                        strtotime($notification['created_at'])
                                                    ); ?>
                                                </small>

                                            </div>

                                        </a>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <div class="notification-empty">
                                        No new notifications.
                                    </div>

                                <?php endif; ?>

                                <?php if ($user_id !== null): ?>

                                    <a href="<?php echo htmlspecialchars($my_orders_url); ?>"
                                       class="notification-footer">
                                        View My Orders
                                    </a>

                                <?php else: ?>

                                    <a href="<?php echo htmlspecialchars($login_url); ?>"
                                       class="notification-footer">
                                        Login to view your notifications
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                    <!-- Account / Profile Icon -->
                    <?php if (!$hide_account): ?>

                        <div>

                            <a href="<?php echo htmlspecialchars($account_url); ?>"
                               class="icon-header-item cl2 hov-cl1 trans-04 p-l-5 p-r-11"
                               style="font-size:24px;">

                                <i class="zmdi zmdi-account"></i>

                            </a>

                        </div>

                    <?php endif; ?>

                </div>

            </nav>

        </div>

    </div>

    <!-- Mobile Header -->
    <div class="wrap-header-mobile">

        <div class="logo-mobile">

            <a href="<?php echo htmlspecialchars($home_url); ?>">

                <img src="<?php echo htmlspecialchars($project_base); ?>/assests/images/icons/logo-01.png"
                     alt="IMG-LOGO">

            </a>

        </div>

        <div class="btn-show-menu-mobile hamburger hamburger--squeeze">

            <span class="hamburger-box">
                <span class="hamburger-inner"></span>
            </span>

        </div>

    </div>

    <!-- Mobile Menu -->
    <div class="menu-mobile">

        <ul class="main-menu-m">

            <li><a href="<?php echo htmlspecialchars($home_url); ?>">Home</a></li>

            <li><a href="<?php echo htmlspecialchars($shop_url); ?>">Shop</a></li>

            <li><a href="<?php echo htmlspecialchars($blog_url); ?>">Blog</a></li>

            <li><a href="<?php echo htmlspecialchars($about_url); ?>">About</a></li>

            <li><a href="<?php echo htmlspecialchars($contact_url); ?>">Contact</a></li>

            <?php if ($show_wishlist): ?>
                <li><a href="<?php echo htmlspecialchars($wishlist_url); ?>">Wishlist</a></li>
            <?php endif; ?>

            <?php if ($show_cart): ?>
                <li><a href="<?php echo htmlspecialchars($cart_url); ?>">Cart</a></li>
            <?php endif; ?>

            <?php if ($user_id !== null): ?>

                <li>
                    <a href="<?php echo htmlspecialchars($my_orders_url); ?>">
                        My Orders
                    </a>
                </li>

            <?php endif; ?>

            <?php if (!$hide_account): ?>

                <li>
                    <a href="<?php echo htmlspecialchars($account_url); ?>">
                        My Account
                    </a>
                </li>

            <?php endif; ?>

        </ul>

    </div>

</header>
<!-- END COMMON HEADER -->
