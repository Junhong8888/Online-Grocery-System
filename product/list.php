
<?php
require '../_base.php';

$search = trim(get('search', ''));
$error = '';

// ============================================================
// 1. GET FILTER VALUES
// ============================================================

// Selected categories (multiple selections allowed)
$selectedCategories = $_GET['category'] ?? [];

if (!is_array($selectedCategories)) {
    $selectedCategories = [];
}

// Convert category IDs to integers
$selectedCategories = array_values(array_unique(array_filter(
    array_map('intval', $selectedCategories),
    function ($id) {
        return $id > 0;
    }
)));

// Available price ranges
$priceRanges = [
    'under5' => [
        'label' => 'Under RM5',
        'min' => null,
        'max' => 5
    ],
    '5_10' => [
        'label' => 'RM5 - RM10',
        'min' => 5,
        'max' => 10
    ],
    '10_20' => [
        'label' => 'RM10 - RM20',
        'min' => 10,
        'max' => 20
    ],
    '20_30' => [
        'label' => 'RM20 - RM30',
        'min' => 20,
        'max' => 30
    ],
    '30_50' => [
        'label' => 'RM30 - RM50',
        'min' => 30,
        'max' => 50
    ],
    '50plus' => [
        'label' => 'RM50+',
        'min' => 50,
        'max' => null
    ]
];

$selectedPrice = get('price', '');

if (!array_key_exists($selectedPrice, $priceRanges)) {
    $selectedPrice = '';
}


// ============================================================
// 1B. GET SORTING VALUE - WEEK 5
// ============================================================

$sortOptions = [
    'relevance'  => 'Relevance',
    'price_low'  => 'Low Price to High',
    'price_high' => 'High Price to Low',
    'newest'     => 'Newest Products'
];

$selectedSort = get('sort', 'relevance');

// Validate sorting selection
if (!array_key_exists($selectedSort, $sortOptions)) {
    $selectedSort = 'relevance';
}


// ============================================================
// 2. ADD PRODUCT TO SHOPPING CART
// ============================================================

if (is_post()) {

    verify_csrf();

    $product_id = (int) post('product_id', 0);
    $productQty = (int) post('productQty', 0);
    $price      = (int) post('product_price',0);
    $user_id    = (int) ($_SESSION['user_id'] ?? 0);

     if ($product_id <= 0 || $productQty <= 0) {
        http_response_code(400);
        $error = 'Invalid product or quantity.';
    } elseif($user_id <= 0){
        $checkStmt = $pdo->prepare('SELECT product_id, product_name, stock_quantity FROM products WHERE product_id = ?');
        $checkStmt->execute([$product_id]);
        $product = $checkStmt->fetch();

        if (!$product) {
            http_response_code(404);
            $error = 'Product not found.';
        } else {
            $stockQty   = (int) $product['stock_quantity'];
            $cart       = get_cart();
            $currentQty = (is_array($cart) && isset($cart[$product_id])) ? (int) $cart[$product_id] : 0;
            $newQty     = min(10, $currentQty + $productQty);

            if ($newQty > $stockQty) {
                temp('info', 'Only ' . $stockQty . ' left in stock for ' . $product['product_name'] . '.');
                redirect();
            }

            update_cart($product_id, $newQty);
            temp('info', 'Added ' . $productQty . ' x ' . $product['product_name'] . ' to cart.');
            redirect();

        }
    } else {
        $checkStmt = $pdo->prepare('SELECT product_id, product_name, stock_quantity FROM products WHERE product_id = ?');
        $checkStmt->execute([$product_id]);
        $product = $checkStmt->fetch();

        if (!$product) {
            http_response_code(404);
            $error = 'Product not found.';
        } else {
            //Check whether a current cart item exist
            //If yes, then update, else insert
            $checkStmt = $pdo->prepare('SELECT cart_item_id,quantity FROM cart_items WHERE product_id = ? AND user_id = ?');
            $checkStmt->execute([$product_id,$user_id]);
            $cart = $checkStmt->fetch();
            if($cart){
                $productQty += $cart['quantity']; 
                $cart_item_id = $cart['cart_item_id'];

                $sql = 'UPDATE cart_items SET quantity = :productQty WHERE cart_item_id = :cart_item_id';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'productQty' => $productQty,
                    'cart_item_id' => $cart_item_id
                ]);
            }else{
                $sql = 'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user_id, :product_id, :productQty)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'user_id'    => $user_id,
                    'product_id' => $product_id,
                    'productQty' => $productQty,
                ]);
            }
            $message = 'Added ' . $productQty . ' x ' . $product['product_name'] . ' to cart.';
        }
        temp('info', 'Record inserted');
        redirect();
    }
}


