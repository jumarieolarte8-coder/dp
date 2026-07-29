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

$errors = [];
$productName = '';
$description = '';
$price       = '';
$stock       = '';
$category    = '';

// 2. Handle Form Submission (INSERT & FILE UPLOAD)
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

    // File Upload Handling
    $imageName = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath   = $_FILES['image']['tmp_name'];
        $originalName  = $_FILES['image']['name'];
        $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($fileExtension, $allowedExtensions)) {
            // Generate unique filename to prevent overwrites
            $imageName = time() . '_' . uniqid() . '.' . $fileExtension;
            $uploadDir = __DIR__ . '/../images/';

            // Ensure destination directory exists
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $destPath = $uploadDir . $imageName;

            if (!move_uploaded_file($fileTmpPath, $destPath)) {
                $errors[] = "Failed to upload image to server directory.";
            }
        } else {
            $errors[] = "Invalid image format. Allowed formats: JPG, JPEG, PNG, WEBP.";
        }
    } else {
        $errors[] = "Product image is required.";
    }

    // Insert into Database
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO products (product_name, description, price, stock, image, category) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssdiss", $productName, $description, $price, $stock, $imageName, $category);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: products.php?msg=added");
            exit();
        } else {
            $errors[] = "Database insertion failed: " . mysqli_error($conn);
            mysqli_stmt_close($stmt);
        }
    }
}

// 3. Render Shared Header
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Add New Product</h4>
                    <a href="products.php" class="btn btn-light btn-sm">← Back to Products</a>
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

                    <form action="addproduct.php" method="POST" enctype="multipart/form-data">
                        
                        <div class="mb-3">
                            <label for="product_name" class="form-label">Product Name</label>
                            <input type="text" class="form-control" id="product_name" name="product_name" 
                                   value="<?= htmlspecialchars($productName) ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="category" class="form-label">Category</label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       placeholder="e.g. Shoes, Caps, Shirts, Jeans"
                                       value="<?= htmlspecialchars($category) ?>" required>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="price" class="form-label">Price (₱)</label>
                                <input type="number" step="0.01" class="form-control" id="price" name="price" 
                                       value="<?= htmlspecialchars($price) ?>" placeholder="0.00" required>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="stock" class="form-label">Stock</label>
                                <input type="number" class="form-control" id="stock" name="stock" 
                                       value="<?= htmlspecialchars($stock) ?>" placeholder="0" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($description) ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="image" class="form-label">Product Image</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*" required>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="products.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success">Save Product</button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php
// 4. Render Shared Footer
require_once __DIR__ . '/../includes/footer.php';
?>