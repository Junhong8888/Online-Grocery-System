<?php
// ============================================================================
// PHP Setups
// ============================================================================
date_default_timezone_set('Asia/Kuala_Lumpur');
session_start();



// ============================================================================
// Admin Registration Secret Key
// ============================================================================
define('ADMIN_SECRET_CODE', 'WILLEM_ADMIN_2026');

// ============================================================================
// SMTP Email Configuration (PHPMailer)
// ============================================================================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'chancyndy3@gmail.com');
define('SMTP_PASS', 'plov jpqf jbit mndw');
define('SMTP_PORT', 587);

// Verify 3rd-party Gregwar Captcha phrase
function verify_captcha($userInput) {
    $expected = $_SESSION['captcha_phrase'] ?? '';
    unset($_SESSION['captcha_phrase']); // One-time use
    return $expected !== '' && strcasecmp(trim($userInput), $expected) === 0;
}

// Send Email via PHPMailer SMTP
function send_smtp_email($toEmail, $toName, $subject, $htmlBody) {
    require_once __DIR__ . '/libs/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/libs/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/libs/PHPMailer/src/SMTP.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_USER, 'Willem Mart');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;

        return $mail->send();
    } catch (\Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

// ============================================================================
// CSRF Protection Helpers
// ============================================================================
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . encode(csrf_token()) . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid or expired security token (CSRF). Please go back and refresh the page.');
    }
}

// ============================================================================
// Authentication & Restricted Admin Security Checks
// ============================================================================
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && strcasecmp($_SESSION['role'] ?? '', 'Admin') === 0;
}

function is_member() {
    return is_logged_in() && strcasecmp($_SESSION['role'] ?? '', 'Member') === 0;
}

function check_session_timeout($max_idle_seconds = 1800) {
    if (is_logged_in()) {
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $max_idle_seconds) {
            session_unset();
            session_destroy();
            redirect('login.php?timeout=1');
        }
        $_SESSION['last_activity'] = time();
    }
}

