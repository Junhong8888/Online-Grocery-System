<?php
require_once '../_base.php';
require_once '../member/member.php';

Member::requireAdmin($pdo);

// Fetch all orders with customer username and item count
$stm = $pdo->query('
    SELECT o.order_id,
           o.user_id,
           o.order_date,
           o.total_amount,
           o.order_status,
           u.username,
           SUM(oi.quantity) AS total_quantity
    FROM orders AS o
    JOIN order_items AS oi ON o.order_id = oi.order_id
    JOIN users AS u ON u.user_id = o.user_id
    GROUP BY o.order_id, o.user_id, o.order_date, o.total_amount, o.order_status, u.username
    ORDER BY o.order_id DESC
');
$arr = $stm->fetchAll();

$grand_total = (float) ($pdo->query('SELECT COALESCE(SUM(total_amount), 0) FROM orders')->fetchColumn() ?: 0);
$total_count = (int) ($pdo->query('SELECT COALESCE(SUM(quantity), 0) FROM order_items')->fetchColumn() ?: 0);

// Prepare thumbnail query once outside the loop
$photoStm = $pdo->prepare('
    SELECT p.product_image
    FROM order_items AS i
    JOIN products AS p ON i.product_id = p.product_id
    WHERE i.order_id = ?
');

$_title = 'Admin | Order Listing';
require '../_head.php';
?>

<div class="auth-wrapper">
    <div class="auth-card orders-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h2 style="margin: 0;">Order Listing</h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">Showing <strong><?= count($arr) ?></strong> record(s)</p>
            </div>
            <a href="/admin/admin_members.php" class="btn-pill btn-pill-outline">Manage Members</a>
        </div>

        <?php if (empty($arr)): ?>
            <p style="text-align: center; color: #64748b; padding: 24px 0;">No orders have been placed yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Datetime</th>
                            <th class="right">Count</th>
                            <th class="right">Total (RM)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($arr as $o): ?>
                            <tr>
                                <td><?= htmlspecialchars((string)$o['order_id'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)$o['username'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)$o['order_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="right"><?= (int)$o['total_quantity'] ?></td>
                                <td class="right"><?= number_format((float)$o['total_amount'], 2) ?></td>
                                <td class="right">
                                    <button
                                        type="button"
                                        class="btn-detail"
                                        data-get="/order/detail.php?order_id=<?= urlencode((string)$o['order_id']) ?>&user_id=<?= urlencode((string)$o['user_id']) ?>"
                                    >
                                        Detail
                                    </button>

                                    <div class="popup">
                                        <?php
                                        $photoStm->execute([$o['order_id']]);
                                        foreach ($photoStm->fetchAll(PDO::FETCH_COLUMN) as $photo) {
                                            $safePhoto = htmlspecialchars((string)$photo, ENT_QUOTES, 'UTF-8');
                                            echo "<img src='/products/{$safePhoto}' alt='Product photo'>";
                                        }
                                        ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total</th>
                            <th class="right"><?= $total_count ?></th>
                            <th class="right"><?= number_format($grand_total, 2) ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>

        <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px;">
            <a href="/index.php">Back to Home</a>
            <a href="/admin/admin_members.php">Manage Members</a>
        </div>
    </div>
</div>

<?php require '../_foot.php'; ?>