// ============================================================
// 3. RETRIEVE CATEGORIES FROM DATABASE
// ============================================================

$categoryStmt = $pdo->query(
    'SELECT
        c.category_id,
        c.category_name,
        COUNT(p.product_id) AS product_count

     FROM categories c

     LEFT JOIN products p
        ON c.category_id = p.category_id

     GROUP BY c.category_id, c.category_name

     ORDER BY c.category_name ASC'
);

$categories = $categoryStmt->fetchAll();


// Remove selected IDs that do not exist in the database
$validCategoryIds = array_map(
    'intval',
    array_column($categories, 'category_id')
);

$selectedCategories = array_values(array_intersect(
    $selectedCategories,
    $validCategoryIds
));


// ============================================================
// 4. BUILD PRODUCT FILTER QUERY
// ============================================================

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

        WHERE 1 = 1';

$params = [];


// ------------------------------------------------------------
// 4A. PRODUCT SEARCH
// ------------------------------------------------------------

if ($search !== '') {

    $sql .= ' AND (
                p.product_name LIKE ?
                OR p.product_description LIKE ?
                OR c.category_name LIKE ?
              )';

    $keyword = '%' . $search . '%';

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}


// ------------------------------------------------------------
// 4B. CATEGORY FILTERING
// ------------------------------------------------------------

if (!empty($selectedCategories)) {

    $placeholders = implode(
        ',',
        array_fill(0, count($selectedCategories), '?')
    );

    $sql .= " AND p.category_id IN ($placeholders)";

    foreach ($selectedCategories as $categoryId) {
        $params[] = $categoryId;
    }
}


// ------------------------------------------------------------
// 4C. PRICE RANGE FILTERING
// ------------------------------------------------------------

if ($selectedPrice !== '') {

    $range = $priceRanges[$selectedPrice];

    if ($range['min'] === null) {

        // Under RM5
        $sql .= ' AND p.price < ?';
        $params[] = $range['max'];

    } elseif ($range['max'] === null) {

        // RM50+
        $sql .= ' AND p.price >= ?';
        $params[] = $range['min'];

    } else {

        // Other price ranges
        $sql .= ' AND p.price >= ? AND p.price < ?';

        $params[] = $range['min'];
        $params[] = $range['max'];
    }
}


// ------------------------------------------------------------
// 4D. FINAL PRODUCT ORDERING - WEEK 5
// ------------------------------------------------------------

