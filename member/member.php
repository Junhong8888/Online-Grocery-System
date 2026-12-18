<?php

class Member
{
    private $pdo;
    private const ADMIN_SECRET_CODE = 'WILLEM_ADMIN_2026';

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // 1. Audited Server-Side Validation for Public Member & Admin Registration
    public function validateRegistration($data)
    {
        $errors = [];

        $username        = trim($data['username'] ?? '');
        $fullName        = trim($data['full_name'] ?? '');
        $email           = trim($data['email'] ?? '');
        $phone           = trim($data['phone_number'] ?? '');
        $role            = strtolower(trim($data['role'] ?? 'member'));
        $adminCode       = trim($data['admin_code'] ?? '');
        $password        = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if ($username === '') {
            $errors['username'] = 'Username is required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors['username'] = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors['username'] = 'Username can only contain letters, numbers, and underscores.';
        } elseif ($this->usernameExists($username)) {
            $errors['username'] = 'This username is already taken.';
        }

        if ($fullName === '') {
            $errors['full_name'] = 'Full name is required.';
        } elseif (strlen($fullName) < 2 || strlen($fullName) > 100) {
            $errors['full_name'] = 'Full name must be between 2 and 100 characters.';
        } elseif (!preg_match("/^[a-zA-Z\s.'-]+$/", $fullName)) {
            $errors['full_name'] = 'Full name can only contain letters, spaces, dots, hyphens, or apostrophes.';
        }

        if ($email === '') {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format.';
        } elseif (strlen($email) > 100) {
            $errors['email'] = 'Email must not exceed 100 characters.';
        } elseif ($this->emailExists($email)) {
            $errors['email'] = 'This email is already registered.';
        }

        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $errors['phone_number'] = 'Phone number must be 7–20 characters (digits, spaces, +, or -).';
        }

