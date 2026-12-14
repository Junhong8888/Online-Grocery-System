
<?php
require '../_base.php';

// ============================================
// 1. MEMBER AUTHORIZATION
// ============================================

require_login();

if (!is_member()) {
    http_response_code(403);
    exit('Only members can access order history.');
}

$user_id = (int) $_SESSION['user_id'];


// ============================================
// 2. RETRIEVE ORDER HISTORY
// ============================================

$sql = '
    SELECT
        o.order_id,
        o.order_date,
        o.total_amount,
        o.order_status,
        COALESCE(SUM(oi.quantity), 0) AS total_quantity
    FROM orders o
    LEFT JOIN order_items oi
        ON o.order_id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY
        o.order_id,
        o.order_date,
        o.total_amount,
        o.order_status
    ORDER BY o.order_id DESC
';

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);

$arr = $stmt->fetchAll();


// ============================================
// 3. DISPLAY PAGE
// ============================================

$_title = 'Order | History';

require '../_head.php';
?>

<style>
    .orders-card {
        max-width: 1100px;
    }

    .orders-card .table {
        width: 80%;
        margin-left: auto;
        margin-right: auto;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0 6px;
    }

    .orders-card .table th,
    .orders-card .table td {
        padding: 12px 14px;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
        text-align: left;
        box-sizing: border-box;
    }

    .orders-card .table th {
        background-color: #f8fafc;
        font-weight: 600;
    }

    .orders-card .table td {
        background-color: #ffffff;
        position: relative;
    }

    .orders-card .table th:first-child,
    .orders-card .table td:first-child {
        border-left: 1px solid #e2e8f0;
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
    }

    .orders-card .table th:last-child,
    .orders-card .table td:last-child {
        border-right: 1px solid #e2e8f0;
        border-top-right-radius: 8px;
        border-bottom-right-radius: 8px;
    }

    .orders-card .table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .orders-card .table a {
        color: #00796b;
        font-weight: 600;
        text-decoration: none;
    }

    .orders-card .table a:hover {
        text-decoration: underline;
    }
</style>

<div class="auth-wrapper">

    <div class="auth-card orders-card">

        <h2>Order History</h2>

        <p class="auth-subtitle">
            <?= count($arr) ?> record(s)
        </p>

        <table class="table">

            <thead>
                <tr>
                    <th>Id</th>
                    <th>Datetime</th>
                    <th>Count</th>
                    <th>Total (RM)</th>
                    <th>Status / Detail</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($arr as $o): ?>

                    <tr>

                        <td>
                            <?= (int) $o['order_id'] ?>
                        </td>

                        <td>
                            <?= encode($o['order_date']) ?>
                        </td>

                        <td>
                            <?= (int) $o['total_quantity'] ?>
                        </td>

                        <td>
                            <?= number_format(
                                (float) $o['total_amount'],
                                2
                            ) ?>
                        </td>

                        <td>

                            <?= encode($o['order_status']) ?>

                            <br>

                            <a href="detail.php?id=<?= (int) $o['order_id'] ?>">
                                Detail
                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($arr)): ?>

                    <tr>
                        <td colspan="5" style="text-align:center;">
                            No orders found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

        <div class="auth-footer">
            <a href="/index.php">Back to Home</a>
        </div>

    </div>

</div>

<?php require '../_foot.php'; ?>
