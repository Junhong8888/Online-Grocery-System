<?php
require '_base.php';

if (!is_logged_in()) {
    redirect('/product/list.php');
    exit;
}
?>


<?php require '_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 680px; text-align: center;">
        <?php if (is_logged_in()): ?>
            <h2>Welcome back, <?= encode($_SESSION['full_name'] ?? $_SESSION['username']) ?>!</h2>
            <p class="auth-subtitle">
                Signed in as <strong>@<?= encode($_SESSION['username']) ?></strong>
                (<?= encode(ucfirst($_SESSION['role'])) ?>)
            </p>

            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; margin-top: 20px;">
                <?php if (is_admin()): ?>
                    <a href="/admin/admin_dashboard.php" class="btn-submit" style="width: auto; padding: 10px 22px; text-decoration: none;">
                        Sales Dashboard
                    </a>
                    <a href="/admin/admin_members.php" class="btn-submit" style="width: auto; padding: 10px 22px; text-decoration: none;">
                        Manage Members
                    </a>
                    <a href="/admin/admin_order.php" class="btn-submit" style="width: auto; padding: 10px 22px; text-decoration: none;">
                        Manage Order
                    </a>

                    <div style="width: 100%; display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; margin-top: 10px;">
                        <a href="/user/profile.php" class="btn-submit" style="width: auto; padding: 10px 50px; text-decoration: none;">
                            My Profile
                        </a>

                        <a href="/product/list.php" class="btn-submit" style="width: auto; padding: 10px 22px; text-decoration: none;">
                            Product Listing
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (is_member()): ?>
                <a href="/user/profile.php" class="btn-submit" style="width: auto; padding: 10px 22px; text-decoration: none; background-color: #0f172a;">
                    My Profile
                </a>

                <a href="/product/list.php" class="btn-submit" style="width: auto; padding: 10px 22px; text-decoration: none; background-color: #0f172a;">
                    Product Listing
                </a>

                <a href="/order/history.php" class="btn-submit" style="width: auto; padding: 10px 22px; text-decoration: none; background-color: #0f172a;">
                    Order History
                </a>
                <?php endif; ?>
            </div>

        
            <!-- <h2>Welcome to Willem Mart</h2>
            <p class="auth-subtitle">Fresh groceries delivered to your doorstep.</p>

            <div style="display: flex; justify-content: center; gap: 12px; margin-top: 20px;">
                <a href="/login.php" class="btn-submit" style="width: auto; padding: 10px 24px; text-decoration: none;">
                    Log In
                </a>

                <a href="/user/register.php" class="btn-submit" style="width: auto; padding: 10px 24px; text-decoration: none; background-color: #0f172a;">
                    Register
                </a>
            </div> -->
            
        <?php endif; ?>
    </div>
</div>


<?php require '_foot.php'; ?>