        if (!in_array($role, ['member', 'admin'], true)) {
            $errors['role'] = 'Invalid account role selected.';
        } elseif ($role === 'admin') {
            if ($adminCode === '') {
                $errors['admin_code'] = 'Admin registration code is required to register as Admin.';
            } elseif (!hash_equals(self::ADMIN_SECRET_CODE, $adminCode)) {
                $errors['admin_code'] = 'Invalid Admin registration code.';
            }
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        } elseif (
            strlen($password) < 8 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)
        ) {
            $errors['password'] = 'Password must be at least 8 characters and include uppercase, lowercase, and a number.';
        }

        if ($confirmPassword === '') {
            $errors['confirm_password'] = 'Please confirm your password.';
        } elseif ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        return $errors;
    }

    private function usernameExists($username, $excludeUserId = null)
    {
        if ($excludeUserId !== null) {
            $stmt = $this->pdo->prepare('SELECT user_id FROM users WHERE username = ? AND user_id != ?');
            $stmt->execute([$username, (int)$excludeUserId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT user_id FROM users WHERE username = ?');
            $stmt->execute([$username]);
        }
        return $stmt->fetch() !== false;
    }

    private function emailExists($email, $excludeUserId = null)
    {
        if ($excludeUserId !== null) {
            $stmt = $this->pdo->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ?');
            $stmt->execute([$email, (int)$excludeUserId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT user_id FROM users WHERE email = ?');
            $stmt->execute([$email]);
        }
        return $stmt->fetch() !== false;
    }

    private function countActiveAdmins()
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'");
        return (int)$stmt->fetchColumn();
    }

    // 2. Insert Validated Member or Admin (Public Registration)
    public function register($data)
    {
        $username     = trim($data['username']);
        $fullName     = trim($data['full_name']);
        $email        = trim($data['email']);
        $phone        = trim($data['phone_number'] ?? '');
        $phoneValue   = ($phone !== '') ? $phone : null;
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        $role         = strtolower(trim($data['role'] ?? 'member'));

        if (!in_array($role, ['member', 'admin'], true)) {
            $role = 'member';
        }

        $sql = 'INSERT INTO users (username, password_hash, full_name, email, phone_number, role)
                VALUES (?, ?, ?, ?, ?, ?)';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            $username,
            $passwordHash,
            $fullName,
            $email,
            $phoneValue,
            $role
        ]);
    }

    // ========================================================================
    // Admin CRUD: CREATE
    // ========================================================================

    public function validateAdminCreate($data)
    {
        $errors = [];

        $username        = trim($data['username'] ?? '');
        $fullName        = trim($data['full_name'] ?? '');
        $email           = trim($data['email'] ?? '');
        $phone           = trim($data['phone_number'] ?? '');
        $role            = strtolower(trim($data['role'] ?? 'member'));
        $status          = strtolower(trim($data['status'] ?? 'active'));
        $password        = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if ($username === '') {
            $errors['username'] = 'Username is required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors['username'] = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors['username'] = 'Username can only contain letters, numbers, and underscores.';
        } elseif ($this->usernameExists($username)) {
            $errors['username'] = 'This username is already taken.';
        }

        if ($fullName === '') {
            $errors['full_name'] = 'Full name is required.';
        } elseif (strlen($fullName) < 2 || strlen($fullName) > 100) {
            $errors['full_name'] = 'Full name must be between 2 and 100 characters.';
        } elseif (!preg_match("/^[a-zA-Z\s.'-]+$/", $fullName)) {
            $errors['full_name'] = 'Full name can only contain letters, spaces, dots, hyphens, or apostrophes.';
        }

        if ($email === '') {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format.';
        } elseif (strlen($email) > 100) {
            $errors['email'] = 'Email must not exceed 100 characters.';
        } elseif ($this->emailExists($email)) {
            $errors['email'] = 'This email is already registered.';
        }

        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $errors['phone_number'] = 'Phone number must be 7–20 characters (digits, spaces, +, or -).';
        }

        if (!in_array($role, ['member', 'admin'], true)) {
            $errors['role'] = 'Invalid account role selected.';
        }

        if (!in_array($status, ['active', 'blocked'], true)) {
            $errors['status'] = 'Invalid account status selected.';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        } elseif (
            strlen($password) < 8 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)
        ) {
            $errors['password'] = 'Password must be at least 8 characters and include uppercase, lowercase, and a number.';
        }

        if ($confirmPassword === '') {
            $errors['confirm_password'] = 'Please confirm the password.';
        } elseif ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        return $errors;
    }

    public function createMemberByAdmin($data, $currentAdminId)
    {
        $username     = trim($data['username']);
        $fullName     = trim($data['full_name']);
        $email        = trim($data['email']);
        $phone        = trim($data['phone_number'] ?? '');
        $phoneValue   = ($phone !== '') ? $phone : null;
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        $role         = strtolower(trim($data['role'] ?? 'member'));
        $status       = strtolower(trim($data['status'] ?? 'active'));

        if (!in_array($role, ['member', 'admin'], true)) {
            $role = 'member';
        }
        if (!in_array($status, ['active', 'blocked'], true)) {
            $status = 'active';
        }

        $sql = 'INSERT INTO users (username, password_hash, full_name, email, phone_number, role, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $username,
            $passwordHash,
            $fullName,
            $email,
            $phoneValue,
            $role,
            $status
        ]);

        $newUserId = (int)$this->pdo->lastInsertId();
        $this->logAdminAction(
            $currentAdminId,
            'CREATE_USER',
            $newUserId,
            "Created {$role} account '{$username}' (#{$newUserId}) with status '{$status}'"
        );

        return $newUserId;
    }

    // ========================================================================
    // Admin CRUD: READ
    // ========================================================================

    public function searchMembers($search = '', $roleFilter = '')
    {
        $search     = trim($search);
        $roleFilter = strtolower(trim($roleFilter));

        if (!in_array($roleFilter, ['', 'member', 'admin'], true)) {
            $roleFilter = '';
        }

        $sql    = 'SELECT user_id, username, full_name, email, phone_number, role, status FROM users WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $escaped = '%' . addcslashes($search, '%_\\') . '%';
            $sql .= ' AND (username LIKE ? OR full_name LIKE ? OR email LIKE ? OR phone_number LIKE ? OR CAST(user_id AS CHAR) = ?)';
            $params[] = $escaped;
            $params[] = $escaped;
            $params[] = $escaped;
            $params[] = $escaped;
            $params[] = $search;
        }

        if ($roleFilter !== '') {
            $sql .= ' AND role = ?';
            $params[] = $roleFilter;
        }

        $sql .= ' ORDER BY user_id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getMemberById($userId)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE user_id = ?');
        $stmt->execute([(int)$userId]);
        return $stmt->fetch();
    }

    // Check active cart, orders, and admin logs before deleting
    public function getUserDependencies($userId)
    {
        $userId = (int)$userId;

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS cart_lines, COALESCE(SUM(quantity), 0) AS cart_quantity
             FROM cart_items WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        $cart = $stmt->fetch();

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS total_orders,
                    SUM(CASE WHEN LOWER(order_status) NOT IN ('completed', 'delivered', 'cancelled') THEN 1 ELSE 0 END) AS active_orders
             FROM orders WHERE user_id = ?"
        );
        $stmt->execute([$userId]);
        $orders = $stmt->fetch();

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM admin_logs WHERE admin_id = ?');
        $stmt->execute([$userId]);
        $adminLogs = (int)$stmt->fetchColumn();

        return [
            'cart_lines'      => (int)($cart['cart_lines'] ?? 0),
            'cart_quantity'   => (int)($cart['cart_quantity'] ?? 0),
            'order_count'     => (int)($orders['total_orders'] ?? 0),
            'active_orders'   => (int)($orders['active_orders'] ?? 0),
            'admin_log_count' => $adminLogs,
        ];
    }

    // ========================================================================
    // Admin CRUD: UPDATE (Profile, Role, Status, Cart)
    // ========================================================================

    public function validateAdminUpdate($userId, $data)
    {
        $errors = [];

        $username        = trim($data['username'] ?? '');
        $fullName        = trim($data['full_name'] ?? '');
        $email           = trim($data['email'] ?? '');
        $phone           = trim($data['phone_number'] ?? '');
        $newPassword     = $data['new_password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if ($username === '') {
            $errors['username'] = 'Username is required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors['username'] = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors['username'] = 'Username can only contain letters, numbers, and underscores.';
        } elseif ($this->usernameExists($username, $userId)) {
            $errors['username'] = 'This username is already taken by another user.';
        }

        if ($fullName === '') {
            $errors['full_name'] = 'Full name is required.';
        } elseif (strlen($fullName) < 2 || strlen($fullName) > 100) {
            $errors['full_name'] = 'Full name must be between 2 and 100 characters.';
        } elseif (!preg_match("/^[a-zA-Z\s.'-]+$/", $fullName)) {
            $errors['full_name'] = 'Full name can only contain letters, spaces, dots, hyphens, or apostrophes.';
        }

        if ($email === '') {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format.';
        } elseif (strlen($email) > 100) {
            $errors['email'] = 'Email must not exceed 100 characters.';
        } elseif ($this->emailExists($email, $userId)) {
            $errors['email'] = 'This email is already registered to another user.';
        }

        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $errors['phone_number'] = 'Phone number must be 7–20 characters (digits, spaces, +, or -).';
        }

        if ($newPassword !== '' || $confirmPassword !== '') {
            if (
                strlen($newPassword) < 8 ||
                !preg_match('/[A-Z]/', $newPassword) ||
                !preg_match('/[a-z]/', $newPassword) ||
                !preg_match('/[0-9]/', $newPassword)
            ) {
                $errors['new_password'] = 'New password must be at least 8 characters and include uppercase, lowercase, and a number.';
            } elseif ($newPassword !== $confirmPassword) {
                $errors['confirm_password'] = 'Passwords do not match.';
            }
        }

        return $errors;
    }

    public function updateMemberByAdmin($targetUserId, $data, $currentAdminId)
    {
        $targetUserId = (int)$targetUserId;
        $existing     = $this->getMemberById($targetUserId);
        if (!$existing) {
            return 'User not found.';
        }

        $username    = trim($data['username']);
        $fullName    = trim($data['full_name']);
        $email       = trim($data['email']);
        $phone       = trim($data['phone_number'] ?? '');
        $phoneValue  = ($phone !== '') ? $phone : null;
        $newPassword = $data['new_password'] ?? '';

        if ($newPassword !== '') {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare(
                'UPDATE users
                 SET username = ?, full_name = ?, email = ?, phone_number = ?, password_hash = ?
                 WHERE user_id = ?'
            );
            $stmt->execute([$username, $fullName, $email, $phoneValue, $passwordHash, $targetUserId]);
            $note = "Updated profile details and reset password for User #{$targetUserId} ({$username})";
        } else {
            $stmt = $this->pdo->prepare(
                'UPDATE users
                 SET username = ?, full_name = ?, email = ?, phone_number = ?
                 WHERE user_id = ?'
            );
            $stmt->execute([$username, $fullName, $email, $phoneValue, $targetUserId]);
            $note = "Updated profile details for User #{$targetUserId} ({$username})";
        }

        $this->logAdminAction($currentAdminId, 'UPDATE_USER', $targetUserId, $note);
        return true;
    }

    public function updateMemberRole($targetUserId, $newRole, $currentAdminId)
    {
        $targetUserId = (int)$targetUserId;
        $newRole      = strtolower(trim($newRole));

        if (!in_array($newRole, ['member', 'admin'], true)) {
            return 'Invalid role selected.';
        }

        $target = $this->getMemberById($targetUserId);
        if (!$target) {
            return 'User not found.';
        }

        if ($targetUserId === (int)$currentAdminId) {
            return 'Security check: You cannot change your own role.';
        }

        if (strtolower($target['role']) === $newRole) {
            return 'User already has this role.';
        }

        if (
            strtolower($target['role']) === 'admin' &&
            strtolower($target['status'] ?? 'active') === 'active' &&
            $newRole !== 'admin' &&
            $this->countActiveAdmins() <= 1
        ) {
            return 'Security check: Cannot demote the only remaining active admin.';
        }

        $stmt = $this->pdo->prepare('UPDATE users SET role = ? WHERE user_id = ?');
        $stmt->execute([$newRole, $targetUserId]);

        $this->logAdminAction(
            $currentAdminId,
            'UPDATE_ROLE',
            $targetUserId,
            "Changed role to '{$newRole}' for User #{$targetUserId}"
        );

        return true;
    }

    public function toggleUserStatus($targetUserId, $newStatus, $currentAdminId)
    {
        $targetUserId = (int)$targetUserId;
        $newStatus    = strtolower(trim($newStatus));

        if (!in_array($newStatus, ['active', 'blocked'], true)) {
            return 'Invalid status selected.';
        }

        $target = $this->getMemberById($targetUserId);
        if (!$target) {
            return 'User not found.';
        }

        if ($targetUserId === (int)$currentAdminId) {
            return 'Security check: You cannot block or unblock your own account.';
        }

        if (
            $newStatus === 'blocked' &&
            strtolower($target['role']) === 'admin' &&
            strtolower($target['status'] ?? 'active') === 'active' &&
            $this->countActiveAdmins() <= 1
        ) {
            return 'Security check: Cannot block the only remaining active admin.';
        }

        $stmt = $this->pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?');
        $stmt->execute([$newStatus, $targetUserId]);

        $actionLabel = ($newStatus === 'blocked') ? 'BLOCK_USER' : 'UNBLOCK_USER';
        $this->logAdminAction(
            $currentAdminId,
            $actionLabel,
            $targetUserId,
            "Changed account status to '{$newStatus}' for User #{$targetUserId}"
        );

        return true;
    }

    public function clearUserCart($targetUserId, $currentAdminId)
    {
        $targetUserId = (int)$targetUserId;
        $target       = $this->getMemberById($targetUserId);
        if (!$target) {
            return 'User not found.';
        }

        $deps = $this->getUserDependencies($targetUserId);
        if ($deps['cart_lines'] === 0) {
            return 'This user\'s shopping cart is already empty.';
        }

        $stmt = $this->pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
        $stmt->execute([$targetUserId]);

        $this->logAdminAction(
            $currentAdminId,
            'CLEAR_CART',
            $targetUserId,
            "Cleared {$deps['cart_quantity']} item(s) from shopping cart for User #{$targetUserId} ({$target['username']})"
        );

        return true;
    }

    // ========================================================================
    // Admin CRUD: DELETE (with cart, order, audit-log, self & last-admin checks)
    // ========================================================================

    public function deleteMember($targetUserId, $currentAdminId)
    {
        $targetUserId = (int)$targetUserId;
        $target       = $this->getMemberById($targetUserId);

        if (!$target) {
            return 'User not found.';
        }

        if ($targetUserId === (int)$currentAdminId) {
            return 'Security check: You cannot delete your own account while signed in.';
        }

        if (
            strtolower($target['role']) === 'admin' &&
            strtolower($target['status'] ?? 'active') === 'active' &&
            $this->countActiveAdmins() <= 1
        ) {
            return 'Security check: Cannot delete the only remaining active admin.';
        }

        $deps = $this->getUserDependencies($targetUserId);

        if ($deps['cart_lines'] > 0) {
            return "Cannot delete account: this user still has {$deps['cart_quantity']} item(s) in an active shopping cart. Clear their cart first.";
        }

        if ($deps['order_count'] > 0) {
            return "Cannot delete account: this user has {$deps['order_count']} order(s) on record. Block the account instead to preserve order history.";
        }

        if ($deps['admin_log_count'] > 0) {
            return "Cannot delete account: this admin has {$deps['admin_log_count']} recorded activity log(s). Block the account instead to preserve the audit trail.";
        }

        try {
            $this->pdo->beginTransaction();

            // Detach target_user_id in logs so foreign keys stay clean while preserving history
            $stmt = $this->pdo->prepare('UPDATE admin_logs SET target_user_id = NULL WHERE target_user_id = ?');
            $stmt->execute([$targetUserId]);

            $stmt = $this->pdo->prepare('DELETE FROM users WHERE user_id = ?');
            $stmt->execute([$targetUserId]);

            $this->logAdminAction(
                $currentAdminId,
                'DELETE_USER',
                null,
                "Deleted user '{$target['username']}' (#{$targetUserId}, {$target['email']})"
            );

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return 'Cannot delete account because it is still linked to other records (such as wishlist or orders). Block the account instead.';
        }
    }

    // ========================================================================
    // Admin Activity Logs
    // ========================================================================

    public function logAdminAction($adminId, $action, $targetUserId = null, $details = '')
    {
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $this->pdo->prepare(
            'INSERT INTO admin_logs (admin_id, action, target_user_id, details, ip_address)
             VALUES (?, ?, ?, ?, ?)'
        );
        return $stmt->execute([$adminId, $action, $targetUserId, $details, $ip]);
    }

    public function getAdminLogs($limit = 100)
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.*,
                    a.username AS admin_username,
                    t.username AS target_username
             FROM admin_logs l
             JOIN users a ON l.admin_id = a.user_id
             LEFT JOIN users t ON l.target_user_id = t.user_id
             ORDER BY l.created_at DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ========================================================================
    // Session Security & Role Checks
    // ========================================================================

    public static function isLoggedIn()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']) && isset($_SESSION['role']);
    }

    public static function isAdmin()
    {
        return self::isLoggedIn() && strtolower($_SESSION['role']) === 'admin';
    }

    public static function requireLogin()
    {
        if (!self::isLoggedIn()) {
            header('Location: /login.php');
            exit();
        }

        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 1800) {
            session_unset();
            session_destroy();
            header('Location: /login.php?timeout=1');
            exit();
        }
        $_SESSION['last_activity'] = time();
    }

    public static function requireRole($allowedRole)
    {
        self::requireLogin();

        if (strtolower($_SESSION['role']) !== strtolower($allowedRole)) {
            header('Location: /index.php?error=unauthorized');
            exit();
        }
    }

    public static function requireAdmin($pdo)
    {
        self::requireLogin();

        $stmt = $pdo->prepare('SELECT role, status FROM users WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || strtolower($user['status'] ?? 'active') === 'blocked') {
            session_unset();
            session_destroy();
            header('Location: /login.php?error=blocked');
            exit();
        }

        if (strtolower($user['role']) !== 'admin') {
            $_SESSION['role'] = $user['role'] ?? 'member';
            header('Location: /index.php?error=unauthorized');
            exit();
        }

        $_SESSION['role'] = $user['role'];
    }
}