<?php
$category = is_string($_GET['category'] ?? null) ? strtolower(str_replace('_', '-', trim($_GET['category']))) : '';
$allProducts = in_array($category, ['', 'products', 'all', 'all-products'], true);
include __DIR__ . '/navbar.php';
?>

<div class="container my-5">
    <div class="product-grid-wrap">
        <?php if ($allProducts): ?>
            <h1 class="text-center mb-4">All Products</h1>
        <?php else: ?>
            <h1 class="text-center" id="categoryPageTitle">Our Products</h1>
            <div class="product-count" id="productCount">Loading products...</div>
        <?php endif; ?>

        <div class="products-grid" id="productsGrid"<?= $allProducts ? ' data-all-products' : '' ?>>
            <div class="text-center w-100 py-4">
                <div class="spinner-border text-dark"></div>
                <p class="mt-2">Loading products...</p>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
