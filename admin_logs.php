<?php
require '_base.php';
require 'member.php';

Member::requireAdmin($pdo);

$memberModel = new Member($pdo);
$logs        = $memberModel->getAdminLogs(100);
?>
<?php require '_head.php'; ?>

<h2>Admin — Activity Logs</h2>
<p><a href="admin_members.php">&larr; Back to Member List</a></p>

<?php if (empty($logs)): ?>
    <p>No admin activities recorded yet.</p>
<?php else: ?>
    <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background-color: #f4f4f4; text-align: left;">
                <th>Log ID</th>
                <th>Timestamp</th>
                <th>Admin</th>
                <th>Action</th>
                <th>Target User</th>
                <th>Details</th>
                <th>IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= encode($log['log_id']) ?></td>
                    <td><?= encode($log['created_at']) ?></td>
                    <td><?= encode($log['admin_username']) ?> (#<?= encode($log['admin_id']) ?>)</td>
                    <td><strong><?= encode($log['action']) ?></strong></td>
                    <td>
                        <?= $log['target_username'] ? encode($log['target_username']) . ' (#' . encode($log['target_user_id']) . ')' : '—' ?>
                    </td>
                    <td><?= encode($log['details']) ?></td>
                    <td><?= encode($log['ip_address']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require '_foot.php'; ?>