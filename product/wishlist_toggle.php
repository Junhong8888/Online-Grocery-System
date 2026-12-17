<?php
require '../_base.php';

// Only members can manage a wishlist.
if (!is_member()) {
    if (!is_logged_in()) {
        $_SESSION['wishlist_return_to'] = post(
            'return_to',
            '/user/wishlist.php'
        );
        redirect('/login.php?wishlist=1');
    }

    temp('info', 'Wishlist is available for member accounts only.');
    redirect('/index.php');
}

if (!is_post()) {
    http_response_code(405);
    exit('Method not allowed.');
}

verify_csrf();

$userId = (int) $_SESSION['user_id'];
$productId = (int) post('product_id', 0);
$action = post('action', 'toggle');
$returnTo = post('return_to', '/user/wishlist.php');

// Allow only known internal pages as redirect destinations.
$allowedPaths = [
    '/product/list.php',
    '/product/detail.php',
    '/user/wishlist.php'
];

$parsedReturn = parse_url($returnTo);
$returnPath = $parsedReturn['path'] ?? '';

if (
    !in_array($returnPath, $allowedPaths, true) ||
    str_starts_with($returnTo, '//')
) {
    $returnTo = '/user/wishlist.php';
}

if ($productId <= 0 || !in_array($action, ['toggle', 'remove', 'add'], true)) {
    temp('info', 'Invalid wishlist request.');
    redirect($returnTo);
}

// Confirm that the product exists.
$productStmt = $pdo->prepare(
    'SELECT product_id FROM products WHERE product_id = ?'
);
$productStmt->execute([$productId]);

if (!$productStmt->fetchColumn()) {
    temp('info', 'Product not found.');
    redirect($returnTo);
}

// Check whether this product is already saved.
$checkStmt = $pdo->prepare(
    'SELECT wishlist_id FROM wishlist WHERE user_id = ? AND product_id = ?'
);
$checkStmt->execute([$userId, $productId]);
$wishlistId = $checkStmt->fetchColumn();

if ($action === 'remove' || ($action === 'toggle' && $wishlistId)) {
    $deleteStmt = $pdo->prepare(
        'DELETE FROM wishlist WHERE user_id = ? AND product_id = ?'
    );
    $deleteStmt->execute([$userId, $productId]);
    temp('info', 'Product removed from your wishlist.');
} elseif (!$wishlistId) {
    $insertStmt = $pdo->prepare(
        'INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)'
    );
    $insertStmt->execute([$userId, $productId]);
    temp('info', 'Product added to your wishlist.');
}

redirect($returnTo);
