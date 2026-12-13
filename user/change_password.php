<?php
require '../_base.php';
require_login();

$id = (int)$_SESSION['user_id'];
$msg = '';
$errors = [];

// Fetch current user record
$stmt = $pdo->prepare("SELECT user_id, username, password_hash FROM users WHERE user_id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    session_unset();
    session_destroy();
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($current_password === '') {
        $errors['current_password'] = 'Current password is required.';
    } elseif (!password_verify($current_password, $user['password_hash'])) {
        $errors['current_password'] = 'Current password is incorrect.';
    }

    if ($new_password === '') {
        $errors['new_password'] = 'New password is required.';
    } elseif (
        strlen($new_password) < 8 ||
        !preg_match('/[A-Z]/', $new_password) ||
        !preg_match('/[a-z]/', $new_password) ||
        !preg_match('/[0-9]/', $new_password)
    ) {
        $errors['new_password'] = 'New password must be at least 8 characters and include uppercase, lowercase, and a number.';
    } elseif ($current_password !== '' && $new_password === $current_password) {
        $errors['new_password'] = 'New password must be different from your current password.';
    }

    if ($confirm_password === '') {
        $errors['confirm_password'] = 'Please confirm your new password.';
    } elseif ($confirm_password !== $new_password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $upd->execute([$new_hash, $id]);

        session_regenerate_id(true);
        $msg = 'Password updated successfully.';
    }
}
?>
<?php require '../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 440px;">
        <h2>Change Password</h2>
        <p class="auth-subtitle">Update the password for <strong>@<?= encode($user['username']) ?></strong>.</p>

        <?php if ($msg !== ''): ?>
            <div class="alert-success"><?= encode($msg) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password"
                       placeholder="Enter your current password"
                       class="<?= isset($errors['current_password']) ? 'input-error' : '' ?>" required>
                <?php if (isset($errors['current_password'])): ?>
                    <p class="field-error"><?= encode($errors['current_password']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password"
                       placeholder="Min. 8 chars (upper, lower, number)"
                       class="<?= isset($errors['new_password']) ? 'input-error' : '' ?>" required>
                <?php if (isset($errors['new_password'])): ?>
                    <p class="field-error"><?= encode($errors['new_password']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password"
                       placeholder="Re-enter new password"
                       class="<?= isset($errors['confirm_password']) ? 'input-error' : '' ?>" required>
                <?php if (isset($errors['confirm_password'])): ?>
                    <p class="field-error"><?= encode($errors['confirm_password']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn-submit">Update Password</button>
        </form>

        <div class="auth-footer">
            <a href="profile.php">&larr; Back to My Profile</a> &bull;
            <a href="../index.php">Home</a>
        </div>
    </div>
</div>

<?php require '../_foot.php'; ?>