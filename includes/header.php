<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Automatically detect root path relative to site root
$base_path = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) ? '../' : './';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jumong Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light py-3">
        <div class="container">
            
            <a class="navbar-brand fw-bold" href="<?= $base_path ?>index.php">Jumong Shop</a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse mt-3 mt-lg-0" id="navbarNav">
                <!-- Navigation Links -->
                <ul class="navbar-nav mx-auto mb-3 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_path ?>index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_path ?>shop.php">Shop</a>
                    </li>
                    <?php if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link text-danger fw-bold" href="<?= $base_path ?>admin/dashboard.php">Admin Panel</a>
                        </li>
                    <?php endif; ?>
                </ul>

                <!-- Search Form -->
                <form class="d-flex me-lg-3 mb-3 mb-lg-0" action="<?= $base_path ?>shop.php" method="GET">
                    <input class="form-control me-2" type="search" name="search" placeholder="Search products..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    <button class="btn btn-outline-dark" type="submit">Search</button>
                </form>

                <!-- User Controls & Cart -->
                <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-2">
                    <a href="<?= $base_path ?>cart.php" class="btn btn-outline-success w-100 w-lg-auto text-center">
                        Your item
                    </a>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <span class="my-1 my-lg-0 me-lg-2">
                            Welcome, <strong><?= htmlspecialchars($_SESSION['first_name'] ?? 'User') ?></strong>
                        </span>
                        <a href="<?= $base_path ?>logout.php" class="btn btn-danger w-100 w-lg-auto text-center">Logout</a>
                    <?php else: ?>
                        <div class="d-flex gap-2 w-100 w-lg-auto">
                            <a href="<?= $base_path ?>login.php" class="btn btn-outline-primary flex-fill">Login</a>
                            <a href="<?= $base_path ?>register.php" class="btn btn-outline-secondary flex-fill">Register</a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

        </div>
    </nav>