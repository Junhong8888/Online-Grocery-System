<?php
require_once __DIR__ . '/../_base.php';
require_once __DIR__ . '/member.php';

Member::requireAdmin($pdo);

$memberModel = new Member($pdo);$errors      = [];

$formData = [
    'username'     => '',
    'full_name'    => '',
    'email'        => '',
    'phone_number' => '',
    'role'         => 'member',
    'status'       => 'active',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $formData = [
        'username'         => trim($_POST['username'] ?? ''),
        'full_name'        => trim($_POST['full_name'] ?? ''),
        'email'            => trim($_POST['email'] ?? ''),
        'phone_number'     => trim($_POST['phone_number'] ?? ''),
        'role'             => strtolower(trim($_POST['role'] ?? 'member')),
        'status'           => strtolower(trim($_POST['status'] ?? 'active')),
        'password'         => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
    ];

    $errors = $memberModel->validateAdminCreate($formData);

    if (empty($errors)) {$newId = $memberModel->createMemberByAdmin($formData, $_SESSION['user_id']);$_SESSION['member_flash'] = "Member '{$formData['username']}' (#{$newId}) created successfully.";
        redirect('/admin/admin_members.php');
    }
}

$_title = 'Admin | Add Member';
?>
<?php require __DIR__ . '/../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card orders-card member-detail-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h2 style="margin: 0;">Add New Member</h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">Create a new member or admin account</p>
            </div>
            <a href="/admin/admin_members.php" class="btn-pill">&larr; Back to Member List</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert-error">Please fix the highlighted fields below.</div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= encode($formData['username']) ?>"
                        class="<?= isset($errors['username']) ? 'input-error' : '' ?>"
                        required
                    >
                    <?php if (isset($errors['username'])): ?>
                        <p class="field-error"><?= encode($errors['username']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= encode($formData['full_name']) ?>"
                        class="<?= isset($errors['full_name']) ? 'input-error' : '' ?>"
                        required
                    >
                    <?php if (isset($errors['full_name'])): ?>
                        <p class="field-error"><?= encode($errors['full_name']) ?></p>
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
                        value="<?= encode($formData['email']) ?>"
                        class="<?= isset($errors['email']) ? 'input-error' : '' ?>"
                        required
                    >
                    <?php if (isset($errors['email'])): ?>
                        <p class="field-error"><?= encode($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <input
                        type="text"
                        id="phone_number"
                        name="phone_number"
                        placeholder="e.g. 012-3456789"
                        value="<?= encode($formData['phone_number']) ?>"
                        class="<?= isset($errors['phone_number']) ? 'input-error' : '' ?>"
                    >
                    <?php if (isset($errors['phone_number'])): ?>
                        <p class="field-error"><?= encode($errors['phone_number']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="role">Role *</label>
                    <select id="role" name="role" class="<?= isset($errors['role']) ? 'input-error' : '' ?>">
                        <option value="member" <?= $formData['role'] === 'member' ? 'selected' : '' ?>>Member</option>
                        <option value="admin" <?= $formData['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                    <?php if (isset($errors['role'])): ?>
                        <p class="field-error"><?= encode($errors['role']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="status">Account Status *</label>
                    <select id="status" name="status" class="<?= isset($errors['status']) ? 'input-error' : '' ?>">
                        <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="blocked" <?= $formData['status'] === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                    </select>
                    <?php if (isset($errors['status'])): ?>
                        <p class="field-error"><?= encode($errors['status']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="<?= isset($errors['password']) ? 'input-error' : '' ?>"
                        required
                    >
                    <?php if (isset($errors['password'])): ?>
                        <p class="field-error"><?= encode($errors['password']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        class="<?= isset($errors['confirm_password']) ? 'input-error' : '' ?>"
                        required
                    >
                    <?php if (isset($errors['confirm_password'])): ?>
                        <p class="field-error"><?= encode($errors['confirm_password']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn-submit">Create Member Account</button>
        </form>

        <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px;">
            <a href="/index.php">Back to Home</a>
            <a href="/admin/admin_members.php">Manage Members</a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../_foot.php'; ?>