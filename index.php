<?php
// 1. Session & Auth Guard
session_start();

require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$currentUserId = (int)$_SESSION['user_id'];

// 2. Fetch Fresh User Account Details (Including Cash Balance & Role)
$stmtUser = mysqli_prepare($conn, "SELECT id, first_name, last_name, email, role, cash_balance FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmtUser, "i", $currentUserId);
mysqli_stmt_execute($stmtUser);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtUser));
mysqli_stmt_close($stmtUser);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Normalize role & balance
$userRole    = strtolower($user['role'] ?? 'customer');
$cashBalance = (float)($user['cash_balance'] ?? 0.00);

// 3. Fetch User's Cart Items and Calculate Totals
$cartItems      = [];
$cartTotalCount = 0;
$cartGrandTotal = 0.00;

// Query using correct column name: p.product_name
$sqlCart = "SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.product_name, p.price, p.image 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = ? 
            ORDER BY c.id DESC";

$stmtCart = mysqli_prepare($conn, $sqlCart);
if ($stmtCart) {
    mysqli_stmt_bind_param($stmtCart, "i", $currentUserId);
    mysqli_stmt_execute($stmtCart);
    $resCart = mysqli_stmt_get_result($stmtCart);

    while ($row = mysqli_fetch_assoc($resCart)) {
        $subtotal = (int)$row['quantity'] * (float)$row['price'];
        $row['subtotal'] = $subtotal;
        $cartItems[] = $row;

        $cartTotalCount += (int)$row['quantity'];
        $cartGrandTotal += $subtotal;
    }
    mysqli_stmt_close($stmtCart);
}

// FALLBACK: If DB cart is empty, fallback to reading $_SESSION['cart']
if (empty($cartItems) && !empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $types = str_repeat('i', count($productIds));

        $sqlSession = "SELECT id AS product_id, product_name, price, image FROM products WHERE id IN ($placeholders)";
        $stmtSession = mysqli_prepare($conn, $sqlSession);
        
        if ($stmtSession) {
            mysqli_stmt_bind_param($stmtSession, $types, ...$productIds);
            mysqli_stmt_execute($stmtSession);
            $resSession = mysqli_stmt_get_result($stmtSession);

            while ($prod = mysqli_fetch_assoc($resSession)) {
                $pId = $prod['product_id'];
                $qty = (int)($_SESSION['cart'][$pId] ?? 0);

                if ($qty > 0) {
                    $subtotal = $qty * (float)$prod['price'];
                    $prod['quantity'] = $qty;
                    $prod['subtotal'] = $subtotal;
                    
                    $cartItems[] = $prod;
                    $cartTotalCount += $qty;
                    $cartGrandTotal += $subtotal;
                }
            }
            mysqli_stmt_close($stmtSession);
        }
    }
}

// 4. Render Shared Header
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">

    <!-- Welcome Header & Role Notification -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center bg-light p-4 rounded shadow-sm mb-4 border gap-3">
    <div>   
        <h2 class="fw-bold mb-1">
            Welcome back, <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>!
        </h2>
        <p class="text-muted mb-0">Here is an overview of your account wallet and active shopping cart.</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
        <span class="badge <?= ($userRole === 'admin') ? 'bg-danger' : 'bg-primary'; ?> fs-6 px-3 py-2">
            Role: <?= ucfirst(htmlspecialchars($userRole)) ?>
        </span>
        <?php if ($userRole === 'admin'): ?>
            <a href="admin/users.php" class="btn btn-dark btn-sm">
                Manage Users &rarr;
            </a>
        <?php endif; ?>
    </div>
</div>

    <!-- Summary Widgets Grid -->
    <div class="row g-4 mb-4">
        
        <!-- Cash Balance Widget -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-success text-white h-100">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase text-white-50 fw-semibold mb-2">Available Balance</h6>
                        <h2 class="display-6 fw-bold mb-0">₱<?= number_format($cashBalance, 2) ?></h2>
                    </div>
                    <div class="fs-1 text-white-50">
                        ₱
                    </div>
                </div>
            </div>
        </div>

        <!-- Cart Overview Widget -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-primary text-white h-100">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase text-white-50 fw-semibold mb-2">Cart Summary</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $cartTotalCount ?> Item(s)</h2>
                        <small class="text-white-50">Est. Total: ₱<?= number_format($cartGrandTotal, 2) ?></small>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Cart Preview Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <h5 class="mb-0 fw-bold">Items in Your Cart</h5>
            <a href="cart.php" class="btn btn-outline-primary btn-sm">
                View Full Cart
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($cartItems)): ?>
                            <?php foreach ($cartItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if (!empty($item['image'])): ?>
                                                <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="Product" class="rounded" style="width: 45px; height: 45px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-secondary text-white rounded d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                                                    Box
                                                </div>
                                            <?php endif; ?>
                                            <span class="fw-semibold"><?= htmlspecialchars($item['product_name']) ?></span>
                                        </div>
                                    </td>
                                    <td>₱<?= number_format((float)$item['price'], 2) ?></td>
                                    <td>
                                        <span class="badge bg-secondary"><?= $item['quantity'] ?></span>
                                    </td>
                                    <td class="fw-bold text-success">₱<?= number_format($item['subtotal'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5">
                                    Your cart is currently empty.
                                    <div class="mt-2">
                                        <a href="shop.php" class="btn btn-primary btn-sm">Browse Products</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if (!empty($cartItems)): ?>
            <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold fs-5">Grand Total: <span class="text-success">₱<?= number_format($cartGrandTotal, 2) ?></span></span>
                <a href="checkout.php" class="btn btn-success px-4">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php
// 5. Render Shared Footer
require_once __DIR__ . '/includes/footer.php';
?>