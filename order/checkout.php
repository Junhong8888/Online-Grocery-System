
<?php
require '../_base.php';

// ============================================
// 1. MEMBER AUTHORIZATION
// ============================================

require_login();

if (!is_member()) {
    http_response_code(403);
    exit('Only members can checkout.');
}

$user_id = (int) $_SESSION['user_id'];


// ============================================
// 2. GET MEMBER CART
// ============================================

function get_member_checkout_cart($pdo, $user_id) {

    $stmt = $pdo->prepare(
        'SELECT
            ci.cart_item_id,
            ci.product_id,
            ci.quantity,
            p.product_name,
            p.price,
            p.stock_quantity
         FROM cart_items ci
         JOIN products p ON p.product_id = ci.product_id
         WHERE ci.user_id = ?
         ORDER BY ci.cart_item_id
         FOR UPDATE'
    );

    $stmt->execute([$user_id]);

    return $stmt->fetchAll();
}

$stmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM cart_items
     WHERE user_id = ?'
);

$stmt->execute([$user_id]);

if ((int) $stmt->fetchColumn() === 0) {
    temp('info', 'Your shopping cart is empty.');
    redirect('/product/list.php');
}


// ============================================
// 3. PROCESS CHECKOUT
// ============================================

$error = '';
$shipping_address = '';

if (is_post()) {

    verify_csrf();

    $shipping_address = trim(
        post('shipping_address', '')
    );

    if ($shipping_address === '') {

        $error = 'Please enter your shipping address.';

    } elseif (strlen($shipping_address) > 2000) {

        $error = 'Shipping address is too long.';

    } else {

        try {

            // Begin transaction
            $pdo->beginTransaction();

            // Retrieve and lock current cart products
            $carts = get_member_checkout_cart(
                $pdo,
                $user_id
            );

            if (empty($carts)) {
                throw new RuntimeException(
                    'Your shopping cart is empty.'
                );
            }

            $total = 0;

            // Check stock and calculate total
            foreach ($carts as $cart) {

                $quantity = (int) $cart['quantity'];
                $stock = (int) $cart['stock_quantity'];

                if ($quantity <= 0 || $quantity > $stock) {

                    throw new RuntimeException(
                        $cart['product_name'] .
                        ' does not have enough stock.'
                    );
                }

                $total +=
                    $quantity * (float) $cart['price'];
            }

            // Insert order
            $stmt = $pdo->prepare(
                'INSERT INTO orders
                    (user_id, total_amount, order_status, shipping_address)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $user_id,
                $total,
                'Pending',
                $shipping_address
            ]);

            $order_id = (int) $pdo->lastInsertId();

            // Prepare order item insertion
            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items
                    (order_id, product_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)'
            );

            // Prepare stock reduction
            $stockStmt = $pdo->prepare(
                'UPDATE products
                 SET stock_quantity = stock_quantity - ?
                 WHERE product_id = ?
                 AND stock_quantity >= ?'
            );

            foreach ($carts as $cart) {

                $product_id = (int) $cart['product_id'];
                $quantity = (int) $cart['quantity'];
                $price = (float) $cart['price'];

                // Save purchased product
                $itemStmt->execute([
                    $order_id,
                    $product_id,
                    $quantity,
                    $price
                ]);

                // Reduce stock
                $stockStmt->execute([
                    $quantity,
                    $product_id,
                    $quantity
                ]);

                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Unable to update product stock.'
                    );
                }
            }

            // Remove purchased cart items
            $deleteStmt = $pdo->prepare(
                'DELETE FROM cart_items
                 WHERE user_id = ?'
            );

            $deleteStmt->execute([$user_id]);

            // Commit transaction
            $pdo->commit();

            temp(
                'info',
                'Order placed successfully!'
            );

            // Open the new order detail
            redirect(
                '/order/detail.php?id=' . $order_id
            );

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e instanceof PDOException
                ? 'Checkout failed due to a database error. Please try again.'
                : $e->getMessage();
        }
    }
}


// ============================================
// 4. DISPLAY CHECKOUT FORM
// ============================================

$stmt = $pdo->prepare(
    'SELECT
        ci.quantity,
        p.product_name,
        p.price
     FROM cart_items ci
     JOIN products p ON p.product_id = ci.product_id
     WHERE ci.user_id = ?'
);

$stmt->execute([$user_id]);

$carts = $stmt->fetchAll();

$total = 0;

foreach ($carts as $cart) {
    $total +=
        (int) $cart['quantity'] *
        (float) $cart['price'];
}

$_title = 'Order | Checkout';

require '../_head.php';
?>
<div class="auth-wrapper">

    <div class="auth-card" style="max-width:700px;">

        <h2>Checkout</h2>

        <p class="auth-subtitle">
            Confirm your order and enter your shipping address.
        </p>

        <?php if ($error !== ''): ?>

            <div class="alert-error">
                <?= encode($error) ?>
            </div>

        <?php endif; ?>

        <h3>Order Summary</h3>

        <table class="table">

            <tr>
                <th>Product</th>
                <th>Quantity</th>
                <th>Subtotal (RM)</th>
            </tr>

            <?php foreach ($carts as $cart): ?>

                <tr>

                    <td>
                        <?= encode($cart['product_name']) ?>
                    </td>

                    <td>
                        <?= (int) $cart['quantity'] ?>
                    </td>

                    <td>
                        <?= number_format(
                            (int) $cart['quantity'] *
                            (float) $cart['price'],
                            2
                        ) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            <tr>
                <th colspan="2">Total Payment</th>
                <th>RM <?= number_format($total, 2) ?></th>
            </tr>

        </table>

        <form method="post">
        
            <?= csrf_field() ?>

            <div class="form-group">

                <label for="shipping_address">
                    Shipping Address
                </label>

                <textarea
                    id="shipping_address"
                    name="shipping_address"
                    rows="5"
                    maxlength="2000"
                    placeholder="Enter your full shipping address"
                    required
                ><?= encode($shipping_address) ?></textarea>

            </div>

            <button type="submit" class="btn-submit">
                Confirm Order
            </button>

            <a
                href="/order/cart.php"
                class="btn-submit"
                style="display:block;text-align:center;text-decoration:none;background:#0f172a;"
            >
                Back to Cart
            </a>

        </form>

    </div>

</div>

<?php require '../_foot.php'; ?>
