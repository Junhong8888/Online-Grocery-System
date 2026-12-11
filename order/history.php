<?php
include '../_base.php';

// ----------------------------------------------------------------------------

// (1) Authorization (member)

// (2) Return orders belonging to the user (descending)
$arr = [];
if (isset($user_id)) {
    $stm = $pdo->prepare('SELECT o.*,SUM(quantity) AS total_quantity FROM `orders` AS o 
                        JOIN `order_items` AS oi ON o.order_id = oi.order_id 
                        WHERE user_id = ? GROUP BY oi.order_id ORDER BY o.order_id DESC');
    $stm->execute([$user_id]);
    $arr = $stm->fetchAll();
}
// ----------------------------------------------------------------------------

$_title = 'Order | History';
include '../_head.php';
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

    .orders-card .table th.right,
    .orders-card .table td.right {
        text-align: right;
    }

    .orders-card .table tbody tr:hover td {
        background-color: #f8fafc;
    }

    .popup {
        display: none;
    }

    tr:hover .popup {
        display: grid;
        grid: auto / repeat(5, auto);
        gap: 4px;
        padding: 6px;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        position: absolute;
        right: 14px;
        top: 100%;
        z-index: 30;
    }

    .popup img {
        width: 50px;
        height: 50px;
        object-fit: cover;
        outline: 1px solid #333;
    }
</style>

<div class="auth-wrapper">
    <div class="auth-card orders-card">
        <h2>Order History</h2>
        <p class="auth-subtitle"><?= count($arr) ?> record(s)</p>

        <p>
            <button type="button" data-post="reset.php" data-confirm>Reset</button>
        </p>

        <table class="table">
            <thead>
                <tr>
                    <th>Id</th>
                    <th>Datetime</th>
                    <th>Count</th>
                    <th>Total (RM)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($arr as $o): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$o["order_id"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["order_date"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["total_quantity"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["total_amount"]) ?></td>
                    <td><button type="button">Detail</button></td>
                </tr>
                <?php endforeach ?>
                <?php foreach ($arr as $o): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$o["order_id"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["order_date"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["total_quantity"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["total_amount"]) ?></td>
                    <td><button type="button">Detail</button></td>
                </tr>
                <?php endforeach ?>
                <?php foreach ($arr as $o): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$o["order_id"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["order_date"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["total_quantity"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["total_amount"]) ?></td>
                    <td>
                        <!-- <button type="button" data-get="detail.php?id=<?= urlencode((string)$o->id) ?>">Detail</button> -->
                        <!-- <div class="popup">
                            <?php
                                $stm = $pdo->prepare('
                                    SELECT p.photo
                                    FROM item AS i
                                    JOIN product AS p ON i.product_id = p.id
                                    WHERE i.order_id = ?
                                ');
                                $stm->execute([$o->id]);
                                $photos = $stm->fetchAll(PDO::FETCH_COLUMN);
                                foreach ($photos as $photo) {
                                    $safePhoto = htmlspecialchars((string)$photo, ENT_QUOTES, 'UTF-8');
                                    echo "<img src='/products/{$safePhoto}' alt='Product photo'>";
                                }
                            ?>
                        </div> -->
                    </td>
                </tr>
                
                <?php endforeach ?>
            </tbody>
        </table>

        <div class="auth-footer">
            <a href="/shop/">Back to Shopping</a>
        </div>
    </div>
</div>

<?php
include '../_foot.php';