<?php
include '../_base.php';

// ----------------------------------------------------------------------------

if (is_post()) {
    $pdo->exec('DELETE FROM `order_items`');
    $pdo->exec('DELETE FROM `orders`');
    $pdo->exec('ALTER TABLE `orders` AUTO_INCREMENT = 1');
    temp('info', 'Order and item tables reset');
}

redirect('history.php');

// ----------------------------------------------------------------------------