<?php 
ini_set('display_errors', 1); 
ini_set('display_startup_errors', 1); 
error_reporting(E_ALL); 
 
session_start(); 
 
// 1. Security Check: Block guests 
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
} 
 
require_once '../config/db.php'; 
$user_id = $_SESSION['user_id']; 
 
try { 
    // 2. Fetch all orders for this user along with the shipping name used 
    $query = "SELECT o.id, o.order_number, o.total_amount, o.status, o.created_at, a.full_name  
              FROM orders o  
              LEFT JOIN addresses a ON o.address_id = a.id  
              WHERE o.user_id = :user_id  
              ORDER BY o.created_at DESC"; 
               
    $stmt = $pdo->prepare($query); 
    $stmt->execute(['user_id' => $user_id]); 
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
} catch (PDOException $e) { 
    $error_message = "Could not retrieve your order history: " . $e->getMessage(); 
} 
?> 
<!DOCTYPE html> 
<html lang="en"> 
<head> 
    <meta charset="UTF-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
    <title>My Purchases & Orders</title> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="../assests/images/icons/favicon.png"/>
    <link rel="stylesheet" type="text/css" href="../assests/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="../assests/fonts/iconic/css/material-design-iconic-font.min.css">
    <link rel="stylesheet" type="text/css" href="../assests/fonts/linearicons-v1.0.0/icon-font.min.css">
    <link rel="stylesheet" type="text/css" href="../assests/vendor/animate/animate.css">
    <link rel="stylesheet" type="text/css" href="../assests/vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" type="text/css" href="../assests/vendor/animsition/css/animsition.min.css">
    <link rel="stylesheet" type="text/css" href="../assests/vendor/select2/select2.min.css">
    <link rel="stylesheet" type="text/css" href="../assests/vendor/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" type="text/css" href="../assests/css/util.css">
    <link rel="stylesheet" type="text/css" href="../assests/css/main.css">
    <link href="https://fonts.googleapis.com/css?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> 
        body { background-color: #f8f9fa; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; } 
        .order-container { max-width: 850px; margin: 50px auto; } 
        .order-card { background: #ffffff; border-radius: 16px; border: 1px solid #eef0f2; box-shadow: 0 4px 12px rgba(0,0,0,0.02); transition: transform 0.2s; } 
        .order-card:hover { transform: translateY(-2px); } 
        .status-badge { padding: 6px 14px; border-radius: 30px; font-size: 13px; font-weight: 600; text-transform: uppercase; } 
        .status-pending { background-color: #fff3cd; color: #856404; } 
        .status-completed { background-color: #d1e7dd; color: #0f5132; } 
        .status-cancelled { background-color: #f8d7da; color: #842029; } 
        .status-dispatched { background-color: #cfe2ff; color: #084298; }
        .item-row { border-bottom: 1px dashed #e9ecef; } 
        .item-row:last-child { border-bottom: none; } 
        .header-v4 {
    top: 0 !important;
}
    </style> 
</head> 
<body> 
    <div class="animsition"> 
 
    <?php
$show_cart = true;
$show_wishlist = true;
$show_notifications = true;

include_once __DIR__ . '/../includes/header.php';
?>
 
<div class="container order-container"> 
     
    <div class="d-flex justify-content-between align-items-center mb-4"> 
        <div> 
            <h2 class="fw-bold text-dark m-0">Purchase History</h2> 
            <p class="text-muted m-0">Track and view your recent store orders</p> 
        </div> 
        <a href="../frontend/php/index.php" class="btn btn-outline-dark rounded-pill px-4 btn-sm fw-bold"> 
            <i class="fa-solid fa-house me-2"></i>Continue Shopping 
        </a> 
    </div> 
 
    <?php if (isset($error_message)): ?> 
        <div class="alert alert-danger rounded-3"><?php echo htmlspecialchars($error_message); ?></div> 
    <?php endif; ?> 
 
    <?php if (empty($orders)): ?> 
        <div class="card border-0 p-5 text-center bg-white rounded-4 shadow-sm"> 
            <i class="fa-solid fa-box-open fa-4x text-muted mb-3"></i> 
            <h4 class="fw-bold">No Orders Found Yet</h4> 
            <p class="text-muted">You haven't placed any store orders under this account profile details yet.</p> 
            <div class="mt-3"> 
                <a href="../frontend/php/index.php" class="btn btn-dark rounded-pill px-5 fw-bold">Shop Our Catalog</a> 
            </div> 
        </div> 
    <?php else: ?> 
 
        <?php foreach ($orders as $order): ?> 
            <div class="card order-card mb-4 border-0"> 
                 
                <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-3 rounded-top-4"> 
                    <div> 
                        <span class="text-muted small text-uppercase fw-semibold d-block">Order Reference</span> 
                        <strong class="text-dark fs-5">#<?php echo htmlspecialchars($order['order_number']); ?></strong> 
                    </div> 
                    <div class="text-sm-end"> 
                        <span class="text-muted small text-uppercase fw-semibold d-block">Date Placed</span> 
                        <span class="text-dark fw-medium"><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></span> 
                    </div> 
                    <div> 
                        <?php  
                        $statusClass = 'status-pending';

if (strtolower($order['status']) === 'completed') {
    $statusClass = 'status-completed';
} elseif (strtolower($order['status']) === 'cancelled') {
    $statusClass = 'status-cancelled';
} elseif (strtolower($order['status']) === 'dispatched') {
    $statusClass = 'status-dispatched';
}
                        ?> 
                        <span class="status-badge <?php echo $statusClass; ?>"> 
                            <?php echo htmlspecialchars($order['status']); ?> 
                        </span> 
                    </div> 
                    <div>
                        <a href="../frontend/php/frontend_order details.php?id=<?php echo urlencode($order['id']); ?>" 
                           class="btn btn-outline-secondary rounded-pill px-4 btn-sm fw-bold text-decoration-none">
                            View Details
                        </a>
                    </div>
                </div> 
 
                <div class="card-body p-4 bg-light bg-opacity-25">
                    <div class="row align-items-center">
                         <div class="col-md-7 border-end-md">
                              <h6 class="fw-bold text-secondary text-uppercase small mb-3">
                                  <i class="fa-solid fa-basket-shopping me-2"></i>Items Ordered
                              </h6>
            <?php
            $items_stmt = $pdo->prepare("SELECT oi.product_id, oi.price, oi.quantity, oi.size, oi.color, p.image, p.name as product_name 
                                         FROM order_items oi 
                                         LEFT JOIN products p ON oi.product_id = p.id 
                                         WHERE oi.order_id = ?");
            $items_stmt->execute([$order['id']]);
            $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($items as $item):
                $image_filename = !empty($item['image']) ? trim($item['image']) : 'placeholder.jpg';
                $img_src = "../uploads/products/" . $image_filename;
            ?>
            <div class="d-flex align-items-center py-2 item-row">
                <img src="<?php echo htmlspecialchars($img_src); ?>" 
                     style="width: 45px; height: 45px; object-fit: cover; border-radius: 6px;" 
                     class="border me-3" 
                     onerror="this.onerror=null; this.style.display='none';">
                <div style="flex: 1; min-width: 0;">
                    <h6 class="mb-0 text-dark fw-bold text-truncate small">
                        <?php echo htmlspecialchars($item['product_name'] ?? 'Product ID: #' . $item['product_id']); ?>
                    </h6>
                    <small class="text-muted">
                        Qty: <b><?php echo $item['quantity']; ?></b>
                        <?php if(!empty($item['size'])): ?> | Size: <b><?php echo htmlspecialchars($item['size']); ?></b><?php endif; ?>
                        <?php if(!empty($item['color'])): ?> | Color: <b><?php echo htmlspecialchars($item['color']); ?></b><?php endif; ?>
                    </small>
                </div>
                <span class="fw-bold text-dark small">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="col-md-5 pt-3 pt-md-0 ps-md-4">
            <div class="mb-3">
                <span class="text-muted small text-uppercase fw-semibold d-block">
                    <i class="fa-solid fa-truck me-1"></i> Deliver To
                </span>
                <span class="text-dark fw-bold"><?php echo htmlspecialchars($order['full_name'] ?? 'Customer Account'); ?></span>
            </div>
            <div>
                <span class="text-muted small text-uppercase fw-semibold d-block">Grand Total Paid</span>
                <span class="text-success fw-bold fs-4">$<?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
        </div>
    </div>
</div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
</div>
<?php include '../includes/footer.php'; ?>
 
    <div class="btn-back-to-top" id="myBtn"> 
        <span class="symbol-btn-back-to-top"><i class="zmdi zmdi-chevron-up"></i></span> 
    </div> 
 
    <script src="../assests/vendor/jquery/jquery-3.2.1.min.js"></script> 
    <script src="../assests/vendor/animsition/js/animsition.min.js"></script>
    <script src="../assests/vendor/bootstrap/js/popper.js"></script> 
    <script src="../assests/vendor/bootstrap/js/bootstrap.min.js"></script> 
    <script src="../assests/vendor/select2/select2.min.js"></script> 
    <script src="../assests/vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script> 
    <script> 
        $('.js-pscroll').each(function(){ 
            $(this).css('position','relative'); 
            $(this).css('overflow','hidden'); 
            var ps = new PerfectScrollbar(this, { 
                wheelSpeed: 1, 
                scrollingThreshold: 1000, 
                wheelPropagation: false, 
            }); 
            $(window).on('resize', function(){ 
                ps.update(); 
            }) 
        }); 
    </script> 
    <script src="../assests/js/main.js"></script> 
</body> 
</html>