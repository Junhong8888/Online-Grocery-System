<?php
require '_base.php';
require 'member.php';

Member::requireAdmin($pdo);

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$userId || $userId <= 0) {
    redirect('/admin_members.php');
}

$currentAdminId = (int)($_SESSION['user_id'] ?? 0);
$isSelf         = ((int)$userId === $currentAdminId);

$memberModel = new Member($pdo);
$message     = '';
$error       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action', 'update_role');

    // Server-side guard so an admin cannot block or change their own role
    if ($isSelf) {
        $error = $action === 'toggle_status'
            ? 'You cannot block or unblock your own account.'
            : 'You cannot change your own role.';
    } elseif ($action === 'toggle_status') {
        $result = $memberModel->toggleUserStatus($userId, $_POST['status'] ?? '', $_SESSION['user_id']);
        if ($result === true) {
            $message = 'User account status updated and logged.';
        } else {
            $error = $result;
        }
    } else {
        $newRole = strtolower(trim($_POST['role'] ?? ''));
        $result  = $memberModel->updateMemberRole($userId, $newRole, $_SESSION['user_id']);
        if ($result === true) {
            $memberModel->logAdminAction(
                $_SESSION['user_id'],
                'UPDATE_ROLE',
                $userId,
                "Changed role to '{$newRole}' for User #{$userId}"
            );
            $message = 'Member role updated successfully.';
        } else {
            $error = $result;
        }
    }
}

$member = $memberModel->getMemberById($userId);
if (!$member) {
    redirect('/admin_members.php');
}

$currentStatus = strtolower((string)($member['status'] ?? 'active')) === 'blocked' ? 'blocked' : 'active';
$currentRole   = strtolower((string)($member['role'] ?? 'member'));

$_title = 'Admin | Member Details';
?>
<?php require '_head.php'; ?>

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
            <a href="/admin_members.php" class="btn-pill">&larr; Back to Member List</a>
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
                </tbody>
            </table>
        </div>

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

        <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px;">
            <a href="/index.php">Back to Home</a>
            <a href="/admin_members.php">Manage Members</a>
            <a href="/logout.php">Log Out</a>
        </div>
    </div>
</div>

<?php require '_foot.php'; ?>