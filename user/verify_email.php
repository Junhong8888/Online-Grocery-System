<?php
require '../_base.php';
require '../member.php';

if (empty($_SESSION['pending_registration'])) {
    redirect('register.php');
}

$pending = $_SESSION['pending_registration'];
$error   = '';
$success = '';

if (is_post()) {
    verify_csrf();
    $action = post('action', 'verify');

    if ($action === 'resend') {
        $new_otp = (string)random_int(100000, 999999);
        $_SESSION['pending_registration']['code']       = $new_otp;
        $_SESSION['pending_registration']['expires_at'] = time() + 600;

        $full_name = $pending['data']['full_name'] ?? 'Customer';
        $body      = "
            <h3>Hello " . encode($full_name) . ",</h3>
            <p>Your new verification code is:</p>
            <h2 style='letter-spacing: 4px; color: #2e7d32;'>{$new_otp}</h2>
            <p>This code will expire in <strong>10 minutes</strong>.</p>
        ";
        send_smtp_email($pending['email'], $full_name, 'Willem Mart - New Verification Code', $body);
        $success = 'A new verification code has been sent to your email.';
    } else {
        $entered_code = trim(post('otp_code', ''));

        if (time() > $pending['expires_at']) {
            $error = 'Verification code has expired. Please click Resend Code.';
        } elseif (!hash_equals($pending['code'], $entered_code)) {
            $error = 'Invalid verification code. Please check your inbox and try again.';
        } else {
            $memberModel = new Member($pdo);
            if ($memberModel->register($pending['data'])) {
                unset($_SESSION['pending_registration']);
                redirect('../login.php?registered=1');
            } else {
                $error = 'Failed to create account. Please try registering again.';
            }
        }
    }
}
?>
<?php require '../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 420px;">
        <h2>Verify Your Email</h2>
        <p class="auth-subtitle">We sent a 6-digit code to <strong><?= encode($pending['email']) ?></strong>.</p>

        <?php if ($success !== ''): ?>
            <div class="alert-success"><?= encode($success) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= encode($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify">
            <div class="form-group">
                <label for="otp_code">6-Digit Verification Code</label>
                <input type="text" id="otp_code" name="otp_code" maxlength="6" placeholder="123456" required>
            </div>
            <button type="submit" class="btn-submit">Verify &amp; Complete Registration</button>
        </form>

        <form method="post" style="margin-top: 12px; text-align: center;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resend">
            <button type="submit" style="background: none; border: none; color: #007bff; cursor: pointer; text-decoration: underline;">
                Resend Verification Code
            </button>
        </form>
    </div>
</div>

<?php require '../_foot.php'; ?>