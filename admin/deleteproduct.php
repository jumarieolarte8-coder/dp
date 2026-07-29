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

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $productId = (int) $_GET['id'];

    $stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $productId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($product = mysqli_fetch_assoc($result)) {
        $imageName = $product['image'];
        mysqli_stmt_close($stmt);


        if (!empty($imageName)) {
            $imagePath = __DIR__ . '/../images/' . $imageName;
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }


        $deleteStmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
        mysqli_stmt_bind_param($deleteStmt, "i", $productId);
        mysqli_stmt_execute($deleteStmt);
        mysqli_stmt_close($deleteStmt);

        header("Location: products.php?msg=deleted");
        exit();
    } else {
        mysqli_stmt_close($stmt);
    }
}

header("Location: products.php");
exit();
