<?php
require '../_base.php';

// Require a member account. Preserve the destination for login.
if (!is_logged_in()) {
    $_SESSION['wishlist_return_to'] = '/user/wishlist.php';
    redirect('/login.php?wishlist=1');
}

if (!is_member()) {
    temp('info', 'Wishlist is available for member accounts only.');
    redirect('/index.php');
}

$userId = (int) $_SESSION['user_id'];

$sql = 'SELECT
            w.wishlist_id,
            w.created_at,
            p.product_id,
            p.product_name,
            p.price,
            p.stock_quantity,
            p.product_image
        FROM wishlist w
        INNER JOIN products p ON p.product_id = w.product_id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC, w.wishlist_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll();

require '../_head.php';
?>

<div class="wishlist-page">
    <h2 class="wishlist-page-title">My Wishlist</h2>
    <p class="wishlist-page-subtitle">
        Your favourite grocery products, ready for your next purchase.
    </p>

    <?php if (!empty($wishlistItems)): ?>
        <div class="wishlist-grid">
            <?php foreach ($wishlistItems as $item): ?>
                <?php
                    $productId = (int) $item['product_id'];
                    $stock = (int) $item['stock_quantity'];
                    $imageName = basename($item['product_image'] ?? '');
                ?>

                <article class="wishlist-card">
                    <a href="/product/detail.php?id=<?= $productId ?>">
                        <img
                            class="wishlist-card-image"
                            src="/products/<?= rawurlencode($imageName) ?>"
                            alt="<?= encode($item['product_name']) ?>"
                            onerror="this.onerror=null;this.src='/images/info.png';"
                        >
                    </a>

                    <h3 class="wishlist-card-name">
                        <?= encode($item['product_name']) ?>
                    </h3>

                    <p class="wishlist-card-price">
                        RM<?= number_format((float) $item['price'], 2) ?>
                    </p>

                    <p class="wishlist-card-stock">
                        <?php if ($stock > 0): ?>
                            In Stock: <?= $stock ?> units
                        <?php else: ?>
                            <span class="product-detail-out-stock">Out of Stock</span>
                        <?php endif; ?>
                    </p>

                    <div class="wishlist-card-actions">
                        <form action="/product/list.php" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= $productId ?>">
                            <input type="hidden" name="productQty" value="1">
                            <button
                                type="submit"
                                class="wishlist-add-cart"
                                <?= $stock <= 0 ? 'disabled' : '' ?>
                            >
                                Add to Cart
                            </button>
                        </form>

                        <form action="/product/wishlist_toggle.php" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= $productId ?>">
                            <input type="hidden" name="return_to" value="/user/wishlist.php">
                            <button type="submit" class="wishlist-remove">
                                Remove
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="wishlist-empty">
            <p>Your wishlist is empty.</p>
            <p>
                <a href="/product/list.php">Browse products</a> and save your favourites.
            </p>
        </div>
    <?php endif; ?>

    <!-- BACK TO Product Listing -->
         <div class="auth-footer product-back-home">
            <a href="/product/list.php">Back to Product Listing</a>
        </div>
</div>

<?php require '../_foot.php'; ?>
