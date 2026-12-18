<?php
include '../_base.php';

// ----------------------------------------------------------------------------

// (1) Authorization (member)


// (2) Return order (based on id) belong to the user
if(is_admin()){
    $user_id = req('user_id');
}
$id = req('order_id');
$stm = $pdo->prepare('SELECT * FROM `orders` WHERE order_id = ? AND user_id = ?');
$stm->execute([$id,$user_id]);
$o = $stm -> fetch();
if(!$o) redirect('history.php');

// (3) Return items (and products) belong to the order
$stm = $pdo->prepare('SELECT i.*,p.product_name,p.product_image FROM order_items AS i,products AS p WHERE i.product_id = p.product_id AND i.order_id = ? GROUP BY i.order_item_id');
$stm->execute([$id]);
$arr = $stm->fetchAll();
$count = 0;

// ----------------------------------------------------------------------------

$_title = 'Order | Detail';
include '../_head.php';
?>
<style>
    .form label{
       display: inline-block;
        width: 110px;
        padding: 4px 12px;
        border: 1px solid grey;
        box-sizing: border-box;
        text-align: left;
        margin: 4px 0;
    }

</style>

<div class="auth-wrapper">
    <div class="auth-card orders-card">
        <form class="form">
            <label>Order ID</label>
            <b><?= $o["order_id"] ?></b>
            <br>

            <label>Date Time</label>
            <?= $o["order_date"] ?>
            <br>

            <label>Count</label>
            <?php 
                foreach($arr as $oi){
                    $count += $oi["quantity"];
                }
            ?>
            <?= $count ?>
            
            <br>

            <label>Total</label>
            RM <?= $o["total_amount"] ?>
            <br>

            <p><?= count($arr) ?> item(s)</p>
        </form>



        <table class="table">
            <tr>
                <th>Product Id</th>
                <th>Product Name</th>
                <th>Price (RM)</th>
                <th>Unit</th>
                <th>Subtotal (RM)</th>
            </tr>

            <?php foreach ($arr as $i): ?>
            <tr>
                <td><?= $i["product_id"] ?></td>
                <td><?= $i["product_name"] ?></td>
                <td><?= $i["unit_price"] ?></td>
                <td><?= $i["quantity"] ?></td>
                <td>
                    <?= $i["unit_price"] * $i["quantity"] ?>
                    <div class="popup">
                    <img src="/products/<?= $i["product_image"] ?>">
                    </div>
                </td>
            </tr>
            <?php endforeach ?>

            
        </table>
        <?php if(is_member()):?>
            <div class="auth-footer">
                <a href="/order/history.php">Back to Order History</a>
            </div>
        <?php elseif(is_admin()): ?>
            <div class="auth-footer">
                <a href="/admin/admin_order.php">Back to Manage Order</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
include '../_foot.php';