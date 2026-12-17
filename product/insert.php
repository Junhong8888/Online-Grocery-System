
<?php
require '../_base.php';
require_admin();

require 'product_helpers.php';

$_title = 'Add Product';

$error = '';

$product_name = '';
$category_id = '';
$product_description = '';
$price = '';
$stock_quantity = '';


// ============================================================
// 1. LOAD CATEGORIES
// ============================================================

$stmt = $pdo->query(
    'SELECT category_id, category_name
     FROM categories
     ORDER BY category_name'
);

$categories = $stmt->fetchAll();


// ============================================================
// 2. PROCESS FORM
// ============================================================

if (is_post()) {

    verify_csrf();

    $product_name = post('product_name', '');
    $category_id = (int) post('category_id', 0);
    $product_description = post('product_description', '');
    $price = post('price', '');
    $stock_quantity = post('stock_quantity', '');

    $newImage = null;

    try {

        // Validate product name
        if ($product_name === '' || strlen($product_name) > 150) {
            throw new RuntimeException(
                'Product name is required (maximum 150 characters).'
            );
        }

        // Validate category
        $check = $pdo->prepare(
            'SELECT COUNT(*)
             FROM categories
             WHERE category_id = ?'
        );

        $check->execute([$category_id]);

        if ($category_id <= 0 || (int) $check->fetchColumn() === 0) {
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
        if (
            !is_money($price) ||
            !preg_match('/^\d+(\.\d{1,2})?$/', $price) ||
            (float) $price <= 0 ||
            (float) $price > 99999999.99
        ) {
            throw new RuntimeException(
                'Enter a valid price.'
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

        // Upload product image
        $newImage = save_product_image();

        if ($newImage === null) {
            throw new RuntimeException(
                'Please select a product image.'
            );
        }

        // Insert product
        $sql = 'INSERT INTO products
                (
                    category_id,
                    product_name,
                    product_description,
                    price,
                    stock_quantity,
                    product_image
                )
                VALUES (?, ?, ?, ?, ?, ?)';

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $category_id,
            $product_name,
            $product_description,
            $price,
            $stock_quantity,
            $newImage
        ]);

        temp('info', 'Product added successfully.');

        redirect('list.php');

    } catch (Throwable $e) {

        // Remove uploaded image if insertion failed
        if ($newImage !== null) {
            delete_unused_product_image($newImage);
        }

        $error = $e instanceof PDOException
            ? 'Database error. Unable to add product.'
            : $e->getMessage();
    }
}


// ============================================================
// 3. DISPLAY FORM
// ============================================================

require '../_head.php';
?>

<div class="auth-wrapper">

    <div class="auth-card" style="max-width:650px;">

        <h2>Add New Product</h2>

        <p class="auth-subtitle">
            Enter the information of a new grocery product.
        </p>

        <?php if ($error !== ''): ?>

            <div class="alert-error">
                <?= encode($error) ?>
            </div>

        <?php endif; ?>


        <form method="post" enctype="multipart/form-data">

            <?= csrf_field() ?>


            <div class="form-group">

                <label for="product_name">
                    Product Name
                </label>

                <input
                    type="text"
                    id="product_name"
                    name="product_name"
                    maxlength="150"
                    value="<?= encode($product_name) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="category_id">
                    Product Category
                </label>

                <select
                    id="category_id"
                    name="category_id"
                    required
                >

                    <option value="">
                        Select Category
                    </option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int) $category['category_id'] ?>"
                            <?= $category_id == $category['category_id'] ? 'selected' : '' ?>
                        >
                            <?= encode($category['category_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="form-group">

                <label for="product_description">
                    Product Description
                </label>

                <textarea
                    id="product_description"
                    name="product_description"
                    rows="4"
                    maxlength="10000"
                ><?= encode($product_description) ?></textarea>

            </div>


            <div class="form-row">

                <div class="form-group">

                    <label for="price">
                        Price (RM)
                    </label>

                    <input
                        type="number"
                        id="price"
                        name="price"
                        min="0.01"
                        max="99999999.99"
                        step="0.01"
                        value="<?= encode($price) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="stock_quantity">
                        Stock Quantity
                    </label>

                    <input
                        type="number"
                        id="stock_quantity"
                        name="stock_quantity"
                        min="0"
                        step="1"
                        value="<?= encode($stock_quantity) ?>"
                        required
                    >

                </div>

            </div>


            <!-- Product Image Drag and Drop -->

            <div class="form-group">

                <label>Product Image</label>

                <label
                    for="product_image"
                    class="image-drop-area"
                    id="product_drop_area"
                >

                    <span class="drop-icon">+</span>

                    <p id="product_drop_text">
                        Drag and drop your product image here
                    </p>

                    <small>
                        or click to browse files
                        <br>
                        JPG, PNG or WEBP (Maximum 2 MB)
                    </small>

                    <input
                        type="file"
                        id="product_image"
                        name="product_image"
                        accept=".jpg,.jpeg,.png,.webp"
                        style="display:none;"
                    >

                </label>

                <img
                    id="image_preview"
                    src=""
                    alt="Product Image Preview"
                    style="display:none;"
                >

                <p id="product_client_error"
                   style="display:none;color:#dc2626;font-size:12px;margin-top:8px;">
                </p>

            </div>


            <button type="submit" class="btn-submit">
                Add Product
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


<!-- Product Image Drag and Drop -->

<script>
(function () {

    const input = document.getElementById('product_image');
    const dropArea = document.getElementById('product_drop_area');
    const preview = document.getElementById('image_preview');
    const error = document.getElementById('product_client_error');

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    let previewURL = '';

    function showFile(file) {

        error.style.display = 'none';

        if (!file) {
            return;
        }

        if (!allowedTypes.includes(file.type)) {
            error.textContent = 'Only JPG, PNG and WEBP images are allowed.';
            error.style.display = 'block';
            input.value = '';
            preview.style.display = 'none';
            return;
        }

        if (file.size > 2097152) {
            error.textContent = 'File size must be less than 2MB.';
            error.style.display = 'block';
            input.value = '';
            preview.style.display = 'none';
            return;
        }

        if (previewURL) {
            URL.revokeObjectURL(previewURL);
        }

        previewURL = URL.createObjectURL(file);
        preview.src = previewURL;
        preview.style.display = 'block';
    }

    input.addEventListener('change', function () {
        showFile(this.files[0]);
    });

    dropArea.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropArea.classList.add('drag-over');
    });

    dropArea.addEventListener('dragleave', function (e) {
        e.preventDefault();
        dropArea.classList.remove('drag-over');
    });

    dropArea.addEventListener('drop', function (e) {
        e.preventDefault();
        dropArea.classList.remove('drag-over');

        const file = e.dataTransfer.files[0];

        if (file) {
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;

            showFile(file);
        }
    });

})();
</script>


<?php require '../_foot.php'; ?>
