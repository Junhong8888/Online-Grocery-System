
<?php
require '../_base.php';

// ============================================================
// 1. GET PRODUCT ID
// ============================================================

$product_id = (int) get('id', 0);

$product = null;

// ============================================================
// 2. RETRIEVE PRODUCT FROM DATABASE
// ============================================================

if ($product_id > 0) {

    $sql = 'SELECT
                p.product_id,
                p.category_id,
                p.product_name,
                p.product_description,
                p.price,
                p.stock_quantity,
                p.product_image,
                c.category_name

            FROM products p

            LEFT JOIN categories c
                ON p.category_id = c.category_id

            WHERE p.product_id = ?';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_id]);

    $product = $stmt->fetch();
}

// Check whether the signed-in member has saved this product
$isWishlisted = false;

if ($product && is_member()) {
    $wishlistStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND product_id = ?'
    );
    $wishlistStmt->execute([
        (int) $_SESSION['user_id'],
        (int) $product['product_id']
    ]);
    $isWishlisted = (int) $wishlistStmt->fetchColumn() > 0;
}

// ============================================================
// 3. LOAD WEBSITE HEADER
// ============================================================

require '../_head.php';
?>

<div class="product-detail-page">

    <!-- ================================================== -->
    <!-- PAGE TITLE AND BACK BUTTON -->
    <!-- ================================================== -->

    <div class="product-detail-heading">

        <a href="list.php"
           class="product-back-btn"
           title="Back to Product Listing">

            <img src="/images/back.png"
                 alt="Back">

        </a>

        <h2>Product Details</h2>

    </div>


    <?php if ($product): ?>

        <?php
            $productId = (int) $product['product_id'];
            $stock = (int) $product['stock_quantity'];

            $imageName = basename($product['product_image'] ?? '');

            $imagePath = '../products/' . rawurlencode($imageName);
        ?>


        <!-- ================================================== -->
        <!-- PRODUCT MAIN INFORMATION -->
        <!-- ================================================== -->

        <div class="product-detail-main">


            <!-- ========================================== -->
            <!-- LEFT: PRODUCT IMAGE -->
            <!-- ========================================== -->

            <div class="product-detail-image-section">

                <div class="product-detail-image-wrapper">

                    <img
                        src="<?= encode($imagePath) ?>"
                        alt="<?= encode($product['product_name']) ?>"
                        class="product-detail-image"
                        onerror="this.onerror=null;this.src='/images/info.png';"
                    >

                </div>

            </div>


            <!-- ========================================== -->
            <!-- RIGHT: PRODUCT INFORMATION -->
            <!-- ========================================== -->

            <div class="product-detail-information">


                <!-- Product Name -->

                <h1 class="product-detail-name">

                    <?= encode($product['product_name']) ?>

                </h1>

                <?php if (!is_admin()): ?>
                    <form action="/product/wishlist_toggle.php"
                          method="post"
                          class="wishlist-detail-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="product_id" value="<?= $productId ?>">
                        <input type="hidden" name="return_to"
                               value="<?= encode('/product/detail.php?id=' . $productId) ?>">
                        <button type="submit"
                                class="wishlist-heart-button wishlist-detail-heart<?= $isWishlisted ? ' is-wishlisted' : '' ?>"
                                aria-label="<?= $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                            <?= $isWishlisted ? '♥ Remove from Wishlist' : '♡ Add to Wishlist' ?>
                        </button>
                    </form>
                <?php endif; ?>


                <!-- Product Price -->

                <p class="product-detail-price">

                    RM<?= number_format(
                        (float) $product['price'],
                        2
                    ) ?>

                </p>


                <!-- Available Stock -->

                <div class="product-detail-stock">

                    <span>Available Stock</span>

                    <strong>
                        <?= $stock ?> units
                    </strong>

                </div>


                <!-- ====================================== -->
                <!-- ADD TO CART -->
                <!-- ====================================== -->

                <?php if ($stock > 0): ?>

                    <form
                        action="list.php"
                        method="post"
                        class="product-detail-cart-form"
                    >

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= $productId ?>"
                        >


                        <!-- Quantity Selector -->

                        <div class="product-detail-quantity-section">

                            <label for="productQty">
                                Quantity
                            </label>

                            <div class="product-detail-quantity">

                                <button
                                    type="button"
                                    class="detail-quantity-btn"
                                    id="quantityMinus"
                                >
                                    −
                                </button>

                                <input
                                    type="number"
                                    name="productQty"
                                    id="productQty"
                                    value="1"
                                    min="1"
                                    max="<?= min(7, $stock) ?>"
                                    required
                                >

                                <button
                                    type="button"
                                    class="detail-quantity-btn"
                                    id="quantityPlus"
                                >
                                    +
                                </button>

                            </div>

                        </div>


                        <!-- Add To Cart Button -->

                        <button
                            type="submit"
                            class="product-detail-add-btn"
                        >
                            Add to Cart
                        </button>

                    </form>

                <?php else: ?>

                    <p class="product-detail-out-stock">
                        Out of Stock
                    </p>

                <?php endif; ?>

            </div>

        </div>


        <!-- ================================================== -->
        <!-- CATEGORY AND DESCRIPTION -->
        <!-- ================================================== -->

        <div class="product-detail-extra">

            <div class="product-detail-extra-item">

                <h3>Category</h3>

                <p>
                    <?= encode(
                        $product['category_name'] ?? 'Uncategorized'
                    ) ?>
                </p>

            </div>


            <div class="product-detail-extra-item">

                <h3>Description</h3>

                <p>
                    <?= encode(
                        $product['product_description']
                        ?? 'No description available.'
                    ) ?>
                </p>

            </div>

        </div>


    <?php else: ?>

        <!-- PRODUCT NOT FOUND -->

        <div class="product-detail-not-found">

            <h3>Product Not Found</h3>

            <p>
                Sorry, this product does not exist.
            </p>

            <a href="list.php">
                Back to Product Listing
            </a>

        </div>

    <?php endif; ?>

</div>


<!-- ====================================================== -->
<!-- QUANTITY PLUS AND MINUS FUNCTION -->
<!-- ====================================================== -->

<script>
$(function () {

    const quantityInput = $('#productQty');

    $('#quantityMinus').on('click', function () {

        let current = parseInt(quantityInput.val(), 10) || 1;

        const min = parseInt(quantityInput.attr('min'), 10);
        
        if (current > min) {
            quantityInput.val(current - 1);
        }

    });


    $('#quantityPlus').on('click', function () {

        let current = parseInt(quantityInput.val(), 10) || 1;

        const max = parseInt(quantityInput.attr('max'), 10);

        if (current < max) {
            quantityInput.val(current + 1);
        }

    });


    quantityInput.on('change', function () {

        const min = parseInt($(this).attr('min'), 10);

        const max = parseInt($(this).attr('max'), 10);

        let value = parseInt($(this).val(), 10);

        if (isNaN(value)) {
            value = min;
        }

        value = Math.max(min, Math.min(max, value));

        $(this).val(value);

    });

});
</script>


<?php require '../_foot.php'; ?>
