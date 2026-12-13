<?php
require '../_base.php';
require '../member.php';

if (empty($_SESSION['pending_registration'])) {
    redirect('register.php');
}

$pending = $_SESSION['pending_registration'];
$error   = '';
$info    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'verify';

    // Resend verification code
    if ($action === 'resend') {
        $new_code = (string)random_int(100000, 999999);
        $_SESSION['pending_registration']['code']       = $new_code;
        $_SESSION['pending_registration']['expires_at'] = time() + 600;
        $pending = $_SESSION['pending_registration'];

        @mail(
            $pending['email'],
            'Willem Mart - New Email Verification Code',
            "Your new email verification code is: {$new_code}",
            "From: no-reply@willemmart.local\r\nContent-Type: text/plain; charset=UTF-8"
        );
        $info = 'A new 6-digit verification code has been sent to your email.';
    } else {
        $input_code = trim($_POST['verification_code'] ?? '');

        if ($input_code === '') {
            $error = 'Please enter the 6-digit verification code.';
        } elseif (time() > $pending['expires_at']) {
            $error = 'Verification code has expired. Please click Resend Code.';
        } elseif (!hash_equals($pending['code'], $input_code)) {
            $error = 'Invalid verification code. Please check your email and try again.';
        } else {
            // Code verified! Complete registration into database
            $memberModel = new Member($pdo);
            $memberModel->register($pending['data']);

            unset($_SESSION['pending_registration']);
            redirect('../login.php?registered=1');
        }
    }
}
?>
<?php require '../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 440px;">
        <h2>Verify Your Email</h2>
        <p class="auth-subtitle">
            We sent a 6-digit verification code to <strong><?= encode($pending['email']) ?></strong>.
        </p>

        <!-- Localhost Email Inbox Preview (for XAMPP demo without SMTP server) -->
        <div style="background: #f0fdf4; border: 1px dashed #16a34a; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 13px;">
            <strong>Simulated Email Inbox (Localhost Demo):</strong><br>
            Your Willem Mart verification code is: <strong style="font-size: 16px; letter-spacing: 2px;"><?= encode($pending['code']) ?></strong>
        </div>

        <?php if ($info !== ''): ?>
            <div class="alert-success"><?= encode($info) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= encode($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify">

            <div class="form-group">
                <label for="verification_code">6-Digit Verification Code</label>
                <input type="text" id="verification_code" name="verification_code"
                       maxlength="6" placeholder="Enter 6-digit code"
                       style="letter-spacing: 4px; font-size: 18px; text-align: center;" required>
            </div>

            <button type="submit" class="btn-submit">Verify Email & Complete Registration</button>
        </form>

        <form method="post" style="margin-top: 10px; text-align: center;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resend">
            <button type="submit" style="background: none; border: none; color: #00665c; text-decoration: underline; cursor: pointer; font-size: 13px;">
                Resend Verification Code
            </button>
        </form>

        <div class="auth-footer">
            <a href="register.php">&larr; Back to Registration</a>
        </div>
    </div>
</div>

<?php require '../_foot.php'; ?>