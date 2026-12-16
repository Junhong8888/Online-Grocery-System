<?php
include '../_base.php';

// ----------------------------------------------------------------------------

if (is_post()) {
    $pdo->query('
        DELETE FROM `order_items`;
        DELETE FROM `orders`;
        ALTER TABLE `orders` AUTO_INCREMENT = 1;
    ');
    temp('info', 'Order and item tables reset');
}

redirect('history.php');

// ----------------------------------------------------------------------------