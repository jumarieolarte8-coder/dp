<?php
session_start();

require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$userQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$userCount = mysqli_fetch_assoc($userQuery)['total'];

$productQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
$productCount = mysqli_fetch_assoc($productQuery)['total'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Admin Dashboard</h2>
    </div>

    <p class="mb-4">
        Welcome,
        <strong><?= htmlspecialchars($_SESSION['first_name'] ?? 'Admin') ?></strong>!
    </p>

    <div class="row">

        <div class="col-md-6 mb-4">
            <div class="card shadow">
                <div class="card-body text-center">
                    <h5>Total Users</h5>
                    <h1><?= $userCount ?></h1>
                    <a href="users.php" class="btn btn-primary mt-3">
                        Manage Users
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card shadow">
                <div class="card-body text-center">
                    <h5>Total Products</h5>
                    <h1><?= $productCount ?></h1>
                    <a href="products.php" class="btn btn-success mt-3">
                        Manage Products
                    </a>
                </div>
            </div>
        </div>

    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>