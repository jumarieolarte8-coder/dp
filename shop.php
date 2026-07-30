<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/includes/db.php";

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

$catResult = mysqli_query($conn, "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != ''");

require_once __DIR__ . '/includes/header.php';
?>

<div class="position-relative w-100 overflow-hidden mb-5 shadow-sm" style="height: 380px; background: #000;">
    <!-- Background Banner Image -->
    <img src="images/banner.jpg"
        alt="JMR Basics Banner"
        class="w-100 h-100 position-absolute top-0 start-0"
        style="object-fit: cover; object-position: center; opacity: 0.85;">

    <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark opacity-25"></div>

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

<div class="container my-4" id="products-section">

    <div class="row mb-4 align-items-center gy-3">
        <div class="col-md-6">
            <h2 class="fw-bold mb-1">Shop my fake products</h2>
            <p class="text-muted mb-0">Memang e-shop nato browse ka anong gusto mo</p>
        </div>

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

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($product = mysqli_fetch_assoc($result)): ?>
                <?php
                $imagePath = (!empty($product['image']) && file_exists(__DIR__ . '/images/' . $product['image']))
                    ? 'images/' . $product['image']
                    : '';
                ?>
                <div class="col">
                    <!-- Clickable Product Card -->
                    <div class="card h-100 shadow-sm border-0 position-relative product-card"
                        style="cursor: pointer; transition: transform 0.2s ease, shadow 0.2s ease;"
                        data-bs-toggle="modal"
                        data-bs-target="#productDetailModal"
                        data-id="<?= $product['id'] ?>"
                        data-name="<?= htmlspecialchars($product['product_name']) ?>"
                        data-category="<?= htmlspecialchars($product['category'] ?? 'General') ?>"
                        data-price="<?= number_format($product['price'], 2) ?>"
                        data-description="<?= htmlspecialchars($product['description'] ?? 'No description available for this product.') ?>"
                        data-image="<?= htmlspecialchars($imagePath) ?>"
                        data-stock="<?= (int)$product['stock'] ?>">

                        <span class="position-absolute top-0 end-0 bg-info text-dark badge m-2 shadow-sm">
                            <?= htmlspecialchars($product['category'] ?? 'General') ?>
                        </span>

                        <?php if (!empty($imagePath)): ?>
                            <img src="<?= $imagePath ?>"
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

                            <button type="button" class="btn btn-outline-primary w-100 mt-auto">
                                View Details
                            </button>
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

<!-- Product Details Modal -->
<div class="modal fade" id="productDetailModal" tabindex="-1" aria-labelledby="productDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <span id="modalProductCategory" class="badge bg-info text-dark"></span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-6 text-center">
                        <img id="modalProductImage" src="" class="img-fluid rounded border p-2" style="max-height: 300px; object-fit: contain;" alt="Product Image">
                    </div>
                    <div class="col-md-6">
                        <h3 id="modalProductName" class="fw-bold mb-2"></h3>
                        <h4 id="modalProductPrice" class="text-success fw-bold mb-3"></h4>

                        <div class="mb-3">
                            <span id="modalProductStock" class="badge"></span>
                        </div>

                        <h6 class="fw-bold text-muted mb-1">Description</h6>
                        <p id="modalProductDescription" class="text-secondary small mb-4" style="line-height: 1.6;"></p>

                        <form action="cart.php" method="POST" id="modalAddToCartForm">
                            <input type="hidden" name="product_id" id="modalProductId" value="">
                            <input type="hidden" name="action" value="add">

                            <div class="d-flex align-items-center gap-2 mb-3">
                                <label for="modalQuantity" class="fw-bold small text-muted">Qty:</label>
                                <input type="number" name="quantity" id="modalQuantity" class="form-control w-25" value="1" min="1" max="1">
                            </div>

                            <button type="submit" id="modalAddToCartBtn" class="btn btn-primary w-100 d-flex align-items-center justify-content-center gap-2">
                                Add to Cart
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const productModal = document.getElementById('productDetailModal');

        productModal.addEventListener('show.bs.modal', function(event) {
            const card = event.relatedTarget;

            const id = card.getAttribute('data-id');
            const name = card.getAttribute('data-name');
            const category = card.getAttribute('data-category');
            const price = card.getAttribute('data-price');
            const description = card.getAttribute('data-description');
            const image = card.getAttribute('data-image');
            const stock = parseInt(card.getAttribute('data-stock'), 10);

            document.getElementById('modalProductId').value = id;
            document.getElementById('modalProductName').textContent = name;
            document.getElementById('modalProductCategory').textContent = category;
            document.getElementById('modalProductPrice').textContent = '₱' + price;
            document.getElementById('modalProductDescription').textContent = description;

            const imgElement = document.getElementById('modalProductImage');
            if (image) {
                imgElement.src = image;
                imgElement.style.display = 'block';
            } else {
                imgElement.src = 'https://via.placeholder.com/300?text=No+Image';
            }

            const stockBadge = document.getElementById('modalProductStock');
            const qtyInput = document.getElementById('modalQuantity');
            const submitBtn = document.getElementById('modalAddToCartBtn');

            if (stock > 0) {
                stockBadge.className = 'badge bg-success-subtle text-success border border-success';
                stockBadge.textContent = stock + ' in stock';
                qtyInput.max = stock;
                qtyInput.disabled = false;
                submitBtn.disabled = false;
            } else {
                stockBadge.className = 'badge bg-danger-subtle text-danger border border-danger';
                stockBadge.textContent = 'Out of stock';
                qtyInput.max = 0;
                qtyInput.disabled = true;
                submitBtn.disabled = true;
            }
        });
    });
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>