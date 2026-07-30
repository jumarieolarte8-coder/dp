<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$cart_items = [];
$subtotal = 0.00;

$sql_db_cart = "SELECT c.quantity, p.id, p.product_name AS name, p.price, p.image, p.stock 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.user_id = ?";
$stmt_cart = mysqli_prepare($conn, $sql_db_cart);

if ($stmt_cart) {
    mysqli_stmt_bind_param($stmt_cart, "i", $user_id);
    mysqli_stmt_execute($stmt_cart);
    $res_cart = mysqli_stmt_get_result($stmt_cart);

    while ($row = mysqli_fetch_assoc($res_cart)) {
        $qty = (int)$row['quantity'];
        $price = (float)$row['price'];
        $item_total = $qty * $price;
        $subtotal += $item_total;

        $cart_items[] = [
            'id'         => $row['id'],
            'name'       => $row['name'],
            'price'      => $price,
            'image'      => $row['image'],
            'qty'        => $qty,
            'stock'      => (int)$row['stock'],
            'item_total' => $item_total
        ];
    }
    mysqli_stmt_close($stmt_cart);
}

if (empty($cart_items) && !empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);

    if (!empty($product_ids)) {
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $types = str_repeat('i', count($product_ids));

        $sql_sess = "SELECT id, product_name AS name, price, image, stock FROM products WHERE id IN ($placeholders)";
        $stmt_sess = mysqli_prepare($conn, $sql_sess);

        if ($stmt_sess) {
            mysqli_stmt_bind_param($stmt_sess, $types, ...$product_ids);
            mysqli_stmt_execute($stmt_sess);
            $res_sess = mysqli_stmt_get_result($stmt_sess);

            while ($prod = mysqli_fetch_assoc($res_sess)) {
                $id = $prod['id'];
                $qty = (int)($_SESSION['cart'][$id] ?? 0);

                if ($qty > 0) {
                    $price = (float)$prod['price'];
                    $item_total = $qty * $price;
                    $subtotal += $item_total;

                    $cart_items[] = [
                        'id'         => $prod['id'],
                        'name'       => $prod['name'],
                        'price'      => $price,
                        'image'      => $prod['image'],
                        'qty'        => $qty,
                        'stock'      => (int)$prod['stock'],
                        'item_total' => $item_total
                    ];
                }
            }
            mysqli_stmt_close($stmt_sess);
        }
    }
}

if (empty($cart_items)) {
    header("Location: shop.php");
    exit;
}

$errors = [];
$order_completed = false;
$new_balance = 0.00;

foreach ($cart_items as $item) {
    if ($item['qty'] > $item['stock']) {
        $errors[] = "Item '{$item['name']}' has only {$item['stock']} left in stock. Please reduce your cart quantity.";
    }
}

$sql_user = "SELECT first_name, email, cash_balance FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($conn, $sql_user);

