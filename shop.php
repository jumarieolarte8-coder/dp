<?php
// 1. Session & Database Connection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/includes/db.php";

// 2. Filter Logic (Search & Category Filtering)
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (product_name LIKE ? OR description LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

if (!empty($category)) {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Fetch categories for filter pills
$catResult = mysqli_query($conn, "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != ''");

// 3. Render Shared Header
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner Section -->
<div class="position-relative w-100 overflow-hidden mb-5 shadow-sm" style="height: 380px; background: #000;">
    <!-- Background Banner Image -->
    <img src="images/banner.jpg" 
         alt="JMR Basics Banner" 
         class="w-100 h-100 position-absolute top-0 start-0" 
         style="object-fit: cover; object-position: center; opacity: 0.85;">

    <!-- Optional Dark Overlay for Text Contrast -->
    <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark opacity-25"></div>

    <!-- Banner Text & Call to Action Overlay -->
    <div class="container h-100 position-relative d-flex align-items-center">
        <div class="text-white">
            <span class="badge bg-light text-dark text-uppercase px-3 py-2 mb-2 fw-bold tracking-wider">New Collection</span>
            <h1 class="display-3 fw-extrabold text-uppercase m-0 tracking-tight" style="letter-spacing: -1px; text-shadow: 0 2px 10px rgba(0,0,0,0.5);">
                JMR Basics
            </h1>
            <p class="fs-4 text-light fw-medium mb-4" style="text-shadow: 0 1px 5px rgba(0,0,0,0.5);">
                NOT YOUR AVERAGE CAP
            </p>
            <a href="#products-section" class="btn btn-light btn-lg px-4 fw-bold shadow-sm">
                Shop Collection Down Here!
            </a>
        </div>
    </div>
</div>

<!-- Main Content Grid Container -->
<div class="container my-4" id="products-section">

    <!-- Page Title & Category Badges Row -->
    <div class="row mb-4 align-items-center gy-3">
        <div class="col-md-6">
            <h2 class="fw-bold mb-1">Shop my fake products</h2>
            <p class="text-muted mb-0">Memang e-shop nato browse ka anong gusto mo</p>
        </div>
        
        <!-- Category Filter Buttons -->
        <div class="col-md-6 text-md-end">
            <div class="d-inline-flex flex-wrap gap-1 justify-content-md-end">
                <a href="shop.php" class="btn btn-outline-dark btn-sm rounded-2 px-3 <?= empty($category) ? 'active' : '' ?>">
                    All
                </a>
                <?php while ($cat = mysqli_fetch_assoc($catResult)): ?>
                    <a href="shop.php?category=<?= urlencode($cat['category']) ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
                       class="btn btn-outline-secondary btn-sm rounded-2 px-3 <?= ($category === $cat['category']) ? 'active' : '' ?>">
                        <?= htmlspecialchars(ucfirst($cat['category'])) ?>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- Product Grid -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($product = mysqli_fetch_assoc($result)): ?>
                <div class="col">
                    <div class="card h-100 shadow-sm border-0 position-relative">
                        
                        <!-- Category Badge Over Picture -->
                        <span class="position-absolute top-0 end-0 bg-info text-dark badge m-2 shadow-sm">
                            <?= htmlspecialchars($product['category'] ?? 'General') ?>
                        </span>

                        <!-- Product Image -->
                        <?php if (!empty($product['image']) && file_exists(__DIR__ . '/images/' . $product['image'])): ?>
                            <img src="images/<?= htmlspecialchars($product['image']) ?>" 
                                 class="card-img-top p-3 rounded" 
                                 alt="<?= htmlspecialchars($product['product_name']) ?>"
                                 style="height: 220px; object-fit: contain;">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center text-muted" 
                                 style="height: 220px;">
                                No Image
                            </div>
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-truncate fw-bold mb-1"><?= htmlspecialchars($product['product_name']) ?></h5>
                            
                            <p class="card-text text-muted small flex-grow-1">
                                <?= htmlspecialchars(substr($product['description'] ?? '', 0, 75)) . (strlen($product['description'] ?? '') > 75 ? '...' : '') ?>
                            </p>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fs-5 fw-bold text-success">₱<?= number_format($product['price'], 2) ?></span>
                                
                                <?php if ($product['stock'] > 0): ?>
                                    <span class="badge bg-success-subtle text-success border border-success">
                                        <?= $product['stock'] ?> left
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger">
                                        Out of stock
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Add to Cart Form -->
                            <form action="cart.php" method="POST" class="mt-auto">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" 
                                        class="btn btn-primary w-100 d-flex align-items-center justify-content-center gap-2" 
                                        <?= ($product['stock'] <= 0) ? 'disabled' : '' ?>>
                                     Add to Cart
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="p-5 bg-light rounded shadow-sm border">
                    <h4 class="text-muted">No products found</h4>
                    <p class="text-secondary mb-3">Try clearing your filters or search criteria.</p>
                    <a href="shop.php" class="btn btn-primary">View All Products</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php
// 4. Render Shared Footer
require_once __DIR__ . '/includes/footer.php';
?>