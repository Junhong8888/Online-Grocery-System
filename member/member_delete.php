<?php
require_once __DIR__ . '/../_base.php';
require_once __DIR__ . '/member.php';

Member::requireAdmin($pdo);

$currentAdminId = (int)($_SESSION['user_id'] ?? 0);
$memberModel    = new Member($pdo);
$allMembers     = $memberModel->searchMembers();

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$userId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
}

$member  = ($userId && $userId > 0) ? $memberModel->getMemberById($userId) : null;
$isSelf  = $member ? ((int)$member['user_id'] === $currentAdminId) : false;
$message = '';
$error   = '';

if ($userId && !$member) {
    $error = 'Selected user was not found. Please pick a user from the list below.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $member) {
    verify_csrf();
    $action = post('action', '');

    if ($action === 'clear_cart') {
        $result = $memberModel->clearUserCart($userId, $currentAdminId);
        if ($result === true) {
            $message = 'User shopping cart cleared and logged.';
        } else {
            $error = $result;
        }
        $member = $memberModel->getMemberById($userId);
    } elseif ($action === 'delete_member') {
        $usernameCopy = $member['username'];
        $result       = $memberModel->deleteMember($userId, $currentAdminId);
        if ($result === true) {
            $_SESSION['member_flash'] = "Account '{$usernameCopy}' (#{$userId}) has been permanently deleted.";
            redirect('/admin/admin_members.php');
        } else {
            $error  = $result;
            $member = $memberModel->getMemberById($userId);
        }
    }
}

$deps          = $member ? $memberModel->getUserDependencies($userId) : null;
$currentStatus = $member
    ? (strtolower((string)($member['status'] ?? 'active')) === 'blocked' ? 'blocked' : 'active')
    : 'active';

$deleteReasons = [];
if ($member && $deps) {
    if ($isSelf) {
        $deleteReasons[] = 'You cannot delete your own account while signed in.';
    }
    if ($deps['cart_lines'] > 0) {
        $deleteReasons[] = "Active shopping cart has {$deps['cart_quantity']} item(s) across {$deps['cart_lines']} product(s) — clear the cart first.";
    }
    if ($deps['order_count'] > 0) {
        $deleteReasons[] = "User has {$deps['order_count']} order(s) on record — block the account instead to preserve order history.";
    }
    if ($deps['admin_log_count'] > 0) {
        $deleteReasons[] = "Admin has {$deps['admin_log_count']} recorded activity log(s) — block the account instead to preserve the audit trail.";
    }
}
$canDelete = $member && empty($deleteReasons);

$deleteConfirmTarget = $member
    ? htmlspecialchars(json_encode($member['username'] . ' (#' . $member['user_id'] . ')'), ENT_QUOTES, 'UTF-8')
    : '""';

$_title = 'Admin | Delete User';
?>
<?php require __DIR__ . '/../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card orders-card member-detail-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h2 style="margin: 0;">Delete User</h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">Verify active cart, order, and audit-log dependencies before deleting</p>
            </div>
            <a href="/admin/admin_members.php" class="btn-pill">&larr; Back to Member List</a>
        </div>

        <form method="get" class="user-picker-box">
            <label for="pick_user_id">Select User to Delete:</label>
            <div class="user-picker-controls">
                <select id="pick_user_id" name="id" onchange="if (this.value) this.form.submit();">
                    <option value="">-- Choose a user --</option>
                    <?php foreach ($allMembers as $m): ?>
                        <?php $mid = (int)$m['user_id']; ?>
                        <option value="<?= $mid ?>" <?= ($userId === $mid) ? 'selected' : '' ?>>
                            #<?= $mid ?> &mdash; <?= encode($m['username']) ?> (<?= encode($m['email']) ?>) [<?= encode(ucfirst($m['role'])) ?> / <?= encode(ucfirst($m['status'] ?? 'active')) ?>]
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-detail">Load User</button>
            </div>
        </form>

        <?php if ($message !== ''): ?>
            <div class="alert-success"><?= encode($message) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= encode($error) ?></div>
        <?php endif; ?>

        <?php if ($member && $deps): ?>
            <div class="table-responsive" style="margin-top: 16px;">
                <table class="table detail-table">
                    <tbody>
                        <tr>
                            <th>User ID</th>
                            <td>#<?= encode((string)$member['user_id']) ?></td>
                        </tr>
                        <tr>
                            <th>Username</th>
                            <td>
                                <?= encode($member['username']) ?>
                                <?php if ($isSelf): ?>
                                    <strong>(Your Account)</strong>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Full Name</th>
                            <td><?= encode($member['full_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td><?= encode($member['email']) ?></td>
                        </tr>
                        <tr>
                            <th>Role</th>
                            <td><strong><?= encode(ucfirst((string)($member['role'] ?? 'member'))) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>
                                <span class="status-badge status-<?= $currentStatus ?>">
                                    <?= encode(ucfirst($currentStatus)) ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Active Cart</th>
                            <td>
                                <?php if ($deps['cart_lines'] > 0): ?>
                                    <span class="status-badge status-blocked"><?= $deps['cart_quantity'] ?> item(s) in cart</span>
                                <?php else: ?>
                                    Empty
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Orders</th>
                            <td><?= $deps['order_count'] ?> order(s)</td>
                        </tr>
                        <tr>
                            <th>Admin Activity Logs</th>
                            <td><?= $deps['admin_log_count'] ?> log(s)</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="detail-danger-box">
                <h3>Permanent Account Removal</h3>

                <?php if ($deps['cart_lines'] > 0): ?>
                    <div style="margin-bottom: 14px;">
                        <p style="margin-bottom: 10px;">
                            This user currently has <strong><?= $deps['cart_quantity'] ?> item(s)</strong> in an active shopping cart. Clear their cart before deleting the account.
                        </p>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int)$member['user_id'] ?>">
                            <input type="hidden" name="action" value="clear_cart">
                            <button
                                type="submit"
                                class="btn-clear-cart"
                                onclick="return confirm('Clear all items in this user\'s shopping cart?');"
                            >
                                Clear User Cart
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if (!$canDelete): ?>
                    <ul class="delete-reasons-list">
                        <?php foreach ($deleteReasons as $reason): ?>
                            <li><?= encode($reason) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                        <button type="button" class="btn-delete-account" disabled>Delete Account Permanently</button>
                        <?php if (!$isSelf && $currentStatus === 'active' && ($deps['order_count'] > 0 || $deps['admin_log_count'] > 0)): ?>
                            <a href="/member/member_edit.php?id=<?= urlencode((string)$member['user_id']) ?>" class="btn-detail">Go to Modify User to Block Instead</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p>This account has no active shopping cart, orders, or admin logs and can be permanently removed.</p>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int)$member['user_id'] ?>">
                        <input type="hidden" name="action" value="delete_member">
                        <button
                            type="submit"
                            class="btn-delete-account"
                            onclick="return confirm('Permanently delete user ' + <?= $deleteConfirmTarget ?> + '? This action cannot be undone.');"
                        >
                            Delete Account Permanently
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px;">
            <a href="/index.php">Back to Home</a>
            <a href="/admin/admin_members.php">Manage Members</a>
            <?php if ($member): ?>
                <a href="/member/member_detail.php?id=<?= urlencode((string)$member['user_id']) ?>">View Full Details</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../_foot.php'; ?>