
<?php
require '../_base.php';
require_admin();

require 'product_helpers.php';

$_title = 'Update Product';

$id = (int) get('id', 0);

$error = '';
$newImage = null;


// ============================================================
// 1. GET EXISTING PRODUCT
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
// 2. GET CATEGORIES
// ============================================================

$stmt = $pdo->query(
    'SELECT category_id, category_name
     FROM categories
     ORDER BY category_name'
);

$categories = $stmt->fetchAll();


// ============================================================
// 3. UPDATE PRODUCT
// ============================================================

if (is_post()) {

    verify_csrf();

    $product_name = post('product_name', '');
    $category_id = (int) post('category_id', 0);
    $product_description = post('product_description', '');
    $price = post('price', '');
    $stock_quantity = post('stock_quantity', '');

    try {

        // Validate name
        if ($product_name === '' ||
            strlen($product_name) > 150) {

            throw new RuntimeException(
                'Please enter a valid product name.'
            );
        }

        // Validate category
        $check = $pdo->prepare(
            'SELECT COUNT(*)
             FROM categories
             WHERE category_id = ?'
        );

        $check->execute([$category_id]);

        if ($category_id <= 0 ||
            (int) $check->fetchColumn() === 0) {

            throw new RuntimeException(
                'Please select a valid category.'
            );
        }

        // Validate description
        if (strlen($product_description) > 10000) {
            throw new RuntimeException(
                'Description is too long.'
            );
        }

        // Validate price
        if (!is_money($price) ||
            !preg_match('/^\d+(\.\d{1,2})?$/', $price) ||
            (float) $price <= 0 ||
            (float) $price > 99999999.99) {

            throw new RuntimeException(
                'Please enter a valid price.'
            );
        }

        // Validate stock
        if (
            !preg_match('/^\d+$/', $stock_quantity) ||
            (float) $stock_quantity > 2147483647
        ) {

            throw new RuntimeException(
                'Stock must be a non-negative whole number.'
            );
        }

        // Upload replacement image if selected
        $newImage = save_product_image();

        // If no image selected, preserve old image
        $imageToSave = $newImage ??
                       $product['product_image'];

        // Update database
        $sql = 'UPDATE products
                SET
                    category_id = ?,
                    product_name = ?,
                    product_description = ?,
                    price = ?,
                    stock_quantity = ?,
                    product_image = ?
                WHERE product_id = ?';

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $category_id,
            $product_name,
            $product_description,
            $price,
            $stock_quantity,
            $imageToSave,
            $id
        ]);

        // Delete old image only after successful update
        if ($newImage !== null) {

            delete_unused_product_image(
                $product['product_image'],
                $id
            );
        }

        temp('info', 'Product updated successfully.');

        redirect('list.php');

    }
    catch (Throwable $e) {

        // Clean up newly uploaded image if update failed
        if ($newImage !== null) {
            delete_unused_product_image($newImage);
        }

        $error = $e instanceof PDOException
            ? 'Database error. Unable to update product.'
            : $e->getMessage();
    }
}


// ============================================================
// 4. DISPLAY UPDATE FORM
// ============================================================

require '../_head.php';
?>

<div class="auth-wrapper">

    <div class="auth-card" style="max-width:650px;">

        <h2>Update Product</h2>

        <p class="auth-subtitle">
            Edit existing grocery product information.
        </p>


        <?php if ($error !== ''): ?>

            <div class="alert-error">
                <?= encode($error) ?>
            </div>

        <?php endif; ?>


        <form method="post" enctype="multipart/form-data">

            <?= csrf_field() ?>


            <div class="form-group">

                <label>Product Name</label>

                <input
                    type="text"
                    name="product_name"
                    maxlength="150"
                    value="<?= encode($product['product_name']) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>Product Category</label>

                <select name="category_id" required>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int) $category['category_id'] ?>"
                            <?= (int) $product['category_id'] === (int) $category['category_id'] ? 'selected' : '' ?>
                        >
                            <?= encode($category['category_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="form-group">

                <label>Product Description</label>

                <textarea
                    name="product_description"
                    rows="4"
                    maxlength="10000"
                ><?= encode($product['product_description'] ?? '') ?></textarea>

            </div>


            <div class="form-row">

                <div class="form-group">

                    <label>Price (RM)</label>

                    <input
                        type="number"
                        name="price"
                        min="0.01"
                        max="99999999.99"
                        step="0.01"
                        value="<?= encode($product['price']) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Stock Quantity</label>

                    <input
                        type="number"
                        name="stock_quantity"
                        min="0"
                        step="1"
                        value="<?= (int) $product['stock_quantity'] ?>"
                        required
                    >

                </div>

            </div>


            <div class="form-group">

                <label>Current Product Image</label>

                <?php if (!empty($product['product_image'])): ?>

                    <img
                        src="/products/<?= rawurlencode(basename($product['product_image'])) ?>"
                        alt="Current Product"
                        style="display:block;width:150px;height:150px;object-fit:contain;"
                    >

                <?php endif; ?>

            </div>


            <div class="form-group">

                <label>Replace Product Image (Optional)</label>

                <input
                    type="file"
                    id="product_image"
                    name="product_image"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <p style="font-size:12px;color:#64748b;margin-top:5px;">
                    Leave empty to keep the current image.
                </p>

                <img
                    id="image_preview"
                    src=""
                    alt="New image preview"
                    style="display:none;width:150px;height:150px;object-fit:contain;margin-top:12px;"
                >

            </div>


            <button type="submit" class="btn-submit">
                Update Product
            </button>


            <a
                href="list.php"
                class="btn-submit"
                style="display:block;text-align:center;text-decoration:none;background:#0f172a;"
            >
                Cancel
            </a>

        </form>

    </div>

</div>


<script>
document.getElementById('product_image')
.addEventListener('change', function () {

    const file = this.files[0];
    const preview = document.getElementById('image_preview');

    if (!file) {
        preview.style.display = 'none';
        preview.src = '';
        return;
    }

    preview.src = URL.createObjectURL(file);
    preview.style.display = 'block';

});
</script>


<?php require '../_foot.php'; ?>
