
<?php
require '../_base.php';
require_admin();

require 'product_helpers.php';

$_title = 'Delete Product';

$id = (int) get('id', 0);

$error = '';


// ============================================================
// 1. GET PRODUCT
// ============================================================

$stmt = $pdo->prepare(
    'SELECT *
     FROM products
     WHERE product_id = ?'
);

$stmt->execute([$id]);

$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}


// ============================================================
// 2. PROCESS DELETE
// ============================================================

if (is_post()) {

    verify_csrf();

    try {

        // Check whether product exists in previous orders
        $check = $pdo->prepare(
            'SELECT COUNT(*)
             FROM order_items
             WHERE product_id = ?'
        );

        $check->execute([$id]);

        if ((int) $check->fetchColumn() > 0) {

            throw new RuntimeException(
                'This product cannot be deleted because it is linked to existing orders.'
            );
        }

        // Save old image filename
        $oldImage = $product['product_image'];

        // Delete product from database
        // Related cart items are removed by the existing
        // ON DELETE CASCADE foreign key.
        $delete = $pdo->prepare(
            'DELETE FROM products
             WHERE product_id = ?'
        );

        $delete->execute([$id]);

        // Remove image if no other product uses it
        delete_unused_product_image($oldImage);

        temp('info', 'Product deleted successfully.');

        redirect('list.php');

    }
    catch (Throwable $e) {

        $error = $e instanceof PDOException
            ? 'Unable to delete product. Please try again.'
            : $e->getMessage();
    }
}


// ============================================================
// 3. DISPLAY CONFIRMATION PAGE
// ============================================================

require '../_head.php';
?>

<div class="auth-wrapper">

    <div class="auth-card" style="max-width:550px;">

        <h2>Delete Product</h2>

        <p class="auth-subtitle">
            Please confirm before deleting this product.
        </p>


        <?php if ($error !== ''): ?>

            <div class="alert-error">
                <?= encode($error) ?>
            </div>

        <?php endif; ?>


        <h3><?= encode($product['product_name']) ?></h3>

        <p>
            Product ID:
            <?= (int) $product['product_id'] ?>
        </p>

        <p>
            Price:
            RM<?= number_format((float) $product['price'], 2) ?>
        </p>

        <p>
            Available Stock:
            <?= (int) $product['stock_quantity'] ?>
        </p>


        <?php if (!empty($product['product_image'])): ?>

            <img
                src="/products/<?= rawurlencode(basename($product['product_image'])) ?>"
                alt="Product image"
                style="width:150px;height:150px;object-fit:contain;"
            >

        <?php endif; ?>


        <form method="post">

            <?= csrf_field() ?>

            <button
                type="submit"
                class="btn-submit"
                style="background:#dc2626;"
                onclick="return confirm('Are you sure you want to delete this product?')"
            >
                Confirm Delete
            </button>

        </form>


        <a
            href="list.php"
            class="btn-submit"
            style="display:block;text-align:center;text-decoration:none;background:#0f172a;"
        >
            Cancel
        </a>

    </div>

</div>


<?php require '../_foot.php'; ?>
