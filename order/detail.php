
<?php
require '../_base.php';

// ============================================
// 1. MEMBER AUTHORIZATION
// ============================================

require_login();

if (!is_member()) {
    http_response_code(403);
    exit('Only members can view order details.');
}

$user_id = (int) $_SESSION['user_id'];


// ============================================
// 2. GET ORDER ID
// ============================================

$id = filter_var(
    get('id', ''),
    FILTER_VALIDATE_INT
);

if (!$id || $id <= 0) {
    http_response_code(400);
    exit('Invalid order ID.');
}


// ============================================
// 3. RETRIEVE ORDER
// ============================================

$stmt = $pdo->prepare(
    'SELECT *
     FROM orders
     WHERE order_id = ?
     AND user_id = ?'
);

$stmt->execute([$id, $user_id]);

$o = $stmt->fetch();

if (!$o) {
    http_response_code(404);
    exit('Order not found.');
}


// ============================================
// 4. RETRIEVE ORDER ITEMS
// ============================================

$sql = '
    SELECT
        oi.order_item_id,
        oi.product_id,
        oi.quantity,
        oi.unit_price,
        p.product_name,
        p.product_image
    FROM order_items oi
    JOIN products p
        ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
    ORDER BY oi.order_item_id ASC
';

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);

$arr = $stmt->fetchAll();

$total_quantity = 0;

foreach ($arr as $item) {
    $total_quantity += (int) $item['quantity'];
}


// ============================================
// 5. DISPLAY PAGE
// ============================================

$_title = 'Order | Detail';

require '../_head.php';
?>

<style>
    .popup {
        width: 100px;
        height: 100px;
        object-fit: contain;
    }
</style>

<div class="auth-wrapper">

    <div class="auth-card" style="max-width:1100px;">

        <h2>Order Details</h2>

        <form class="form">

            <label>Order Id</label>

            <b><?= (int) $o['order_id'] ?></b>

            <br><br>

            <label>Datetime</label>

            <div>
                <?= encode($o['order_date']) ?>
            </div>

            <br>

            <label>Count</label>

            <div>
                <?= $total_quantity ?>
            </div>

            <br>

            <label>Total</label>

            <div>
                RM <?= number_format(
                    (float) $o['total_amount'],
                    2
                ) ?>
            </div>

            <br>

            <label>Order Status</label>

            <div>
                <?= encode($o['order_status']) ?>
            </div>

            <br>

            <label>Shipping Address</label>

            <div>
                <?= nl2br(encode($o['shipping_address'])) ?>
            </div>

        </form>

        <p>
            <?= count($arr) ?> item(s)
        </p>

        <table class="table">

            <thead>
                <tr>
                    <th>Product Id</th>
                    <th>Product Name</th>
                    <th>Price (RM)</th>
                    <th>Unit</th>
                    <th>Subtotal (RM)</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($arr as $i): ?>

                    <?php
                    $subtotal =
                        (int) $i['quantity'] *
                        (float) $i['unit_price'];
                    ?>

                    <tr>

                        <td>
                            <?= (int) $i['product_id'] ?>
                        </td>

                        <td>

                            <?php if (!empty($i['product_image'])): ?>

                                <img
                                    src="/products/<?= rawurlencode(basename($i['product_image'])) ?>"
                                    alt="<?= encode($i['product_name']) ?>"
                                    class="popup"
                                >

                            <?php endif; ?>

                            <br>

                            <?= encode($i['product_name']) ?>

                        </td>

                        <td>
                            <?= number_format(
                                (float) $i['unit_price'],
                                2
                            ) ?>
                        </td>

                        <td>
                            <?= (int) $i['quantity'] ?>
                        </td>

                        <td>
                            <?= number_format($subtotal, 2) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                <tr>

                    <th colspan="3"></th>

                    <th>
                        <?= $total_quantity ?>
                    </th>

                    <th>
                        RM <?= number_format(
                            (float) $o['total_amount'],
                            2
                        ) ?>
                    </th>

                </tr>

            </tbody>

        </table>

        <p>
            <a href="history.php" class="btn-submit"
               style="display:inline-block;width:auto;text-decoration:none;background:#0f172a;">
                Back to Order History
            </a>
        </p>

    </div>

</div>

<?php require '../_foot.php'; ?>
