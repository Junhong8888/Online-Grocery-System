<?php
require_once __DIR__ . '/../_base.php';
require_once __DIR__ . '/../member/member.php';

Member::requireAdmin($pdo);

$memberModel = new Member($pdo);
$search      = trim($_GET['q'] ?? '');
$roleFilter  = strtolower(trim($_GET['role'] ?? ''));

$flash = $_SESSION['member_flash'] ?? '';
unset($_SESSION['member_flash']);

$members = $memberModel->searchMembers($search, $roleFilter);

$_title = 'Admin | Member Listing';
?>
<?php require __DIR__ . '/../_head.php'; ?>

<div class="auth-wrapper">
    <div class="auth-card orders-card members-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 6px;">
            <div>
                <h2 style="margin: 0;">Member Listing &amp; Search</h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">Showing <strong><?= count($members) ?></strong> user(s)</p>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <a href="/member/member_create.php" class="btn-pill">+ Add Member</a>
                <a href="/member/member_edit.php" id="btn-modify-user" class="btn-pill btn-pill-modify">Modify User</a>
                <a href="/member/member_delete.php" id="btn-delete-user" class="btn-pill btn-pill-delete">Delete User</a>
                <a href="/admin/admin_logs.php" class="btn-pill btn-pill-outline">View Admin Activity Logs</a>
            </div>
        </div>

        <?php if ($flash !== ''): ?>
            <div class="alert-success" style="margin-top: 14px;"><?= encode($flash) ?></div>
        <?php endif; ?>

        <p class="member-select-hint" id="selected-user-hint">
            Tip: Select a user row below before clicking <strong>Modify User</strong> or <strong>Delete User</strong> (or click either button directly to pick from a list).
        </p>

        <form method="get" style="margin: 16px 0 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <input
                type="text"
                name="q"
                value="<?= encode($search) ?>"
                placeholder="Search by ID, username, name, email, or phone..."
                style="padding: 10px 14px; min-width: 240px; flex: 1; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px;"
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
                <a href="/admin/admin_members.php" style="padding: 10px 14px; color: #64748b; text-decoration: none; font-size: 14px; font-weight: 600;">Reset</a>
            <?php endif; ?>
        </form>

        <?php if (empty($members)): ?>
            <p style="text-align: center; color: #64748b; padding: 24px 0;">No members matched your search.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table members-table">
                    <thead>
                        <tr>
                            <th class="col-select"></th>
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
                            <?php
                                $uid    = (int)$m['user_id'];
                                $uname  = (string)$m['username'];
                                $status = strtolower((string)($m['status'] ?? 'active')) === 'blocked' ? 'blocked' : 'active';
                                $phone  = trim((string)($m['phone_number'] ?? ''));
                            ?>
                            <tr class="member-selectable-row" data-user-id="<?= $uid ?>" data-username="<?= encode($uname) ?>">
                                <td class="col-select">
                                    <input
                                        type="radio"
                                        name="selected_user_id"
                                        value="<?= $uid ?>"
                                        aria-label="Select user <?= encode($uname) ?>"
                                    >
                                </td>
                                <td class="col-nowrap"><?= encode((string)$uid) ?></td>
                                <td class="col-nowrap"><?= encode($uname) ?></td>
                                <td><?= encode((string)$m['full_name']) ?></td>
                                <td class="col-email"><?= encode((string)$m['email']) ?></td>
                                <td class="col-nowrap"><?= encode($phone !== '' ? $phone : '—') ?></td>
                                <td class="col-nowrap"><strong><?= encode(ucfirst((string)($m['role'] ?? 'member'))) ?></strong></td>
                                <td class="col-nowrap">
                                    <span class="status-badge status-<?= $status ?>">
                                        <?= encode(ucfirst($status)) ?>
                                    </span>
                                </td>
                                <td class="col-action">
                                    <a href="/member/member_detail.php?id=<?= urlencode((string)$uid) ?>" class="btn-detail">View Full Details</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px;">
            <a href="/index.php">Back to Home</a>
        </div>
    </div>
</div>

<script>
(function () {
    const modifyBtn = document.getElementById('btn-modify-user');
    const deleteBtn = document.getElementById('btn-delete-user');
    const hint      = document.getElementById('selected-user-hint');
    const rows      = document.querySelectorAll('.member-selectable-row');

    function selectRow(row) {
        const userId   = row.dataset.userId;
        const username = row.dataset.username;

        rows.forEach(function (r) {
            r.classList.remove('is-selected');
        });
        row.classList.add('is-selected');

        const radio = row.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;

        if (modifyBtn) modifyBtn.href = '/member/member_edit.php?id=' + encodeURIComponent(userId);
        if (deleteBtn) deleteBtn.href = '/member/member_delete.php?id=' + encodeURIComponent(userId);
        if (hint) {
            hint.textContent = 'Selected user: ' + username + ' (#' + userId + ') — ready to Modify or Delete.';
            hint.classList.add('has-selection');
        }
    }

    rows.forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button')) return;
            selectRow(row);
        });
    });
})();
</script>

<?php require __DIR__ . '/../_foot.php'; ?>