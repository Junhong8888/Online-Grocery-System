<?php
include '../_base.php';

// ----------------------------------------------------------------------------

// (1) Authorization (member)
// auth('Member');

if (is_post()) {
    $user_id    = (int) ($_SESSION['user_id'] ?? 0);

    // (2) Get shopping cart (reject if empty)
    $carts = get_cart();
    if(!$carts) redirect('/index.php');

    // ------------------------------------------
    // DB transaction (insert order and items)
    // ------------------------------------------

    // (A) Begin transaction
    $pdo->beginTransaction();

    // (B) Insert order, keep order id
    $stm = $pdo->prepare('INSERT INTO `orders` (user_id) VALUES (?)');
    $stm->execute([$user_id]);
    $id = $pdo->lastInsertId();

    // (C) Insert order items
    $stm = $pdo->prepare('
        INSERT INTO order_items(order_id,product_id,quantity,unit_price) VALUES (?,?,?,(SELECT price FROM products WHERE product_id = ?))');

    foreach($carts as $cart){
        $product_id = $cart['product_id'];
        $quantity = $cart['quantity'];
        $stm->execute([$id,$product_id,$quantity,$product_id]);
    }

    // (D) Update order (total)
    $stm = $pdo -> prepare('
        UPDATE `orders`
        SET total_amount = (SELECT SUM(quantity * unit_price) FROM order_items WHERE order_id = ?)
        WHERE order_id = ?
    ');
    $stm->execute([$id,$id]);

    // (E) Clear cart item
    $stm = $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?');
    foreach($carts as $cart){
        $cart_item_id = $cart['cart_item_id'];
        $stm->execute([$cart_item_id,$user_id]);
    }

    // (F) Commit transcation
    $pdo->commit();

    // ------------------------------------------

    // (3) Clear shopping cart
    set_cart();

    // (4) Redirect to detail.php?id=XXX
    temp('info', 'Record inserted');
    redirect("/index.php");
}

redirect('/index.php');

// ----------------------------------------------------------------------------
