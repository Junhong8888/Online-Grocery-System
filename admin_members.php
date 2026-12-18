<?php
require '_base.php';
require 'member.php';

Member::requireAdmin($pdo);

$memberModel = new Member($pdo);
$search      = trim($_GET['q'] ?? '');
$roleFilter  = strtolower(trim($_GET['role'] ?? ''));

$members = $memberModel->searchMembers($search, $roleFilter);

$_title = 'Admin | Member Listing';
?>
<?php require '_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card orders-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 6px;">
            <div>
                <h2 style="margin: 0;">Member Listing &amp; Search</h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">Showing <strong><?= count($members) ?></strong> user(s)</p>
            </div>
            <a href="admin_logs.php" style="display: inline-block; padding: 10px 18px; background: #00665c; color: #fff; text-decoration: none; border-radius: 999px; font-size: 14px; font-weight: 600;">
                View Admin Activity Logs
            </a>
        </div>

        <form method="get" style="margin: 20px 0; display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <input
                type="text"
                name="q"
                value="<?= encode($search) ?>"
                placeholder="Search by ID, username, name, email, or phone..."
                style="padding: 10px 14px; min-width: 280px; flex: 1; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px;"
            >

            <select name="role" style="padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff;">
                <option value="">All Roles</option>
                <option value="member" <?= $roleFilter === 'member' ? 'selected' : '' ?>>Member</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>

            <button type="submit" style="padding: 10px 20px; background: #00665c; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;">
                Search
            </button>
            <?php if ($search !== '' || $roleFilter !== ''): ?>
                <a href="/admin_members.php" style="padding: 10px 14px; color: #64748b; text-decoration: none; font-size: 14px; font-weight: 600;">Reset</a>
            <?php endif; ?>
        </form>

        <?php if (empty($members)): ?>
            <p style="text-align: center; color: #64748b; padding: 24px 0;">No members matched your search.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table members-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $m): ?>
                            <?php $status = ($m['status'] ?? 'active') === 'blocked' ? 'blocked' : 'active'; ?>
                            <tr>
                                <td><?= encode($m['user_id']) ?></td>
                                <td><?= encode($m['username']) ?></td>
                                <td><?= encode($m['full_name']) ?></td>
                                <td class="col-email"><?= encode($m['email']) ?></td>
                                <td class="col-nowrap"><?= encode($m['phone_number'] ?? '—') ?></td>
                                <td class="col-nowrap"><strong><?= encode(ucfirst($m['role'])) ?></strong></td>
                                <td class="col-nowrap">
                                    <span class="status-badge status-<?= $status ?>">
                                        <?= encode(ucfirst($status)) ?>
                                    </span>
                                </td>
                                <td class="col-action">
                                    <a href="member_detail.php?id=<?= encode($m['user_id']) ?>" class="btn-detail">View Details</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px;">
    <a href="/index.php">Back to Home</a>
    <a href="/user/profile.php">My Profile</a>
    <a href="/logout.php">Log Out</a>
    </div>
    </div>
</div>

<?php require '_foot.php'; ?>