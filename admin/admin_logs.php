<?php
require_once '../_base.php';
require_once '../member/member.php';

Member::requireAdmin($pdo);

$memberModel = new Member($pdo);
$logs        = $memberModel->getAdminLogs(100);

$actionClasses = [
    'CREATE_USER'  => 'log-action-create',
    'UPDATE_USER'  => 'log-action-role',
    'UPDATE_ROLE'  => 'log-action-role',
    'BLOCK_USER'   => 'log-action-block',
    'UNBLOCK_USER' => 'log-action-unblock',
    'CLEAR_CART'   => 'log-action-cart',
    'DELETE_USER'  => 'log-action-block',
];

$_title = 'Admin | Activity Logs';
?>
<?php require '../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card orders-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h2 style="margin: 0;">Admin &mdash; Activity Logs</h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">Showing <strong><?= count($logs) ?></strong> log(s)</p>
            </div>
            <a href="/admin/admin_members.php" class="btn-pill">&larr; Back to Member List</a>
        </div>

        <?php if (empty($logs)): ?>
            <p style="text-align: center; color: #64748b; padding: 24px 0;">No admin activities recorded yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table logs-table">
                    <thead>
                        <tr>
                            <th>Log ID</th>
                            <th>Timestamp</th>
                            <th>Admin</th>
                            <th>Action</th>
                            <th>Target User</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <?php
                                $actionKey   = strtoupper(trim((string)($log['action'] ?? '')));
                                $actionClass = $actionClasses[$actionKey] ?? 'log-action-default';
                            ?>
                            <tr>
                                <td class="col-nowrap"><?= encode($log['log_id']) ?></td>
                                <td class="col-timestamp"><?= encode($log['created_at']) ?></td>
                                <td><?= encode($log['admin_username']) ?> (#<?= encode($log['admin_id']) ?>)</td>
                                <td>
                                    <span class="log-action-badge <?= $actionClass ?>">
                                        <?= encode($log['action']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $log['target_username'] ? encode($log['target_username']) . ' (#' . encode($log['target_user_id']) . ')' : '—' ?>
                                </td>
                                <td><?= encode($log['details']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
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