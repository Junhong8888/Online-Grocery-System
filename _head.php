
<?php

// ============================================================================
// 1. AJAX CART OPERATIONS
// ============================================================================

if (is_post()) {

    $action = post('action', '');

    // Only handle cart AJAX requests here.
    if (in_array($action, ['DELETE', 'UPDATE'], true)) {

        // Clear any buffered output before returning JSON.
        if (ob_get_level()) {
            ob_clean();
        }

        header('Content-Type: application/json; charset=utf-8');

        $user_id = (int) ($_SESSION['user_id'] ?? 0);

        // ------------------------------------------------
        // CSRF Verification
        // ------------------------------------------------

        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);

            echo json_encode([
                'ok' => false,
                'message' => 'Security verification failed. Please refresh the page.'
            ]);

            exit;
        }

        // ------------------------------------------------
        // Member Authorization
        // ------------------------------------------------

        if (!is_member() || $user_id <= 0) {

            http_response_code(403);

            echo json_encode([
                'ok' => false,
                'message' => 'Only members can modify the cart.'
            ]);

            exit;
        }

        $cart_item_id = (int) post('cart_item_id', 0);

        if ($cart_item_id <= 0) {

            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'message' => 'Invalid cart item.'
            ]);

            exit;
        }


        // =================================================
        // DELETE CART ITEM
        // =================================================

        if ($action === 'DELETE') {

            $stmt = $pdo->prepare(
                'DELETE FROM cart_items
                 WHERE cart_item_id = ?
                 AND user_id = ?'
            );

            $stmt->execute([
                $cart_item_id,
                $user_id
            ]);

            if ($stmt->rowCount() === 0) {

                http_response_code(404);

                echo json_encode([
                    'ok' => false,
                    'message' => 'Cart item not found.'
                ]);

                exit;
            }

        }


        // =================================================
        // UPDATE CART ITEM QUANTITY
        // =================================================

        if ($action === 'UPDATE') {

            $quantity = filter_var(
                post('quantity', ''),
                FILTER_VALIDATE_INT
            );

            if ($quantity === false || $quantity < 0) {

                http_response_code(400);

                echo json_encode([
                    'ok' => false,
                    'message' => 'Invalid quantity.'
                ]);

                exit;
            }


            // Retrieve cart item and product information

            $stmt = $pdo->prepare(
                'SELECT
                    ci.cart_item_id,
                    p.price,
                    p.stock_quantity
                 FROM cart_items ci
                 JOIN products p
                    ON p.product_id = ci.product_id
                 WHERE ci.cart_item_id = ?
                 AND ci.user_id = ?'
            );

            $stmt->execute([
                $cart_item_id,
                $user_id
            ]);

            $row = $stmt->fetch();

            if (!$row) {

                http_response_code(404);

                echo json_encode([
                    'ok' => false,
                    'message' => 'Cart item not found.'
                ]);

                exit;
            }


            // Quantity zero means remove the item.

            if ($quantity === 0) {

                $stmt = $pdo->prepare(
                    'DELETE FROM cart_items
                     WHERE cart_item_id = ?
                     AND user_id = ?'
                );

                $stmt->execute([
                    $cart_item_id,
                    $user_id
                ]);

                $subtotal = 0;

            } else {

                // Check available stock.

                if ($quantity > (int) $row['stock_quantity']) {

                    http_response_code(400);

                    echo json_encode([
                        'ok' => false,
                        'message' => 'Only ' .
                            (int) $row['stock_quantity'] .
                            ' units are available.'
                    ]);

                    exit;
                }


                // Update quantity.

                $stmt = $pdo->prepare(
                    'UPDATE cart_items
                     SET quantity = ?
                     WHERE cart_item_id = ?
                     AND user_id = ?'
                );

                $stmt->execute([
                    $quantity,
                    $cart_item_id,
                    $user_id
                ]);

                $subtotal =
                    $quantity * (float) $row['price'];
            }
        }


        // =================================================
        // RECALCULATE CART TOTAL
        // =================================================

        $totalStmt = $pdo->prepare(
            'SELECT COALESCE(
                SUM(ci.quantity * p.price), 0
             )
             FROM cart_items ci
             JOIN products p
                ON p.product_id = ci.product_id
             WHERE ci.user_id = ?'
        );

        $totalStmt->execute([$user_id]);

        $cartTotal = (float) $totalStmt->fetchColumn();


        // =================================================
        // RETURN JSON RESPONSE
        // =================================================

        echo json_encode([
            'ok' => true,

            'quantity' => $quantity ?? null,

            'subtotal' => isset($subtotal)
                ? number_format($subtotal, 2, '.', '')
                : null,

            'cart_total' => number_format(
                $cartTotal,
                2,
                '.',
                ''
            )
        ]);

        exit;
    }
}


