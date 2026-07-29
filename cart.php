<?php
session_start();

// 1. Include DB connection
require_once 'includes/db.php'; // Defines $conn

// Determine if user is logged in
$user_id = $_SESSION['user_id'] ?? null;

// Initialize session cart array as fallback
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$errors = [];
$success_msg = '';

// 2. Handle Cart Actions (POST ONLY)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    // --- ADD ITEM ---
    if ($action === 'add' && $product_id) {
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?? 1;
        if ($quantity < 1) $quantity = 1;

        // Fetch stock
        $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $product = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($product) {
            if ($user_id) {
                // Check existing QTY in DB
                $stmt = mysqli_prepare($conn, "SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
                mysqli_stmt_execute($stmt);
                $c_res = mysqli_stmt_get_result($stmt);
                $c_row = mysqli_fetch_assoc($c_res);
                mysqli_stmt_close($stmt);

                $current_qty = $c_row['quantity'] ?? 0;
                $new_qty = $current_qty + $quantity;

                if ($new_qty > $product['stock']) {
                    $_SESSION['flash_error'] = "Cannot add more. Stock limit reached (" . $product['stock'] . ").";
                } else {
                    $stmt = mysqli_prepare($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = ?");
                    mysqli_stmt_bind_param($stmt, "iiii", $user_id, $product_id, $new_qty, $new_qty);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $_SESSION['flash_success'] = "Item added to cart.";
                }
            } else {
                // Guest Session
                $current_qty = $_SESSION['cart'][$product_id] ?? 0;
                $new_qty = $current_qty + $quantity;
                if ($new_qty > $product['stock']) {
                    $_SESSION['flash_error'] = "Cannot add more. Stock limit reached (" . $product['stock'] . ").";
                } else {
                    $_SESSION['cart'][$product_id] = $new_qty;
                    $_SESSION['flash_success'] = "Item added to cart.";
                }
            }
        } else {
            $_SESSION['flash_error'] = "Invalid product.";
        }
    }

    // --- UPDATE QUANTITY ---
    if ($action === 'update' && $product_id) {
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if ($quantity === false || $quantity < 0) {
            $_SESSION['flash_error'] = "Invalid quantity specified.";
        } elseif ($quantity === 0) {
            if ($user_id) {
                $stmt = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
            $_SESSION['flash_success'] = "Item removed from cart.";
        } else {
            // Verify stock limit
            $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            if ($row && $quantity > $row['stock']) {
                $quantity = $row['stock'];
                $_SESSION['flash_error'] = "Quantity capped to available stock (" . $row['stock'] . ").";
            } else {
                $_SESSION['flash_success'] = "Cart updated.";
            }

            if ($user_id) {
                $stmt = mysqli_prepare($conn, "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($stmt, "iii", $quantity, $user_id, $product_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }
        }
    }

    // --- REMOVE ITEM ---
    if ($action === 'remove' && $product_id) {
        if ($user_id) {
            $stmt = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            unset($_SESSION['cart'][$product_id]);
        }
        $_SESSION['flash_success'] = "Item removed.";
    }

    // --- CLEAR CART ---
    if ($action === 'clear') {
        if ($user_id) {
            $stmt = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $_SESSION['cart'] = [];
        }
        $_SESSION['flash_success'] = "Cart cleared.";
    }

    header("Location: cart.php");
    exit;
}

// Flash Messages
if (isset($_SESSION['flash_error'])) {
    $errors[] = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}
if (isset($_SESSION['flash_success'])) {
    $success_msg = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// 3. Fetch Cart Items
$cart_items = [];
$subtotal = 0.00;

if ($user_id) {
    // DB Query for Logged-In User
    $sql = "SELECT p.id, p.product_name AS name, p.price, p.image, p.stock, c.quantity AS qty 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($res)) {
        if ($row['qty'] > $row['stock']) {
            $row['qty'] = $row['stock'];
            // Auto-cap stock in DB
            $u_stmt = mysqli_prepare($conn, "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            mysqli_stmt_bind_param($u_stmt, "iii", $row['qty'], $user_id, $row['id']);
            mysqli_stmt_execute($u_stmt);
            mysqli_stmt_close($u_stmt);
        }

        if ($row['qty'] > 0) {
            $item_total = $row['price'] * $row['qty'];
            $subtotal += $item_total;
            $row['item_total'] = $item_total;
            $cart_items[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
} else {
    // Session Query for Guests
    if (!empty($_SESSION['cart'])) {
        $product_ids = array_keys($_SESSION['cart']);
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $types = str_repeat('i', count($product_ids));

        $sql = "SELECT id, product_name AS name, price, image, stock FROM products WHERE id IN ($placeholders)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$product_ids);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        while ($prod = mysqli_fetch_assoc($res)) {
            $id = $prod['id'];
            $qty = $_SESSION['cart'][$id] ?? 0;

            if ($qty > $prod['stock']) {
                $qty = $prod['stock'];
                $_SESSION['cart'][$id] = $qty;
            }

            if ($qty > 0) {
                $item_total = $prod['price'] * $qty;
                $subtotal += $item_total;
                $cart_items[] = [
                    'id'         => $prod['id'],
                    'name'       => $prod['name'],
                    'price'      => $prod['price'],
                    'image'      => $prod['image'],
                    'stock'      => $prod['stock'],
                    'qty'        => $qty,
                    'item_total' => $item_total
                ];
            } else {
                unset($_SESSION['cart'][$id]);
            }
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <?php if (file_exists('includes/header.php')): ?>
        <?php include 'includes/header.php'; ?>
    <?php else: ?>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <div class="container">
                <a class="navbar-brand fw-bold" href="shop.php">My Store</a>
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="shop.php">Shop</a>
                    <a class="nav-link active" href="cart.php">Cart</a>
                </div>
            </div>
        </nav>
    <?php endif; ?>

    <main class="container my-5 flex-grow-1">

        <div class="mb-3">
            <a href="shop.php" class="btn btn-outline-secondary btn-sm">
                &larr; Back to Shop
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h3 mb-4 text-dark fw-bold">Your Shopping Cart</h1>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php foreach ($errors as $err): ?>
                            <div><?= htmlspecialchars($err) ?></div>
                        <?php endforeach; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success_msg)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <div><?= htmlspecialchars($success_msg) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (empty($cart_items)): ?>
                    <div class="text-center py-5">
                        <p class="text-muted fs-5">Your cart is currently empty.</p>
                        <a href="shop.php" class="btn btn-primary px-4">Continue Shopping</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" style="width: 40%;">Product</th>
                                    <th scope="col">Price</th>
                                    <th scope="col">Quantity</th>
                                    <th scope="col">Total</th>
                                    <th scope="col" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="images/<?= htmlspecialchars($item['image']) ?>" 
                                                     alt="<?= htmlspecialchars($item['name']) ?>" 
                                                     class="rounded border" 
                                                     style="width: 50px; height: 50px; object-fit: cover;">
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($item['name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="text-secondary">₱<?= number_format($item['price'], 2) ?></td>
                                        <td>
                                            <form action="cart.php" method="POST" class="d-flex align-items-center gap-2">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                                <input type="number" 
                                                       name="quantity" 
                                                       value="<?= $item['qty'] ?>" 
                                                       min="1" 
                                                       max="<?= $item['stock'] ?>" 
                                                       class="form-control form-control-sm" 
                                                       style="width: 70px;">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Update</button>
                                            </form>
                                        </td>
                                        <td class="fw-bold text-dark">₱<?= number_format($item['item_total'], 2) ?></td>
                                        <td class="text-end">
                                            <form action="cart.php" method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mt-4 pt-3 border-top gap-3">
                        <div class="h4 mb-0 fw-bold">
                            Subtotal: <span class="text-primary">₱<?= number_format($subtotal, 2) ?></span>
                        </div>

                        <div class="d-flex gap-2">
                            <form action="cart.php" method="POST" class="d-inline">
                                <input type="hidden" name="action" value="clear">
                                <button type="submit" class="btn btn-outline-secondary">Clear Cart</button>
                            </form>

                            <a href="checkout.php" class="btn btn-primary px-4">Proceed to Checkout</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php if (file_exists('includes/footer.php')): ?>
        <?php include 'includes/footer.php'; ?>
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