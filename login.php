<?php
require '_base.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin_members.php' : 'index.php');
}

$error = '';
$email = '';

// Self-study Feature 1: Temporary Login Blocking after 3 failed attempts
$max_attempts  = 3;
$lock_duration = 60; // Lock for 60 seconds after 3 failed attempts

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}
if (!isset($_SESSION['login_lock_until'])) {
    $_SESSION['login_lock_until'] = 0;
}

$remaining_lock = $_SESSION['login_lock_until'] - time();
if ($remaining_lock > 0) {
    $error = "Too many failed login attempts. Account temporarily locked for {$remaining_lock} second(s).";
} elseif ($_SESSION['login_lock_until'] > 0) {
    $_SESSION['login_attempts']   = 0;
    $_SESSION['login_lock_until'] = 0;
}

if (is_post() && $remaining_lock <= 0) {
    verify_csrf();

    $email    = post('email', '');
    $password = post('password', '');
    $captcha  = post('captcha', '');

    if (!verify_captcha($captcha)) {
        $error = 'Incorrect Captcha code. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } elseif (!is_email($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Check if Admin has blocked this account
            if (($user['status'] ?? 'active') === 'blocked') {
                $error = 'Your account has been blocked by an administrator. Please contact support.';
            } else {
                $_SESSION['login_attempts']   = 0;
                $_SESSION['login_lock_until'] = 0;

                session_regenerate_id(true);

                $_SESSION['user_id']       = $user['user_id'];
                merge_guest_cart_to_db($pdo, $_SESSION['user_id']);
                $_SESSION['username']      = $user['username'];
                $_SESSION['full_name']     = $user['full_name'];
                $_SESSION['role']          = $user['role'];
                $_SESSION['last_activity'] = time();

                redirect(strcasecmp($user['role'], 'Admin') === 0 ? 'admin_members.php' : 'index.php');
            }
        } else {
            $_SESSION['login_attempts']++;
            $attempts_left = $max_attempts - $_SESSION['login_attempts'];

            if ($attempts_left <= 0) {
                $_SESSION['login_lock_until'] = time() + $lock_duration;
                $error = "Too many failed login attempts. Account temporarily locked for {$lock_duration} second(s).";
            } else {
                $error = "Invalid email or password. {$attempts_left} attempt(s) remaining before temporary lock.";
            }
        }
    }
}
?>
<?php require '_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 420px;">
        <h2>Welcome Back</h2>
        <p class="auth-subtitle">Log in to your Willem Mart account.</p>

        <?php if (get('registered') !== ''): ?>
            <div class="alert-success">Registration successful! Please log in.</div>
        <?php endif; ?>

        <?php if (get('timeout') !== ''): ?>
            <div class="alert-error">Session expired due to inactivity. Please log in again.</div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= encode($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="you@example.com"
                       value="<?= encode($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <?php html_password('password', 'placeholder="Enter your password" required') ?>
            </div>

            <div class="form-group">
                <label for="captcha">Security Check</label>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                    <img src="captcha.php" id="captchaImg" alt="Captcha" style="border: 1px solid #ccc; border-radius: 4px;">
                    <button type="button" onclick="document.getElementById('captchaImg').src='captcha.php?'+Date.now();"
                            style="padding: 6px 10px; cursor: pointer;">Refresh</button>
                </div>
                <input type="text" id="captcha" name="captcha" placeholder="Enter the characters shown above" required>
            </div>

            <button type="submit" class="btn-submit">Log In</button>
        </form>

        <div class="auth-footer">
            <a href="user/reset_password.php">Forgot Password?</a> &bull;
            <a href="user/register.php">Create an Account</a>
        </div>
    </div>
</div>

<?php require '_foot.php'; ?>