switch ($selectedSort) {

    case 'price_low':
        // Lowest price first
        $sql .= ' ORDER BY p.price ASC, p.product_id ASC';
        break;

    case 'price_high':
        // Highest price first
        $sql .= ' ORDER BY p.price DESC, p.product_id ASC';
        break;

    case 'newest':
        // Most recently added products first
        // products.created_at exists in database/database.sql
        $sql .= ' ORDER BY p.created_at DESC, p.product_id DESC';
        break;

    case 'relevance':
    default:
        // Default listing order
        $sql .= ' ORDER BY p.product_id ASC';
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll();

// ============================================================
// 4E. GET MEMBER WISHLIST PRODUCT IDS
// ============================================================

$wishlistProductIds = [];

if (is_member()) {
    $wishlistStmt = $pdo->prepare(
        'SELECT product_id FROM wishlist WHERE user_id = ?'
    );
    $wishlistStmt->execute([(int) $_SESSION['user_id']]);

    $wishlistProductIds = array_fill_keys(
        array_map('intval', $wishlistStmt->fetchAll(PDO::FETCH_COLUMN)),
        true
    );
}

// ============================================================
// 5. DISPLAY PAGE
// ============================================================

require '../_head.php';
?>

<div class="product-page">

    <!-- ================================================== -->
    <!-- LEFT FILTER SIDEBAR -->
    <!-- ================================================== -->

    <aside class="product-sidebar">

        <form method="get" action="list.php" id="filterForm">

            <!-- Preserve existing search -->
            <input
                type="hidden"
                name="search"
                value="<?= encode($search) ?>"
            >

            <!-- Preserve sorting when price/category filters change -->
            <input
                type="hidden"
                name="sort"
                value="<?= encode($selectedSort) ?>"
            >

            <div class="filter-heading">
                <h3>
                    <span class="filter-icon">☷</span>
                    Filters
                </h3>
            </div>


            <!-- ========================================== -->
            <!-- PRICE FILTER -->
            <!-- ========================================== -->

            <div class="filter-section">

                <h4>Price</h4>

                <div class="filter-options">

                    <?php foreach ($priceRanges as $key => $range): ?>

                        <label class="filter-option">

                            <input
                                type="radio"
                                name="price"
                                value="<?= encode($key) ?>"
                                <?= $selectedPrice === $key ? 'checked' : '' ?>
                                onchange="this.form.submit()"
                            >

                            <span>
                                <?= encode($range['label']) ?>
                            </span>

                        </label>

                    <?php endforeach; ?>

                </div>

            </div>


            <!-- ========================================== -->
            <!-- CATEGORY FILTER -->
            <!-- ========================================== -->

            <div class="filter-section">

                <h4>Category</h4>

                <div class="filter-options">

                    <?php foreach ($categories as $category): ?>

                        <label class="filter-option category-option">

                            <input
                                type="checkbox"
                                name="category[]"
                                value="<?= (int) $category['category_id'] ?>"
                                <?= in_array(
                                    (int) $category['category_id'],
                                    $selectedCategories,
                                    true
                                ) ? 'checked' : '' ?>
                                onchange="this.form.submit()"
                            >

                            <span class="category-name">
                                <?= encode($category['category_name']) ?>
                            </span>

                            <span class="category-count">
                                <?= (int) $category['product_count'] ?>
                            </span>

                        </label>

                    <?php endforeach; ?>

                </div>

            </div>


            <!-- ========================================== -->
            <!-- CLEAR FILTERS -->
            <!-- ========================================== -->

            <div class="filter-actions">

                <a
                    href="list.php<?= $search !== ''
                        ? '?search=' . urlencode($search)
                        : '' ?>"
                    class="clear-filter-btn"
                >
                    Clear Filters
                </a>

            </div>

        </form>

    </aside>


    <!-- ================================================== -->
    <!-- RIGHT PRODUCT LISTING -->
    <!-- ================================================== -->

    <section class="product-content">

        <h2>Product Listing</h2>

        <p class="product-subtitle">
            Browse our available grocery products.
        </p>


        <!-- ADMIN ADD PRODUCT BUTTON -->

        <?php if (is_admin()): ?>

            <p style="margin:15px 0;">

                <a
                    href="insert.php"
                    style="
                        display:inline-block;
                        padding:10px 20px;
                        background:#00695c;
                        color:white;
                        text-decoration:none;
                        border-radius:6px;
                        font-weight:bold;
                    "
                >
                    + Add New Product
                </a>

            </p>

        <?php endif; ?>


        <!-- ERROR MESSAGE -->

        <?php if ($error !== ''): ?>

            <div class="alert-error">
                <?= encode($error) ?>
            </div>

        <?php endif; ?>


        <!-- SEARCH INFORMATION -->

        <?php if ($search !== ''): ?>

            <p class="search-result-text">

                Search results for:
                <strong><?= encode($search) ?></strong>

                <a href="list.php">Clear Search</a>

            </p>

        <?php endif; ?>


        <!-- ACTIVE FILTER INFORMATION -->

        <?php if (!empty($selectedCategories) || $selectedPrice !== ''): ?>

            <p class="active-filter-text">

                Active filters:

                <?php if ($selectedPrice !== ''): ?>

                    <strong>
                        <?= encode($priceRanges[$selectedPrice]['label']) ?>
                    </strong>

                <?php endif; ?>

                <?php foreach ($categories as $category): ?>

                    <?php if (in_array(
                        (int) $category['category_id'],
                        $selectedCategories,
                        true
                    )): ?>

                        <strong>
                            <?= encode($category['category_name']) ?>
                        </strong>

                    <?php endif; ?>

                <?php endforeach; ?>

            </p>

        <?php endif; ?>


        <!-- ================================================== -->
        <!-- PRODUCT COUNT AND SORTING -->
        <!-- ================================================== -->

        <div class="product-toolbar">

            <!-- LEFT: TOTAL PRODUCT COUNT -->
            <p class="product-total">
                Total Products Found:
                <strong><?= count($products) ?></strong>
            </p>

            <!-- RIGHT: SORTING DROPDOWN -->
            <form method="get" action="list.php" class="sort-form">

                <!-- Preserve search -->
                <input
                    type="hidden"
                    name="search"
                    value="<?= encode($search) ?>"
                >

                <!-- Preserve selected price range -->
                <input
                    type="hidden"
                    name="price"
                    value="<?= encode($selectedPrice) ?>"
                >

                <!-- Preserve selected categories -->
                <?php foreach ($selectedCategories as $categoryId): ?>
                    <input
                        type="hidden"
                        name="category[]"
                        value="<?= (int) $categoryId ?>"
                    >
                <?php endforeach; ?>

                <select
                    name="sort"
                    class="sort-select"
                    onchange="this.form.submit()"
                    aria-label="Sort products"
                >
                    <?php foreach ($sortOptions as $key => $label): ?>
                        <option
                            value="<?= encode($key) ?>"
                            <?= $selectedSort === $key ? 'selected' : '' ?>
                        >
                            <?= encode($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

            </form>

        </div>


        <!-- PRODUCT CARD GRID -->
        <?php if (count($products) > 0): ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <?php
                    $productId = (int) $product['product_id'];
                    $stock = (int) $product['stock_quantity'];
                    $imageName = basename($product['product_image'] ?? '');
                    $imagePath = '../products/' . rawurlencode($imageName);
                    ?>

                    <article class="product-card">

                        <?php if (!is_admin()): ?>
                            <form action="/product/wishlist_toggle.php"
                                  method="post"
                                  class="wishlist-heart-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="product_id" value="<?= $productId ?>">
                                <input type="hidden" name="return_to"
                                       value="<?= encode($_SERVER['REQUEST_URI'] ?? '/product/list.php') ?>">
                                <button type="submit"
                                        class="wishlist-heart-button<?= isset($wishlistProductIds[$productId]) ? ' is-wishlisted' : '' ?>"
                                        aria-label="<?= isset($wishlistProductIds[$productId]) ? 'Remove from wishlist' : 'Add to wishlist' ?>"
                                        title="<?= isset($wishlistProductIds[$productId]) ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                                    <?= isset($wishlistProductIds[$productId]) ? '♥' : '♡' ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <a
                            href="detail.php?id=<?= $productId ?>"
                            class="product-image-link"
                            aria-label="View <?= encode($product['product_name']) ?> details"
                        >
                            <div class="product-image-wrapper">
                                <img
                                    src="<?= encode($imagePath) ?>"
                                    alt="<?= encode($product['product_name']) ?>"
                                    class="product-card-image"
                                    onerror="this.onerror=null;this.src='/images/info.png';"
                                >
                            </div>
                        </a>

                        <div class="product-card-body">
                            <h3 class="product-card-name">
                                <a href="detail.php?id=<?= $productId ?>">
                                    <?= encode($product['product_name']) ?>
                                </a>
                            </h3>

                            <p class="product-card-price">
                                RM<?= number_format((float) $product['price'], 2) ?>
                            </p>

                            <div class="product-card-stock">
                                <span>Available Stock</span>
                                <strong><?= $stock ?> units</strong>
                            </div>

                            <?php if (is_admin()): ?>
                                <div class="product-admin-actions">
                                    <a href="update.php?id=<?= $productId ?>" class="product-edit-btn">Edit</a>
                                    <a href="delete.php?id=<?= $productId ?>" class="product-delete-btn">Delete</a>
                                </div>
                            <?php endif; ?>

                            <?php if ($stock > 0): ?>
                                <form action="" method="post" class="product-cart-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= $productId ?>">
                                    <input type="hidden" name="product_qty" value="<?= $stock ?>">
                                    <input type="hidden" name="product_name" value="<?= encode($product['product_name']) ?>">

                                    <?php if(!is_admin()): ?>
                                        <div class="quantity-control">
                                            <button type="button" class="quantity-btn quantity-minus" aria-label="Decrease quantity">−</button>
                                            <input
                                                type="number"
                                                name="productQty"
                                                class="quantity-input"
                                                value="1"
                                                min="1"
                                                max="<?= $stock ?>"
                                                step="1"
                                                required
                                                aria-label="Product quantity"
                                            >
                                            <button type="button" class="quantity-btn quantity-plus" aria-label="Increase quantity">+</button>
                                        </div>
                                        
                                        <button type="submit" class="product-add-btn">Add to Cart</button>
                                    <?php endif ?>
                                </form>
                            <?php else: ?>
                                <p class="product-out-of-stock">Out of Stock</p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="no-products">No products found.</p>
        <?php endif; ?>

        <!-- BACK TO HOME -->
         <div class="auth-footer product-back-home">
            <a href="../index.php">Back to Home</a>
        </div>

    </section>

</div>


<!-- ====================================================== -->
<!-- HEADER SEARCH BAR CONNECTION -->
<!-- ====================================================== -->

<script>

$(function () {
    $('.product-card').each(function () {
        const $card = $(this);
        const stock = parseInt($card.find('input[name="product_qty"]').val(), 10) || 0;
        const prodName = ($card.find('input[name="product_name"]').val() || '').trim();

        if (stock > 0 && stock <= 5) {
            // Better UX than alert(): render a badge/note on the card instead of blocking popups
            $card.find('.product-card-stock').append(
                `<span class="low-stock-badge" style="color:red;">Low stock: ${prodName}</span>`
            );
        }
    });
});

$(function () {
    $('.product-cart-form').each(function () {
        const form = $(this);
        const input = form.find('.quantity-input');

        form.find('.quantity-minus').on('click', function () {
            const min = parseInt(input.attr('min'), 10) || 1;
            const current = parseInt(input.val(), 10) || min;
            input.val(Math.max(min, current - 1));
        });

        form.find('.quantity-plus').on('click', function () {
            const max = parseInt(input.attr('max'), 10) || 1;
            const current = parseInt(input.val(), 10) || 1;
            input.val(Math.min(max, current + 1));
        });

        input.on('change', function () {
            const min = parseInt(input.attr('min'), 10) || 1;
            const max = parseInt(input.attr('max'), 10) || 1;
            let value = parseInt(input.val(), 10);
            if (Number.isNaN(value)) value = min;
            input.val(Math.min(max, Math.max(min, value)));
        });
    });
});
</script>


<script>
$(function () {

    const searchInput = $('#searchBar');

    searchInput.val(<?= json_encode($search) ?>);

    searchInput.on('keydown', function (e) {

        if (e.key === 'Enter') {

            e.preventDefault();

            const keyword = $(this).val().trim();

            // Preserve existing category and price filters
            const params = new URLSearchParams(
                window.location.search
            );

            params.set('search', keyword);

            if (keyword === '') {
                params.delete('search');
            }

            window.location.href =
                'list.php?' + params.toString();

        }

    });

});
</script>


<?php require '../_foot.php'; ?>
