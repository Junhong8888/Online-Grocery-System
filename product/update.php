
<?php
require '../_base.php';
require_admin();

require 'product_helpers.php';

$_title = 'Update Product';

$id = (int) get('id', 0);
$error = '';
$newImage = null;

// Get existing product
$stmt = $pdo->prepare(
    'SELECT * FROM products WHERE product_id = ?'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

// Get categories
$stmt = $pdo->query(
    'SELECT category_id, category_name
     FROM categories
     ORDER BY category_name'
);
$categories = $stmt->fetchAll();

// Update product
if (is_post()) {
    verify_csrf();

    $product_name = post('product_name', '');
    $category_id = (int) post('category_id', 0);
    $product_description = post('product_description', '');
    $price = post('price', '');
    $stock_quantity = post('stock_quantity', '');

    try {
        if ($product_name === '' || strlen($product_name) > 150) {
            throw new RuntimeException('Please enter a valid product name.');
        }

        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM categories WHERE category_id = ?'
        );
        $check->execute([$category_id]);

        if ($category_id <= 0 || (int) $check->fetchColumn() === 0) {
            throw new RuntimeException('Please select a valid category.');
        }

        if (strlen($product_description) > 10000) {
            throw new RuntimeException('Description is too long.');
        }

        if (
            !is_money($price) ||
            !preg_match('/^\d+(\.\d{1,2})?$/', $price) ||
            (float) $price <= 0 ||
            (float) $price > 99999999.99
        ) {
            throw new RuntimeException('Please enter a valid price.');
        }

        if (
            !preg_match('/^\d+$/', $stock_quantity) ||
            (float) $stock_quantity > 2147483647
        ) {
            throw new RuntimeException(
                'Stock must be a non-negative whole number.'
            );
        }

        // Save replacement image if selected
        $newImage = save_product_image();

        // Keep old image if no replacement is uploaded
        $imageToSave = $newImage ?? $product['product_image'];

        $sql = 'UPDATE products
                SET category_id = ?,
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

        // Delete old image after successful update
        if ($newImage !== null) {
            delete_unused_product_image(
                $product['product_image'],
                $id
            );
        }

        temp('info', 'Product updated successfully.');
        redirect('list.php');

    } catch (Throwable $e) {
        if ($newImage !== null) {
            delete_unused_product_image($newImage);
        }

        $error = $e instanceof PDOException
            ? 'Database error. Unable to update product.'
            : $e->getMessage();
    }
}

require '../_head.php';
?>

<div class="auth-wrapper product-update-page">
    <div class="auth-card">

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
                            <?= (int) $product['category_id'] ===
                                (int) $category['category_id']
                                ? 'selected' : '' ?>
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
                        class="update-product-image"
                        src="/products/<?= rawurlencode(basename($product['product_image'])) ?>"
                        alt="Current Product"
                    >
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Replace Product Image (Optional)</label>

                <div class="image-drop-area" id="image_drop_area">
                    <div id="drop_content">
                        <span class="drop-icon">＋</span>

                        <p><strong>Drag and drop your image here</strong></p>

                        <p>or click to browse files</p>

                        <small>JPG, PNG or WEBP (Maximum 2 MB)</small>
                    </div>

                    <img
                        id="image_preview"
                        src=""
                        alt="New image preview"
                    >
                </div>

                <input
                    type="file"
                    id="product_image"
                    name="product_image"
                    accept=".jpg,.jpeg,.png,.webp"
                    hidden
                >

                <p class="update-image-hint">
                    Leave empty to keep the current image.
                </p>
            </div>

            <button type="submit" class="btn-submit">
                Update Product
            </button>

            <a href="list.php" class="update-cancel-btn">
                Cancel
            </a>

        </form>
    </div>
</div>

<script>
const dropArea = document.getElementById('image_drop_area');
const fileInput = document.getElementById('product_image');
const preview = document.getElementById('image_preview');
const dropContent = document.getElementById('drop_content');

const allowedTypes = [
    'image/jpeg',
    'image/png',
    'image/webp'
];

function showPreview(file) {
    if (!file) return;

    if (!allowedTypes.includes(file.type)) {
        alert('Only JPG, PNG and WEBP images are allowed.');
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        alert('Image must not exceed 2 MB.');
        return;
    }

    preview.src = URL.createObjectURL(file);
    preview.style.display = 'block';
    dropContent.style.display = 'none';
}

dropArea.addEventListener('click', function () {
    fileInput.click();
});

fileInput.addEventListener('change', function () {
    showPreview(this.files[0]);
});

dropArea.addEventListener('dragover', function (e) {
    e.preventDefault();
    dropArea.classList.add('drag-over');
});

dropArea.addEventListener('dragleave', function () {
    dropArea.classList.remove('drag-over');
});

dropArea.addEventListener('drop', function (e) {
    e.preventDefault();
    dropArea.classList.remove('drag-over');

    const file = e.dataTransfer.files[0];

    if (!file) return;

    const dataTransfer = new DataTransfer();
    dataTransfer.items.add(file);
    fileInput.files = dataTransfer.files;

    showPreview(file);
});
</script>

<?php require '../_foot.php'; ?>
