<?php
// 1. Session & Auth Guards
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

// 2. Validate Product ID Parameter
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    header("Location: products.php");
    exit();
}

$errors = [];

// 3. Fetch Existing Product Details
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: products.php");
    exit();
}

// 4. Handle Form Submission (UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productName = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $stock       = trim($_POST['stock'] ?? '');
    $category    = trim($_POST['category'] ?? '');

    // Form Validation
    if (empty($productName)) { $errors[] = "Product name is required."; }
    if (empty($price) || !is_numeric($price) || $price < 0) { $errors[] = "Valid price is required."; }
    if ($stock === '' || !is_numeric($stock) || $stock < 0) { $errors[] = "Valid stock quantity is required."; }
    if (empty($category)) { $errors[] = "Category is required."; }

    $imageName = $product['image']; // Default to current image

    // Handle Optional Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath   = $_FILES['image']['tmp_name'];
        $originalName  = $_FILES['image']['name'];
        $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($fileExtension, $allowedExtensions)) {
            $newImageName = time() . '_' . uniqid() . '.' . $fileExtension;
            $uploadDir    = __DIR__ . '/../images/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $destPath = $uploadDir . $newImageName;

            if (move_uploaded_file($fileTmpPath, $destPath)) {
                // Delete previous image file if it exists
                if (!empty($product['image'])) {
                    $oldImagePath = $uploadDir . $product['image'];
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                $imageName = $newImageName;
            } else {
                $errors[] = "Failed to upload new image.";
            }
        } else {
            $errors[] = "Invalid image format. Allowed formats: JPG, JPEG, PNG, WEBP.";
        }
    }

    // Update Database Record
    if (empty($errors)) {
        $updateStmt = mysqli_prepare($conn, "UPDATE products SET product_name = ?, description = ?, price = ?, stock = ?, image = ?, category = ? WHERE id = ?");
        mysqli_stmt_bind_param($updateStmt, "ssdissi", $productName, $description, $price, $stock, $imageName, $category, $productId);

        if (mysqli_stmt_execute($updateStmt)) {
            mysqli_stmt_close($updateStmt);
            header("Location: products.php?msg=updated");
            exit();
        } else {
            $errors[] = "Database update failed: " . mysqli_error($conn);
            mysqli_stmt_close($updateStmt);
        }
    }
}

// 5. Render Shared Header
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Edit Product #<?= $product['id'] ?></h4>
                    <a href="products.php" class="btn btn-dark btn-sm">← Back to Products</a>
                </div>
                <div class="card-body p-4">

                    <!-- Error Alerts -->
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="editproduct.php?id=<?= $product['id'] ?>" method="POST" enctype="multipart/form-data">
                        
                        <div class="mb-3">
                            <label for="product_name" class="form-label">Product Name</label>
                            <input type="text" class="form-control" id="product_name" name="product_name" 
                                   value="<?= htmlspecialchars($_POST['product_name'] ?? $product['product_name']) ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="category" class="form-label">Category</label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       value="<?= htmlspecialchars($_POST['category'] ?? $product['category']) ?>" required>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="price" class="form-label">Price (₱)</label>
                                <input type="number" step="0.01" class="form-control" id="price" name="price" 
                                       value="<?= htmlspecialchars($_POST['price'] ?? $product['price']) ?>" required>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="stock" class="form-label">Stock</label>
                                <input type="number" class="form-control" id="stock" name="stock" 
                                       value="<?= htmlspecialchars($_POST['stock'] ?? $product['stock']) ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($_POST['description'] ?? $product['description']) ?></textarea>
                        </div>

                        <!-- Image Preview & Input -->
                        <div class="mb-4">
                            <label for="image" class="form-label">
                                Product Image <small class="text-muted">(Leave blank to keep current image)</small>
                            </label>
                            
                            <?php if (!empty($product['image'])): ?>
                                <div class="mb-2">
                                    <img src="../images/<?= htmlspecialchars($product['image']) ?>" 
                                         alt="Current Image" 
                                         style="width: 80px; height: 80px; object-fit: cover;" 
                                         class="rounded border">
                                    <span class="text-muted ms-2"><small>Current Image</small></span>
                                </div>
                            <?php endif; ?>

                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="products.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-warning">Update Product</button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php
// 6. Render Shared Footer
require_once __DIR__ . '/../includes/footer.php';
?>