// ============================================================================
// 2. FETCH MEMBER CART FROM DATABASE
// ============================================================================

$user_id = (int) ($_SESSION['user_id'] ?? 0);

$carts = [];

if (is_member() && $user_id > 0) {

    $sql = '
        SELECT
            ci.cart_item_id,
            ci.quantity,
            p.product_id,
            p.product_name,
            p.price,
            p.stock_quantity,
            p.product_image

        FROM products p

        JOIN cart_items ci
            ON p.product_id = ci.product_id

        WHERE ci.user_id = ?

        ORDER BY ci.cart_item_id DESC
    ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([$user_id]);

    $carts = $stmt->fetchAll();
}


// ============================================================================
// 3. CALCULATE CART TOTAL
// ============================================================================

$total = 0;

foreach ($carts as $cart) {

    $total +=
        (int) $cart['quantity'] *
        (float) $cart['price'];
}


// ============================================================================
// 4. GENERATE CSRF TOKEN
// ============================================================================

$csrf = csrf_token();

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="/css/style.css">

    <script
        src="https://code.jquery.com/jquery-4.1.0.min.js"
        integrity="sha256-hjRvPkFLO1JGZFMXGrzdpG6TlsHDyjp4PQeqLWRcMzk="
        crossorigin="anonymous">
    </script>

    <script src="/js/app.js" defer></script>

    <title>Willem Mart</title>

</head>


