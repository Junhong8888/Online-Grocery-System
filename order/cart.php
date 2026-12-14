
<?php
require '../_base.php';

// ============================================
// 1. MEMBER AUTHORIZATION
// ============================================

require_login();

if (!is_member()) {
    http_response_code(403);
    exit('Only members can access the shopping cart.');
}

$user_id = (int) $_SESSION['user_id'];


// ============================================
// 2. PROCESS CART ACTIONS
// ============================================

if (is_post()) {

    verify_csrf();

    $action = post('action', '');
    $cart_item_id = (int) post('cart_item_id', 0);

    if ($action === 'CLEAR') {

        $stmt = $pdo->prepare(
            'DELETE FROM cart_items WHERE user_id = ?'
        );

        $stmt->execute([$user_id]);

        temp('info', 'Shopping cart cleared.');
        redirect('cart.php');
    }

    if ($cart_item_id <= 0) {
        temp('info', 'Invalid cart item.');
        redirect('cart.php');
    }

    // Check that the cart item belongs to this member
    $stmt = $pdo->prepare(
        'SELECT ci.cart_item_id, p.stock_quantity
         FROM cart_items ci
         JOIN products p ON p.product_id = ci.product_id
         WHERE ci.cart_item_id = ?
         AND ci.user_id = ?'
    );

    $stmt->execute([$cart_item_id, $user_id]);
    $item = $stmt->fetch();

    if (!$item) {
        temp('info', 'Cart item not found.');
        redirect('cart.php');
    }

    if ($action === 'UPDATE') {

        $quantity = filter_var(
            post('quantity', ''),
            FILTER_VALIDATE_INT
        );

        if ($quantity === false || $quantity < 1) {
            temp('info', 'Please enter a valid quantity.');
            redirect('cart.php');
        }

        if ($quantity > (int) $item['stock_quantity']) {
            temp(
                'info',
                'Only ' . $item['stock_quantity'] . ' units are available.'
            );
            redirect('cart.php');
        }

        $stmt = $pdo->prepare(
            'UPDATE cart_items
             SET quantity = ?
             WHERE cart_item_id = ?
             AND user_id = ?'
        );

        $stmt->execute([
            $quantity,
            $cart_item_id,
            $user_id
        ]);

        temp('info', 'Cart quantity updated successfully.');
        redirect('cart.php');
    }

    if ($action === 'DELETE') {

        $stmt = $pdo->prepare(
            'DELETE FROM cart_items
             WHERE cart_item_id = ?
             AND user_id = ?'
        );

        $stmt->execute([$cart_item_id, $user_id]);

        temp('info', 'Product removed from cart.');
        redirect('cart.php');
    }

    redirect('cart.php');
}


// ============================================
// 3. RETRIEVE CART ITEMS
// ============================================

$sql = '
    SELECT
        ci.cart_item_id,
        ci.product_id,
        ci.quantity,
        p.product_name,
        p.price,
        p.stock_quantity,
        p.product_image
    FROM cart_items ci
    JOIN products p
        ON ci.product_id = p.product_id
    WHERE ci.user_id = ?
    ORDER BY ci.cart_item_id DESC
';

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);

$carts = $stmt->fetchAll();

$total = 0;
$count = 0;

foreach ($carts as $cart) {
    $total += (int) $cart['quantity'] * (float) $cart['price'];
    $count += (int) $cart['quantity'];
}


// ============================================
// 4. DISPLAY CART
// ============================================

$_title = 'Order | Shopping Cart';
require '../_head.php';
?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width:1100px;">

        <h2>Shopping Cart</h2>

        <p class="auth-subtitle">
            <?= count($carts) ?> product(s) in your cart.
        </p>

        <table class="table">

            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price (RM)</th>
                    <th>Quantity</th>
                    <th>Subtotal (RM)</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($carts as $cart): ?>

                    <?php
                    $subtotal =
                        (int) $cart['quantity'] *
                        (float) $cart['price'];
                    ?>

                    <tr>

                        <td>
                            <img
                                src="/products/<?= rawurlencode(basename($cart['product_image'] ?? '')) ?>"
                                alt="<?= encode($cart['product_name']) ?>"
                                style="width:65px;height:65px;object-fit:contain;vertical-align:middle;"
                            >

                            <?= encode($cart['product_name']) ?>
                        </td>

                        <td>
                            <?= number_format((float) $cart['price'], 2) ?>
                        </td>

                        <td>

                            <form method="post">

                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="UPDATE"
                                >

                                <input
                                    type="hidden"
                                    name="cart_item_id"
                                    value="<?= (int) $cart['cart_item_id'] ?>"
                                >

                                <input
                                    type="number"
                                    name="quantity"
                                    value="<?= (int) $cart['quantity'] ?>"
                                    min="1"
                                    max="<?= (int) $cart['stock_quantity'] ?>"
                                    required
                                    style="width:75px;"
                                >

                                <button type="submit">
                                    Update
                                </button>

                            </form>

                        </td>

                        <td>
                            <?= number_format($subtotal, 2) ?>
                        </td>

                        <td>

                            <form method="post">

                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="DELETE"
                                >

                                <input
                                    type="hidden"
                                    name="cart_item_id"
                                    value="<?= (int) $cart['cart_item_id'] ?>"
                                >

                                <button
                                    type="submit"
                                    onclick="return confirm('Remove this product from your cart?')"
                                >
                                    Remove
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($carts)): ?>

                    <tr>
                        <td colspan="5" style="text-align:center;">
                            Your shopping cart is empty.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

            <tfoot>

                <tr>
                    <th colspan="2">Total Quantity</th>
                    <th><?= $count ?></th>
                    <th colspan="2">
                        RM <?= number_format($total, 2) ?>
                    </th>
                </tr>

            </tfoot>

        </table>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:20px;">

            <a
                href="/product/list.php"
                class="btn-submit"
                style="width:auto;text-decoration:none;background:#0f172a;"
            >
                Continue Shopping
            </a>

            <?php if (!empty($carts)): ?>

                <form method="post">

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="action"
                        value="CLEAR"
                    >

                    <button
                        type="submit"
                        onclick="return confirm('Clear your entire cart?')"
                    >
                        Clear Cart
                    </button>

                </form>

                <a
                    href="/order/checkout.php"
                    class="btn-submit"
                    style="width:auto;text-decoration:none;"
                >
                    Proceed to Checkout
                </a>

            <?php endif; ?>

        </div>

    </div>
</div>

<?php require '../_foot.php'; ?>
