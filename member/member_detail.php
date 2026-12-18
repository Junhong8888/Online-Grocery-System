<?php
require_once __DIR__ . '/../_base.php';
require_once __DIR__ . '/member.php';

Member::requireAdmin($pdo);

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$userId || $userId <= 0) {
    redirect('/admin/admin_members.php');
}

$currentAdminId = (int)($_SESSION['user_id'] ?? 0);
$isSelf         = ((int)$userId === $currentAdminId);

$memberModel = new Member($pdo);
$member      = $memberModel->getMemberById($userId);
if (!$member) {
    redirect('/admin/admin_members.php');
}

$message    = '';
$error      = '';
$editErrors = [];

$editData = [
    'username'     => $member['username'] ?? '',
    'full_name'    => $member['full_name'] ?? '',
    'email'        => $member['email'] ?? '',
    'phone_number' => $member['phone_number'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action', 'update_role');

    if ($action === 'update_profile') {
        $editData = [
            'username'         => trim($_POST['username'] ?? ''),
            'full_name'        => trim($_POST['full_name'] ?? ''),
            'email'            => trim($_POST['email'] ?? ''),
            'phone_number'     => trim($_POST['phone_number'] ?? ''),
            'new_password'     => $_POST['new_password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? '',
        ];

        $editErrors = $memberModel->validateAdminUpdate($userId, $editData);

        if (empty($editErrors)) {
            $result = $memberModel->updateMemberByAdmin($userId, $editData, $currentAdminId);
            if ($result === true) {
                $message = 'Member profile updated successfully.';
            } else {
                $error = $result;
            }
        } else {
            $error = 'Please fix the highlighted profile fields below.';
        }
    } elseif ($action === 'clear_cart') {
        $result = $memberModel->clearUserCart($userId, $currentAdminId);
        if ($result === true) {
            $message = 'User shopping cart cleared and logged.';
        } else {
            $error = $result;
        }
    } elseif ($action === 'delete_member') {
        $usernameCopy = $member['username'];
        $result       = $memberModel->deleteMember($userId, $currentAdminId);
        if ($result === true) {
            $_SESSION['member_flash'] = "Account '{$usernameCopy}' (#{$userId}) has been permanently deleted.";
            redirect('/admin/admin_members.php');
        } else {
            $error = $result;
        }
    } elseif ($isSelf) {
        $error = $action === 'toggle_status'
            ? 'You cannot block or unblock your own account.'
            : 'You cannot change your own role.';
    } elseif ($action === 'toggle_status') {
        $result = $memberModel->toggleUserStatus($userId, $_POST['status'] ?? '', $currentAdminId);
        if ($result === true) {
            $message = 'User account status updated and logged.';
        } else {
            $error = $result;
        }
    } else {
        $newRole = strtolower(trim($_POST['role'] ?? ''));
        $result  = $memberModel->updateMemberRole($userId, $newRole, $currentAdminId);
        if ($result === true) {
            $message = 'Member role updated successfully.';
        } else {
            $error = $result;
        }
    }

    // Refresh record after POST so UI stays in sync
    $member = $memberModel->getMemberById($userId);
    if (!$member) {
        redirect('/admin/admin_members.php');
    }

    if (empty($editErrors)) {
        $editData = [
            'username'     => $member['username'] ?? '',
            'full_name'    => $member['full_name'] ?? '',
            'email'        => $member['email'] ?? '',
            'phone_number' => $member['phone_number'] ?? '',
        ];
    }
}

$deps          = $memberModel->getUserDependencies($userId);
$currentStatus = strtolower((string)($member['status'] ?? 'active')) === 'blocked' ? 'blocked' : 'active';
$currentRole   = strtolower((string)($member['role'] ?? 'member'));

$deleteReasons = [];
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
$canDelete = empty($deleteReasons);

$deleteConfirmTarget = htmlspecialchars(
    json_encode($member['username'] . ' (#' . $member['user_id'] . ')'),
    ENT_QUOTES,
    'UTF-8'
);

$_title = 'Admin | Member Details';
?>
<?php require __DIR__ . '/../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card orders-card member-detail-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h2 style="margin: 0;">Member Details &mdash; #<?= encode($member['user_id']) ?></h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">
                    <?= encode($member['username']) ?>
                    <?php if ($isSelf): ?>
                        <strong>(Your Account)</strong>
                    <?php endif; ?>
                </p>
            </div>
            <a href="/admin/admin_members.php" class="btn-pill">&larr; Back to Member List</a>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert-success"><?= encode($message) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= encode($error) ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table detail-table">
                <tbody>
                    <?php foreach ($member as $column => $value): ?>
                        <?php
                        if (in_array($column, ['password_hash', 'password', 'reset_token'], true)) {
                            continue;
                        }
                        $label = ucwords(str_replace('_', ' ', $column));
                        if ($label === 'User Id') {
                            $label = 'User ID';
                        }
                        ?>
                        <tr>
                            <th><?= encode($label) ?></th>
                            <td>
                                <?php if ($column === 'status'): ?>
                                    <span class="status-badge status-<?= $currentStatus ?>">
                                        <?= encode(ucfirst($currentStatus)) ?>
                                    </span>
                                <?php elseif ($column === 'role'): ?>
                                    <strong><?= encode(ucfirst((string)($value ?? 'member'))) ?></strong>
                                <?php else: ?>
                                    <?= encode($value ?? '—') ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th>Active Cart</th>
                        <td>
                            <?php if ($deps['cart_lines'] > 0): ?>
                                <span class="status-badge status-blocked">
                                    <?= $deps['cart_quantity'] ?> item(s) in cart
                                </span>
                            <?php else: ?>
                                Empty
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Orders</th>
                        <td><?= $deps['order_count'] ?> order(s)</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Edit Profile Details (UPDATE) -->
        <div class="detail-action-box" style="margin-top: 24px;">
            <h3>Edit Profile Details</h3>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= encode($editData['username']) ?>"
                            class="<?= isset($editErrors['username']) ? 'input-error' : '' ?>"
                            required
                        >
                        <?php if (isset($editErrors['username'])): ?>
                            <p class="field-error"><?= encode($editErrors['username']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            value="<?= encode($editData['full_name']) ?>"
                            class="<?= isset($editErrors['full_name']) ? 'input-error' : '' ?>"
                            required
                        >
                        <?php if (isset($editErrors['full_name'])): ?>
                            <p class="field-error"><?= encode($editErrors['full_name']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= encode($editData['email']) ?>"
                            class="<?= isset($editErrors['email']) ? 'input-error' : '' ?>"
                            required
                        >
                        <?php if (isset($editErrors['email'])): ?>
                            <p class="field-error"><?= encode($editErrors['email']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="phone_number">Phone Number</label>
                        <input
                            type="text"
                            id="phone_number"
                            name="phone_number"
                            placeholder="e.g. 012-3456789"
                            value="<?= encode($editData['phone_number']) ?>"
                            class="<?= isset($editErrors['phone_number']) ? 'input-error' : '' ?>"
                        >
                        <?php if (isset($editErrors['phone_number'])): ?>
                            <p class="field-error"><?= encode($editErrors['phone_number']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">Reset Password (optional)</label>
                        <input
                            type="password"
                            id="new_password"
                            name="new_password"
                            placeholder="Leave blank to keep current"
                            class="<?= isset($editErrors['new_password']) ? 'input-error' : '' ?>"
                        >
                        <?php if (isset($editErrors['new_password'])): ?>
                            <p class="field-error"><?= encode($editErrors['new_password']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Repeat new password"
                            class="<?= isset($editErrors['confirm_password']) ? 'input-error' : '' ?>"
                        >
                        <?php if (isset($editErrors['confirm_password'])): ?>
                            <p class="field-error"><?= encode($editErrors['confirm_password']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn-submit" style="width: auto; padding: 10px 20px;">Save Profile Changes</button>
            </form>
        </div>

        <!-- Role & Status Controls -->
        <div class="detail-actions-grid">
            <div class="detail-action-box">
                <h3>Manage Account Role</h3>
                <?php if ($isSelf): ?>
                    <div class="detail-role-form" style="margin-bottom: 10px;">
                        <select disabled>
                            <option><?= encode(ucfirst($currentRole)) ?></option>
                        </select>
                    </div>
                    <p class="detail-self-note">You cannot change your own role while signed in.</p>
                <?php else: ?>
                    <form method="post" class="detail-role-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_role">
                        <label for="role" style="font-size: 14px; font-weight: 600; color: #334155;">Role:</label>
                        <select id="role" name="role">
                            <option value="member" <?= $currentRole === 'member' ? 'selected' : '' ?>>Member</option>
                            <option value="admin" <?= $currentRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                        <button type="submit" class="btn-detail">Update Role</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="detail-action-box">
                <h3>Block / Unblock Account</h3>
                <p>
                    Current Status:
                    <span class="status-badge status-<?= $currentStatus ?>">
                        <?= encode(strtoupper($currentStatus)) ?>
                    </span>
                </p>

                <?php if ($isSelf): ?>
                    <p class="detail-self-note">You cannot block or unblock your own account while signed in.</p>
                <?php else: ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_status">
                        <?php if ($currentStatus === 'active'): ?>
                            <input type="hidden" name="status" value="blocked">
                            <button
                                type="submit"
                                class="btn-status-block"
                                onclick="return confirm('Block this user from logging in?');"
                            >
                                Block User Account
                            </button>
                        <?php else: ?>
                            <input type="hidden" name="status" value="active">
                            <button type="submit" class="btn-status-unblock">
                                Unblock User Account
                            </button>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Cart & Permanent Delete (DELETE) -->
        <div class="detail-danger-box">
            <h3>Delete Account</h3>

            <?php if ($deps['cart_lines'] > 0): ?>
                <div style="margin-bottom: 14px;">
                    <p style="margin-bottom: 10px;">
                        This user currently has <strong><?= $deps['cart_quantity'] ?> item(s)</strong> in an active shopping cart. Clear their cart before deleting the account.
                    </p>
                    <form method="post">
                        <?= csrf_field() ?>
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
                <button type="button" class="btn-delete-account" disabled>Delete Account</button>
            <?php else: ?>
                <p>This account has no active shopping cart, orders, or admin logs and can be permanently removed.</p>
                <form method="post">
                    <?= csrf_field() ?>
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

        <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px;">
            <a href="/index.php">Back to Home</a>
            <a href="/admin/admin_members.php">Manage Members</a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../_foot.php'; ?>