if (!$stmt_user) {
    die("Database Error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$user_res = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($user_res);
mysqli_stmt_close($stmt_user);

if (!$user) {
    die("User session invalid or user not found.");
}

$user_cash = (float)($user['cash_balance'] ?? 0.00);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    if ($user_cash < $subtotal) {
        $errors[] = "Insufficient cash balance! You need ₱" . number_format($subtotal - $user_cash, 2) . " more.";
    } else {
        mysqli_begin_transaction($conn);

        try {
            $stmt_deduct = mysqli_prepare($conn, "UPDATE users SET cash_balance = cash_balance - ? WHERE id = ? AND cash_balance >= ?");
            if (!$stmt_deduct) {
                throw new Exception("Deduction setup failed: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt_deduct, "did", $subtotal, $user_id, $subtotal);
            mysqli_stmt_execute($stmt_deduct);

            if (mysqli_stmt_affected_rows($stmt_deduct) === 0) {
                throw new Exception("Payment failed. Insufficient funds or invalid user state.");
            }
            mysqli_stmt_close($stmt_deduct);

            $stmt_stock = mysqli_prepare($conn, "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
            if (!$stmt_stock) {
                throw new Exception("Stock setup failed: " . mysqli_error($conn));
            }

            foreach ($cart_items as $item) {
                mysqli_stmt_bind_param($stmt_stock, "iii", $item['qty'], $item['id'], $item['qty']);
                mysqli_stmt_execute($stmt_stock);

                if (mysqli_stmt_affected_rows($stmt_stock) === 0) {
                    throw new Exception("Stock update failed for '{$item['name']}'. Item sold out or insufficient quantity.");
                }
            }
            mysqli_stmt_close($stmt_stock);

            $stmt_clear_db = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ?");
            if ($stmt_clear_db) {
                mysqli_stmt_bind_param($stmt_clear_db, "i", $user_id);
                mysqli_stmt_execute($stmt_clear_db);
                mysqli_stmt_close($stmt_clear_db);
            }

            mysqli_commit($conn);

            $new_balance = $user_cash - $subtotal;
            $order_completed = true;

        
            $_SESSION['cart'] = [];

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Account Cash</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <?php if (file_exists(__DIR__ . '/includes/header.php')): ?>
        <?php require_once __DIR__ . '/includes/header.php'; ?>
    <?php else: ?>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand fw-bold" href="shop.php">My Store</a>
                <span class="navbar-text text-white ms-auto">
                    Welcome, <?= htmlspecialchars($user['first_name'] ?? 'User') ?>
                </span>
            </div>
        </nav>
    <?php endif; ?>

    <main class="container my-5 flex-grow-1">

        <div class="mb-3">
            <a href="cart.php" class="btn btn-outline-secondary btn-sm">Return to Shop</a>
        </div>

        <h1 class="h3 mb-4 fw-bold text-dark">Account Cash Checkout</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php foreach ($errors as $err): ?>
                    <div><?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($order_completed): ?>
            <div class="card shadow-sm border-0 mx-auto" style="max-width: 500px;">
                <div class="card-body p-4 text-center">
                    <div class="mb-3 text-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-check-circle-fill" viewBox="0 0 16 16">
                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l5.082-5.71a.75.75 0 0 0-.012-1.056z"/>
                        </svg>
                    </div>
                    <h2 class="h4 fw-bold">Payment Successful!</h2>
                    <p class="text-muted">Amount deducted from your account cash balance.</p>

                    <div class="bg-light p-3 rounded text-start mb-4 border">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Paid:</span>
                            <strong class="text-danger">-₱<?= number_format($subtotal, 2) ?></strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fs-5 fw-bold text-success">
                            <span>Remaining Cash:</span>
                            <span>₱<?= number_format($new_balance, 2) ?></span>
                        </div>
                    </div>

                    <a href="shop.php" class="btn btn-primary w-100">Back to Shop</a>
                </div>
            </div>

        <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <h2 class="h5 fw-bold mb-3">Your Wallet</h2>

                            <div class="p-3 bg-white border rounded mb-4">
                                <div class="text-muted small">Available Cash Balance</div>
                                <div class="h3 mb-0 fw-bold <?= ($user_cash >= $subtotal) ? 'text-success' : 'text-danger' ?>">
                                    ₱<?= number_format($user_cash, 2) ?>
                                </div>
                            </div>

                            <form action="checkout.php" method="POST">
                                <div class="mb-3">
                                    <label class="form-label text-muted">Payment Breakdown</label>
                                    <ul class="list-group">
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span>Current Balance</span>
                                            <span>₱<?= number_format($user_cash, 2) ?></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span>Order Total</span>
                                            <span class="text-danger">-₱<?= number_format($subtotal, 2) ?></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between fw-bold bg-light">
                                            <span>Balance After Purchase</span>
                                            <span class="<?= ($user_cash >= $subtotal) ? 'text-success' : 'text-danger' ?>">
                                                ₱<?= number_format($user_cash - $subtotal, 2) ?>
                                            </span>
                                        </li>
                                    </ul>
                                </div>

                                <button type="submit" 
                                        class="btn btn-primary w-100 py-2 fs-5" 
                                        <?= ($user_cash < $subtotal || !empty($errors)) ? 'disabled' : '' ?>>
                                    <?= ($user_cash >= $subtotal) ? 'Pay Now with Cash' : 'Insufficient Cash Balance' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <h2 class="h5 fw-bold mb-3">Order Summary</h2>
                            <ul class="list-group list-group-flush mb-3">
                                <?php foreach ($cart_items as $item): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($item['image']) && file_exists(__DIR__ . '/images/' . $item['image'])): ?>
                                                <img src="images/<?= htmlspecialchars($item['image']) ?>" alt="" class="rounded border" style="width: 40px; height: 40px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-secondary text-white rounded border d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 10px;">
                                                    Item
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="my-0"><?= htmlspecialchars($item['name']) ?></h6>
                                                <small class="text-muted">Qty: <?= $item['qty'] ?></small>
                                            </div>
                                        </div>
                                        <span class="text-muted">₱<?= number_format($item['item_total'], 2) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="d-flex justify-content-between align-items-center pt-3 border-top fw-bold fs-5">
                                <span>Total Due</span>
                                <span class="text-primary">₱<?= number_format($subtotal, 2) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <?php if (file_exists(__DIR__ . '/includes/footer.php')): ?>
        <?php require_once __DIR__ . '/includes/footer.php'; ?>
    <?php else: ?>
        <footer class="bg-dark text-white text-center py-3 mt-auto">
            <div class="container">
                <small>&copy; <?= date('Y') ?> My Store. All rights reserved.</small>
            </div>
        </footer>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>