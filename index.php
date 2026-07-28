<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
include 'includes/header.php';
?>

<main class="container mt-4">
    <h1>Welcome to Jumong Shop</h1>
    <p>Hello, <?= htmlspecialchars($_SESSION['first_name']) ?>!</p>
</main>
<?php include 'includes/footer.php'; ?>