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

$member     = ($userId && $userId > 0) ? $memberModel->getMemberById($userId) : null;
$isSelf     = $member ? ((int)$member['user_id'] === $currentAdminId) : false;
$message    = '';
$error      = '';
$editErrors = [];

if ($userId && !$member) {
    $error = 'Selected user was not found. Please pick a user from the list below.';
}

$editData = [
    'username'     => $member['username'] ?? '',
    'full_name'    => $member['full_name'] ?? '',
    'email'        => $member['email'] ?? '',
    'phone_number' => $member['phone_number'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $member) {
    verify_csrf();
    $action = post('action', 'update_profile');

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
    } elseif ($action === 'update_role') {
        $newRole = strtolower(trim($_POST['role'] ?? ''));
        $result  = $memberModel->updateMemberRole($userId, $newRole, $currentAdminId);
        if ($result === true) {
            $message = 'Member role updated successfully.';
        } else {
            $error = $result;
        }
    }

    $member     = $memberModel->getMemberById($userId);
    $allMembers = $memberModel->searchMembers();

    if ($member && empty($editErrors)) {
        $editData = [
            'username'     => $member['username'] ?? '',
            'full_name'    => $member['full_name'] ?? '',
            'email'        => $member['email'] ?? '',
            'phone_number' => $member['phone_number'] ?? '',
        ];
    }
}

$currentStatus = $member
    ? (strtolower((string)($member['status'] ?? 'active')) === 'blocked' ? 'blocked' : 'active')
    : 'active';
$currentRole = $member ? strtolower((string)($member['role'] ?? 'member')) : 'member';

$_title = 'Admin | Modify User';
?>
<?php require __DIR__ . '/../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card orders-card member-detail-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h2 style="margin: 0;">Modify User</h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">Update account details, password, role, or status</p>
            </div>
            <a href="/admin/admin_members.php" class="btn-pill">&larr; Back to Member List</a>
        </div>

        <form method="get" class="user-picker-box">
            <label for="pick_user_id">Select User to Modify:</label>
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

        <?php if ($member): ?>
            <div class="detail-action-box" style="margin-top: 18px;">
                <h3>
                    Editing: <?= encode($member['username']) ?> (#<?= encode((string)$member['user_id']) ?>)
                    <?php if ($isSelf): ?>
                        <span style="font-size: 13px; font-weight: 500; color: #64748b;">(Your Account)</span>
                    <?php endif; ?>
                </h3>

                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$member['user_id'] ?>">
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
                            <input type="hidden" name="user_id" value="<?= (int)$member['user_id'] ?>">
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
                            <input type="hidden" name="user_id" value="<?= (int)$member['user_id'] ?>">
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