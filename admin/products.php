<?php
session_start();

require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$sql = "SELECT * FROM products ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">

    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] === 'added'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Product added successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['msg'] === 'updated'): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                Product updated successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['msg'] === 'deleted'): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                Product deleted successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Manage Products</h2>

        <a href="addproduct.php" class="btn btn-success">
            Add Product
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th width="60">ID</th>
                    <th width="80">Image</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Created At</th>
                    <th width="180">Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($product = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= $product['id']; ?></td>
                            <td class="text-center">
                                <?php if (!empty($product['image'])): ?>
                                    <img src="../images/<?= htmlspecialchars($product['image']); ?>"
                                        alt="Product Image"
                                        style="width: 50px; height: 50px; object-fit: cover;"
                                        class="rounded border">
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($product['product_name']); ?></strong>
                                <?php if (!empty($product['description'])): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars(substr($product['description'], 0, 50)) . (strlen($product['description']) > 50 ? '...' : ''); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-info text-dark">
                                    <?= htmlspecialchars($product['category'] ?? 'Uncategorized'); ?>
                                </span>
                            </td>
                            <td>₱<?= number_format($product['price'], 2); ?></td>
                            <td>
                                <?php if ($product['stock'] > 10): ?>
                                    <span class="badge bg-success"><?= $product['stock']; ?> in stock</span>
                                <?php elseif ($product['stock'] > 0): ?>
                                    <span class="badge bg-warning text-dark"><?= $product['stock']; ?> low stock</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Out of stock</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($product['created_at'] ?? 'N/A'); ?></td>
                            <td>
                                <a href="editproduct.php?id=<?= $product['id']; ?>" class="btn btn-warning btn-sm">
                                    Edit
                                </a>
                                <a href="deleteproduct.php?id=<?= $product['id']; ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Are you sure you want to delete this product?');">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No products found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <a href="dashboard.php" class="btn btn-secondary mt-3">
        Back to Dashboard
    </a>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>