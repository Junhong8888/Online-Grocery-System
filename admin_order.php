<?php
include '_base.php';

// ----------------------------------------------------------------------------

// (1) Authorization (member)

// (2) Return orders )
$arr = [];

$stm = $pdo->query('SELECT o.*,u.*,SUM(quantity) AS total_quantity FROM `orders` AS o 
                        JOIN `order_items` AS oi ON o.order_id = oi.order_id JOIN users AS u ON u.user_id = o.user_id 
                        GROUP BY o.order_id ORDER BY o.order_id DESC');
$arr = $stm->fetchAll();

$stm = $pdo->query('SELECT SUM(total_amount) AS grand_total FROM `orders`');

$grand_total = $stm->fetch();

$stm = $pdo->query('SELECT SUM(quantity) AS total_count FROM `order_items`');

$total_count = $stm->fetch();

// ----------------------------------------------------------------------------

$_title = 'Order | Listing';
include '_head.php';
?>

<style>

    
</style>

<div class="auth-wrapper">
    <div class="auth-card orders-card">
        <h2>Order Listing</h2>
        <p class="auth-subtitle"><?= count($arr) ?> record(s)</p>

        <table class="table">
            <thead>
                <tr>
                    <th>Id</th>
                    <th>Username</th>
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
                    <td><?= htmlspecialchars((string)$o["username"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["order_date"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["total_quantity"]) ?></td>
                    <td><?= htmlspecialchars((string)$o["total_amount"]) ?></td>
                    <td>
                        <button type="button" data-get="/order/detail.php?order_id=<?= urlencode((string)$o["order_id"]) ?>&user_id=<?= urlencode((string)$o["user_id"]) ?>">Detail</button> 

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
                <tfoot>  
                    <tr>
                        <th colspan="3">Total</th>
                        <th><?= $total_count["total_count"] ?></th>
                        <th colspan="2"><?= $grand_total["grand_total"] ?></th>
                    </tr>
                </tfoot>
        </table>

        <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px; font-size: 14px; font-weight: 600;">
            <a href="/index.php" style="color: #00665c; text-decoration: none;">Back to Home</a>
            <a href="/admin_members.php" style="color: #00665c; text-decoration: none;">Manage Members</a>
            <a href="/logout.php" style="color: #00665c; text-decoration: none;">Log Out</a>
        </div>
    </div>
</div>

<?php
include '_foot.php';