<body>


    <!-- =================================================
         FLASH MESSAGE
    ================================================== -->

    <div id="info"><?= temp('info') ?></div>


    <!-- =================================================
         HEADER NAVIGATION
    ================================================== -->

    <header>

        <nav>

            <!-- Willem Mart Logo -->

            <a href="/index.php" id="logo">
                Willem Mart
            </a>


            <!-- Product Search -->

            <input
                type="search"
                name="searchBar"
                id="searchBar"
                placeholder="Search products..."
            >


            <!-- Shopping Cart Icon -->

            <a id="modalBtn" class="button">

                <img
                    src="/images/cart.png"
                    alt="cart"
                    id="cart"
                >

            </a>


            <!-- =================================================
                 SHOPPING CART MODAL
            ================================================== -->

            <div id="simpleModal" class="modal">

                <div class="modal-content">


                    <!-- Modal Header -->

                    <div class="modal-header">

                        <h4>My Cart</h4>

                        <a class="closeBtn">

                            <img
                                src="/images/cancel.png"
                                alt="close"
                            >

                        </a>

                    </div>


                    <!-- Modal Body -->

                    <div class="modal-body">

                        <?php if (empty($carts)): ?>

                            <p class="empty-cart">
                                Your cart is empty.
                            </p>

                        <?php else: ?>

                            <?php foreach ($carts as $cart): ?>

                                <?php
                                $lineTotal =
                                    (int) $cart['quantity'] *
                                    (float) $cart['price'];
                                ?>

                                <div class="cart_item">


                                    <!-- Product Image -->

                                    <img
                                        src="/products/<?= rawurlencode(basename($cart['product_image'] ?? '')) ?>"
                                        alt="<?= encode($cart['product_name']) ?>"
                                    >


                                    <!-- Product Name -->

                                    <p class="prod_desc">
                                        <?= encode($cart['product_name']) ?>
                                    </p>


                                    <!-- Product Price -->

                                    <p class="prod_price">
                                        <?= number_format(
                                            (float) $cart['price'],
                                            2
                                        ) ?>
                                    </p>


                                    <!-- Quantity and Delete -->

                                    <div id="prod_input">

                                        <div id="option">

                                            <input
                                                type="number"
                                                name="prod_qty"
                                                class="prod_qty"
                                                value="<?= (int) $cart['quantity'] ?>"
                                                min="0"
                                                max="<?= (int) $cart['stock_quantity'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="cart_id"
                                                class="cart_id"
                                                value="<?= (int) $cart['cart_item_id'] ?>"
                                            >

                                            <img
                                                src="/images/delete.png"
                                                alt="delete"
                                                id="del"
                                                class="del_btn"
                                            >

                                        </div>


                                        <!-- Line Total -->

                                        <span class="line-total">

                                            RM<?= number_format(
                                                $lineTotal,
                                                2
                                            ) ?>

                                        </span>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>


                    <!-- =================================================
                         MODAL FOOTER
                    ================================================== -->

                    <div class="modal-footer">

                        <span>

                            Total Payment:

                            <span>
                                RM<span id="cart-total"><?= number_format($total, 2, '.', '') ?></span>
                            </span>

                        </span>


                        <!-- Checkout Button -->

                        <?php if (!empty($carts)): ?>

                            <button
                                type="button"
                                onclick="window.location.href='/order/checkout.php'">
                                Checkout
                            </button>

                        <?php endif; ?>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 AUTHENTICATION BUTTONS
            ================================================== -->

            <div class="auth-buttons">


                <!-- Admin Button -->

                <?php if (is_admin()): ?>

                    <a
                        href="/admin_members.php"
                        class="btn-login">
                        Manage Members
                    </a>

                <?php endif; ?>


                <!-- Logged In User -->

                <?php if (is_logged_in()): ?>

                    <a
                        href="/user/profile.php"
                        class="btn-login">
                        Profile
                    </a>

                    <a
                        href="/logout.php"
                        class="btn-register">
                        Log Out
                    </a>


                <!-- Guest User -->

                <?php else: ?>

                    <a
                        href="/login.php"
                        id="loginBtn"
                        class="btn-login">
                        Log In
                    </a>

                    <a
                        href="/user/register.php"
                        id="registerBtn"
                        class="btn-register">
                        Register
                    </a>

                <?php endif; ?>

            </div>

        </nav>

        
        <div id="simpleModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h4>My Cart</h4>
                    <a class="closeBtn"><img src="images/cancel.png" alt="close"></a>
                </div>
                <div class="modal-body">
                    <div class="cart_item">
                        <img src="" alt="product">
                        <p id="prod_desc">TOMATO 2KG -PEK</p>
                        <p id="prod_price">RM10.50/Each</p>
                        <div id="prod_input">
                            <div id="option">
                                <input type="number" name="prod_qty" id="prod_qty">
                                <img src="images/delete.png" alt="delete" id="del">
                            </div>
                            <span>RM20.50</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <span>Total Payment: <span>RM15</span></span>
                    <button>Checkout</button>
                </div>
            </div>
        </div>
    </header>



    <!-- =================================================
         SHOPPING CART JAVASCRIPT
    ================================================== -->

    <script>

        // ================================================
        // DELETE CART ITEM
        // ================================================

        $(function () {

            $(document).on('click', '.del_btn', function (e) {

                e.preventDefault();
                e.stopPropagation();

                const $btn = $(this);

                const $item = $btn.closest('.cart_item');

                const cartItemId = parseInt(
                    $item.find('.cart_id').val(),
                    10
                );


                if (!cartItemId || $item.data('deleting')) {
                    return;
                }

                $item.data('deleting', true);


                $.ajax({

                    url: '/index.php',

                    method: 'POST',

                    dataType: 'json',

                    data: {

                        action: 'DELETE',

                        cart_item_id: cartItemId,

                        csrf_token: '<?= encode($csrf) ?>'

                    }

                })


                .done(function (res) {

                    if (!res || !res.ok) {

                        $item.data('deleting', false);

                        alert(
                            (res && res.message) ||
                            'Could not remove item.'
                        );

                        return;
                    }


                    // Remove item from popup.

                    $item.fadeOut(150, function () {

                        $(this).remove();


                        if (
                            $('.modal-body .cart_item').length === 0
                        ) {

                            $('.modal-body').html(
                                '<p class="empty-cart">Your cart is empty.</p>'
                            );

                            // Hide checkout if cart becomes empty.

                            $('.modal-footer button').hide();
                        }

                    });


                    // Update total.

                    $('#cart-total').text(res.cart_total);

                })


                .fail(function (jqXHR, textStatus, errorThrown) {

                    $item.data('deleting', false);

                    console.error(
                        'DELETE failed:',
                        jqXHR.status,
                        textStatus,
                        errorThrown,
                        jqXHR.responseText
                    );

                    alert(
                        'Unable to remove product. Please try again.'
                    );

                });

            });

        });



        // ================================================
        // UPDATE CART QUANTITY
        // ================================================

        $(function () {

            $(document).on('change', '.prod_qty', function (e) {

                e.preventDefault();
                e.stopPropagation();

                const $input = $(this);

                const $item = $input.closest('.cart_item');

                const cartItemId = parseInt(
                    $item.find('.cart_id').val(),
                    10
                );

                const quantity = parseInt(
                    $input.val(),
                    10
                );


                if (
                    !$item.length ||
                    !cartItemId ||
                    isNaN(quantity) ||
                    quantity < 0
                ) {
                    return;
                }

                if ($item.data('updating')) {
                    return;
                }

                $item.data('updating', true);


                $.ajax({

                    url: '/index.php',

                    method: 'POST',

                    dataType: 'json',

                    data: {

                        action: 'UPDATE',

                        cart_item_id: cartItemId,

                        quantity: quantity,

                        csrf_token: '<?= encode($csrf) ?>'

                    }

                })


                .done(function (res) {

                    if (!res || !res.ok) {

                        alert(
                            (res && res.message) ||
                            'Could not update item.'
                        );

                        return;
                    }


                    // Quantity zero removes the product.

                    if (res.quantity === 0) {

                        $item.fadeOut(150, function () {

                            $(this).remove();


                            if (
                                $('.modal-body .cart_item').length === 0
                            ) {

                                $('.modal-body').html(
                                    '<p class="empty-cart">Your cart is empty.</p>'
                                );

                                $('.modal-footer button').hide();
                            }

                        });

                    } else {

                        $input.val(res.quantity);


                        // Update product subtotal.

                        if (res.subtotal !== undefined) {

                            $item.find('.line-total').text(
                                'RM' + res.subtotal
                            );

                        }

                    }


                    // Update total payment.

                    if (res.cart_total !== undefined) {

                        $('#cart-total').text(res.cart_total);

                    }

                })


                .fail(function (jqXHR, textStatus, errorThrown) {

                    console.error(
                        'UPDATE failed:',
                        jqXHR.status,
                        textStatus,
                        errorThrown,
                        jqXHR.responseText
                    );

                    alert(
                        'Unable to update quantity. Please try again.'
                    );

                })


                .always(function () {

                    $item.data('updating', false);

                });

            });

        });

    </script>



    <!-- =================================================
         MAIN CONTENT
    ================================================== -->

    <main>
</body>
</html>
