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
                    <td>
                        <button type="button" data-get="detail.php?order_id=<?= urlencode((string)$o["order_id"]) ?>">Detail</button> 

                            <div class="popup">
                            <?php
                                $stm = $pdo->prepare('
                                    SELECT p.product_image
                                    FROM order_items AS i
                                    JOIN products AS p ON i.product_id = p.product_id
                                    WHERE i.order_id = ?
                                ');
                                $stm->execute([$o["order_id"]]);
                                $photos = $stm->fetchAll(PDO::FETCH_COLUMN);
                                foreach ($photos as $photo) {
                                    $safePhoto = htmlspecialchars((string)$photo, ENT_QUOTES, 'UTF-8');
                                    echo "<img src='/products/{$safePhoto}' alt='Product photo'>";
                                }
                            ?>
                        </div>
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