function require_login() {
    check_session_timeout();
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_admin() {
    global $pdo;
    require_login();

    // Re-verify role directly against the database on every restricted admin page
    $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $db_user = $stmt->fetch();

    if (!$db_user || strcasecmp($db_user['role'], 'Admin') !== 0) {
        $_SESSION['role'] = $db_user['role'] ?? 'Member';
        http_response_code(403);
        redirect('/index.php?error=unauthorized');
    }

    $_SESSION['role'] = $db_user['role'];
}



// ============================================================================
// _base.php from practical
// ============================================================================




// ============================================================================
// General Page Functions
// ============================================================================

// Is GET request?
function is_get() {
    return $_SERVER['REQUEST_METHOD'] == 'GET';
}

// Is POST request?
function is_post() {
    return $_SERVER['REQUEST_METHOD'] == 'POST';
}

// Obtain GET parameter
function get($key, $value = null) {
    $value = $_GET[$key] ?? $value;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}

// Obtain POST parameter
function post($key, $value = null) {
    $value = $_POST[$key] ?? $value;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}

// Obtain REQUEST (GET and POST) parameter
function req($key, $value = null) {
    $value = $_REQUEST[$key] ?? $value;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}

// Redirect to URL
function redirect($url = null) {
    $url ??= $_SERVER['REQUEST_URI'];
    header("Location: $url");
    exit();
}

// Set or get temporary session variable
function temp($key, $value = null) {
    if ($value !== null) {
        $_SESSION["temp_$key"] = $value;
    }
    else {
        $value = $_SESSION["temp_$key"] ?? null;
        unset($_SESSION["temp_$key"]);
        return $value;
    }
}

// Obtain uploaded file --> cast to object
function get_file($key) {
    $f = $_FILES[$key] ?? null;
    
    if ($f && $f['error'] == 0) {
        return (object)$f;
    }

    return null;
}

// Crop, resize and save photo
// function save_photo($f, $folder, $width = 200, $height = 200) {
//     $photo = uniqid() . '.jpg';
    
//     require_once 'lib/SimpleImage.php';
//     $img = new SimpleImage();
//     $img->fromFile($f->tmp_name)
//         ->thumbnail($width, $height)
//         ->toFile("$folder/$photo", 'image/jpeg');

//     return $photo;
// }

// Is money?
function is_money($value) {
    return preg_match('/^\-?\d+(\.\d{1,2})?$/', $value);
}

// Is email?
function is_email($value) {
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

// ============================================================================
// HTML Helpers
// ============================================================================

// Placeholder for TODO
function TODO() {
    echo '<span>TODO</span>';
}

// Encode HTML special characters
function encode($value) {
    return htmlentities($value);
}

// Generate <input type='text'>
function html_text($key, $attr = '') {
    $value = encode($GLOBALS[$key] ?? '');
    echo "<input type='text' id='$key' name='$key' value='$value' $attr>";
}

// Generate <input type='password'>
function html_password($key, $attr = '') {
    $value = encode($GLOBALS[$key] ?? '');
    echo "<input type='password' id='$key' name='$key' value='$value' $attr>";
}

// Generate <input type='number'>
function html_number($key, $min = '', $max = '', $step = '', $attr = '') {
    $value = encode($GLOBALS[$key] ?? '');
    echo "<input type='number' id='$key' name='$key' value='$value'
                 min='$min' max='$max' step='$step' $attr>";
}

// Generate <input type='search'>
function html_search($key, $attr = '') {
    $value = encode($GLOBALS[$key] ?? '');
    echo "<input type='search' id='$key' name='$key' value='$value' $attr>";
}

// Generate <input type='radio'> list
function html_radios($key, $items, $br = false) {
    $value = encode($GLOBALS[$key] ?? '');
    echo '<div>';
    foreach ($items as $id => $text) {
        $state = $id == $value ? 'checked' : '';
        echo "<label><input type='radio' id='{$key}_$id' name='$key' value='$id' $state>$text</label>";
        if ($br) {
            echo '<br>';
        }
    }
    echo '</div>';
}

// Generate <select>
function html_select($key, $items, $default = '- Select One -', $attr = '') {
    $value = encode($GLOBALS[$key] ?? '');
    echo "<select id='$key' name='$key' $attr>";
    if ($default !== null) {
        echo "<option value=''>$default</option>";
    }
    foreach ($items as $id => $text) {
        $state = $id == $value ? 'selected' : '';
        echo "<option value='$id' $state>$text</option>";
    }
    echo '</select>';
}

// Generate <input type='file'>
function html_file($key, $accept = '', $attr = '') {
    echo "<input type='file' id='$key' name='$key' accept='$accept' $attr>";
}

// Generate table headers <th>
function table_headers($fields, $sort, $dir, $href = '') {
    foreach ($fields as $k => $v) {
        $d = 'asc'; // Default direction
        $c = '';    // Default class
        
        if ($k == $sort) {
            $d = $dir == 'asc' ? 'desc' : 'asc';
            $c = $dir;
        }

        echo "<th><a href='?sort=$k&dir=$d&$href' class='$c'>$v</a></th>";
    }
}

// ============================================================================
// Error Handlings
// ============================================================================

// Global error array
$_err = [];

// Generate <span class='err'>
function err($key) {
    global $_err;
    if ($_err[$key] ?? false) {
        echo "<span class='err'>$_err[$key]</span>";
    }
    else {
        echo '<span></span>';
    }
}

// ============================================================================
// Security
// ============================================================================

// Global user object
$user_id = (int) ($_SESSION['user_id'] ?? 0);

// Login user
function login($user, $url = '/') {
    $_SESSION['user'] = $user;
    redirect($url);
}

// Logout user
function logout($url = '/') {
    unset($_SESSION['user']);
    redirect($url);
}

// Authorization
function auth(...$roles) {
    global $_user;
    if ($_user) {
        if ($roles) {
            if (in_array($_user->role, $roles)) {
                return; // OK
            }
        }
        else {
            return; // OK
        }
    }
    
    redirect('/login.php');
}



//==============================
//          End 
//==============================

// Get shopping cart
function get_cart() {
    return $_SESSION['cart'] ?? [];
}

// Set shopping cart
function set_cart($cart = []) {
    $_SESSION['cart'] = $cart;
}

function update_cart($id, $unit) {
    $id   = (int) $id;
    $unit = (int) $unit;
    $cart = get_cart();
    if (!is_array($cart)) {
        $cart = [];
    }

    if ($unit >= 1 && $unit <= 10 && is_exists($id, 'products', 'product_id')) {
        $cart[$id] = $unit;
        ksort($cart);
    } else {
        unset($cart[$id]);
    }

    set_cart($cart);
}

function merge_guest_cart_to_db(PDO $pdo, int $user_id): void {
    if ($user_id <= 0 || empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return;
    }

    $guestCart = $_SESSION['cart'];

    foreach ($guestCart as $rawPid => $rawQty) {
        $product_id = (int) $rawPid;
        $guestQty   = is_array($rawQty) ? (int) ($rawQty['quantity'] ?? 0) : (int) $rawQty;

        if ($product_id <= 0 || $guestQty <= 0) {
            continue;
        }

        $guestQty = min(10, $guestQty);

        $prodStmt = $pdo->prepare('SELECT stock_quantity FROM products WHERE product_id = ?');
        $prodStmt->execute([$product_id]);
        $stockQty = (int) $prodStmt->fetchColumn();

        if ($stockQty <= 0) {
            continue;
        }

        $existingStmt = $pdo->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
        $existingStmt->execute([$user_id, $product_id]);
        $existing = $existingStmt->fetch();

        if ($existing) {
            $newQty = min($stockQty, (int) $existing['quantity'] + $guestQty);
            $upd = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ? AND user_id = ?');
            $upd->execute([$newQty, (int) $existing['cart_item_id'], $user_id]);
        } else {
            $newQty = min($stockQty, $guestQty);
            $ins = $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)');
            $ins->execute([$user_id, $product_id, $newQty]);
        }
    }

    unset($_SESSION['cart']);
}


// ============================================================================
// Database Setups and Functions
// ============================================================================

$host     = 'localhost';
$user     = 'root';
$password = '';
$dbname   = 'online_grocery_db';

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

$pdo = new PDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);

// Is unique?
function is_unique($value, $table, $field) {
    global $pdo;
    $stm = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $field = ?");
    $stm->execute([$value]);
    return $stm->fetchColumn() == 0;
}

// Is exists?
function is_exists($value, $table, $field) {
    global $pdo;
    $stm = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $field = ?");
    $stm->execute([$value]);
    return $stm->fetchColumn() > 0;
}
?>
