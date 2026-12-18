<?php
    $user_id = (int) ($_SESSION['user_id'] ?? 0);

    // Helper: recalculate total for guest session cart [product_id => qty] or member DB cart
    $getCartTotal = function (PDO $pdo, int $uid): float {
        if ($uid > 0) {
            $st = $pdo->prepare(
                'SELECT COALESCE(SUM(ci.quantity * p.price), 0)
                 FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
                 WHERE ci.user_id = ?'
            );
            $st->execute([$uid]);
            return (float) $st->fetchColumn();
        }
        $cart = get_cart();
        if (!is_array($cart) || empty($cart)) return 0.0;
        $ids = array_map('intval', array_keys($cart));
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st  = $pdo->prepare("SELECT product_id, price FROM products WHERE product_id IN ($in)");
        $st->execute($ids);
        $prices = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        $sum = 0.0;
        foreach ($cart as $pid => $qty) {
            if (isset($prices[(int) $pid])) $sum += ((int) $qty) * ((float) $prices[(int) $pid]);
        }
        return $sum;
    };

    if (is_post()) {
        $action = post('action', '');

        if ($action === 'DELETE') {
            if (ob_get_level()) ob_clean();
            header('Content-Type: application/json; charset=utf-8');

            $cart_item_id = (int) post('cart_item_id', 0);
            if ($cart_item_id <= 0) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'message' => 'Invalid cart item.']);
                exit;
            }

            if ($user_id <= 0) {
                update_cart($cart_item_id, 0); // here cart_item_id is product_id for guest
            } else {
                $rm_stat = $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?');
                $rm_stat->execute([$cart_item_id, $user_id]);
            }

            http_response_code(200);
            echo json_encode([
                'ok'         => true,
                'cart_total' => number_format($getCartTotal($pdo, $user_id), 2, '.', '')
            ]);
            exit;
        }

        if ($action === 'UPDATE') {
            if (ob_get_level()) ob_clean();
            header('Content-Type: application/json; charset=utf-8');

            $cart_item_id = (int) post('cart_item_id', 0);
            $quantity     = (int) post('quantity', -1);

            if ($cart_item_id <= 0 || $quantity < 0) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'message' => 'Invalid cart item or quantity.']);
                exit;
            }

            if ($user_id <= 0) {
                // For guests, cart_item_id holds product_id
                $st = $pdo->prepare('SELECT price, stock_quantity FROM products WHERE product_id = ?');
                $st->execute([$cart_item_id]);
                $prod = $st->fetch();
                if (!$prod) {
                    http_response_code(404);
                    echo json_encode(['ok' => false, 'message' => 'Product not found.']);
                    exit;
                }
                if ($quantity > (int) $prod['stock_quantity']) {
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'message' => 'Only ' . (int) $prod['stock_quantity'] . ' left in stock.']);
                    exit;
                }
                update_cart($cart_item_id, $quantity);
                $actualQty = (int) (get_cart()[$cart_item_id] ?? 0);
                $subtotal  = $actualQty * (float) $prod['price'];
            } else {
                $itemStmt = $pdo->prepare(
                    'SELECT ci.cart_item_id, p.price, p.stock_quantity
                     FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
                     WHERE ci.cart_item_id = ? AND ci.user_id = ?'
                );
                $itemStmt->execute([$cart_item_id, $user_id]);
                $row = $itemStmt->fetch();

                if (!$row) {
                    http_response_code(404);
                    echo json_encode(['ok' => false, 'message' => 'Cart item not found.']);
                    exit;
                }

                if ($quantity === 0) {
                    $delStmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?');
                    $delStmt->execute([$cart_item_id, $user_id]);
                    $subtotal = 0.0;
                } else {
                    if ($quantity > (int) $row['stock_quantity']) {
                        http_response_code(400);
                        echo json_encode(['ok' => false, 'message' => 'Only ' . (int) $row['stock_quantity'] . ' left in stock.']);
                        exit;
                    }
                    $updStmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ? AND user_id = ?');
                    $updStmt->execute([$quantity, $cart_item_id, $user_id]);
                    $subtotal = $quantity * (float) $row['price'];
                }
                $actualQty = $quantity;
            }

            http_response_code(200);
            echo json_encode([
                'ok'         => true,
                'quantity'   => $actualQty,
                'subtotal'   => number_format($subtotal, 2, '.', ''),
                'cart_total' => number_format($getCartTotal($pdo, $user_id), 2, '.', '')
            ]);
            exit;
        }
    }

    // Fetch cart items: DB for members, $_SESSION['cart'] for guests
    $carts = [];
    if ($user_id > 0) {
        $sql = 'SELECT ci.cart_item_id, ci.quantity, p.product_id, p.product_name, p.price, p.stock_quantity, p.product_image
                FROM products p JOIN cart_items ci ON p.product_id = ci.product_id
                WHERE ci.user_id = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        $carts = $stmt->fetchAll();
    } else {
        $sessionCart = get_cart();
        if (is_array($sessionCart) && !empty($sessionCart)) {
            // Normalize keys to positive integers
            $normalized = [];
            foreach ($sessionCart as $k => $v) {
                $pid = (int) $k;
                $qty = is_array($v) ? (int) ($v['quantity'] ?? 0) : (int) $v;
                if ($pid > 0 && $qty > 0) {
                    $normalized[$pid] = min(10, $qty);
                }
            }

            if (!empty($normalized)) {
                $ids = array_keys($normalized);
                $in  = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $pdo->prepare(
                    "SELECT product_id, product_name, price, stock_quantity, product_image
                     FROM products
                     WHERE product_id IN ($in)"
                );
                $stmt->execute($ids);
                foreach ($stmt->fetchAll() as $row) {
                    $pid = (int) $row['product_id'];
                    $qty = $normalized[$pid] ?? 0;
                    if ($qty > 0) {
                        $row['cart_item_id'] = $pid;
                        $row['quantity']     = $qty;
                        $carts[] = $row;
                    }
                }
            }
        }
    }

    $cartCount = 0;
    foreach ($carts as $cart) {
        $cartCount += (int) $cart['quantity'];
    }

    $total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken ?? ($_SESSION['csrf_token'] ?? '')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css">
    <script src="https://code.jquery.com/jquery-4.1.0.min.js" integrity="sha256-hjRvPkFLO1JGZFMXGrzdpG6TlsHDyjp4PQeqLWRcMzk=" crossorigin="anonymous"></script>
    <script src="/js/app.js" defer></script>
    <title>Willem Mart</title>
</head>
<body>
    <!-- Flash message -->
    <div id="info"><?= temp('info') ?></div>

   <header>
        <nav>
            <a href="/index.php" id="logo">Willem Mart</a>
            <!-- Global Product Search: works from every page -->
            <form id="headerSearchForm" action="/product/list.php" method="get">
                <input
                    type="search"
                    name="search"
                    id="searchBar"
                    value="<?= encode(get('search', '')) ?>"
                    placeholder="Search products..."
                    aria-label="Search products"
                >
            </form>

            <?php if (!is_admin()): ?>
            <a id="modalBtn" class="button cart-trigger" aria-label="Open shopping cart">
                <img src="/images/cart.png" alt="cart" id="cart">
                <span id="cart-count" class="cart-badge<?= $cartCount === 0 ? ' is-empty' : '' ?>">
                    <?= (int) $cartCount ?>
                </span>
            </a>
            <?php endif; ?>

            <!-- Shopping Cart Modal -->
            <div id="simpleModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4>My Cart</h4>
                        <a class="closeBtn"><img src="/images/cancel.png" alt="close"></a>
                    </div>
                    <div class="modal-body">
                        <?php foreach ($carts as $cart): ?>
                        <?php $total += ($cart['quantity'] * $cart['price']); ?>
                        <div class="cart_item">
                            <img src="/products/<?= htmlspecialchars($cart['product_image']) ?>" alt="<?= htmlspecialchars($cart['product_image']) ?>">
                            <p class="prod_desc"><?= htmlspecialchars($cart['product_name']) ?></p>
                            <p class="prod_price"><?= htmlspecialchars($cart['price']) ?></p>
                            <div id="prod_input">
                                <div id="option">
                                    <input type="number" name="prod_qty" class="prod_qty" value="<?= (int) $cart['quantity'] ?>">
                                    <input type="hidden" name="cart_id" class="cart_id" value="<?= (int) $cart['cart_item_id'] ?>">
                                    <img src="/images/delete.png" alt="delete" id="del" class="del_btn">
                                </div>
                                <span class="line-total">RM<?= htmlspecialchars(number_format(($cart['quantity'] * $cart['price']),2)) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="modal-footer">
                        <span>Total Payment: <span>RM<span id="cart-total"><?= number_format($total, 2, '.', '') ?></span></span></span>
                        <?php if ($user_id > 0): ?>
                            <button data-get="/order/checkout.php">Checkout</a></button>
                        <?php else: ?>
                            <a href="/login.php" class="btn-login">Log in to Checkout</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Authenticate Button -->
            <div class="auth-buttons">
                <?php if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
                    <a href="/admin/admin_members.php" class="btn-login" style="display: none;">Manage Members</a>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="/user/profile.php" class="btn-login" style="display: none;">Profile</a>
                    <?php if(is_member()): ?>
                        <a href="/user/wishlist.php" class="btn-register">
                            ♥ Wishlist
                        </a>
                    <?php endif; ?>
                    <a href="/logout.php" class="btn-register">Log Out</a>
                <?php else: ?>
                    <a href="/login.php" id="loginBtn" class="btn-login">Log In</a>
                    <a href="/user/register.php" id="registerBtn" class="btn-register">Register</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    
    <script>
        const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';

        $(function () {
            $(document).on('click', '.del_btn', function (e) {
                e.preventDefault();
                e.stopPropagation();

                const $btn = $(this);
                const $item = $btn.closest('.cart_item');
                const cartItemId = parseInt($item.find('.cart_id').val(), 10);

                if (!cartItemId || $item.data('deleting')) return;
                $item.data('deleting', true);

                $.ajax({
                    url: '',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'DELETE',
                        cart_item_id: cartItemId,
                        csrf_token: csrfToken
                    }
                })
                .done(function (res) {
                    if (!res || !res.ok) {
                        $item.data('deleting', false);
                        alert((res && res.message) || 'Could not remove item.');
                        return;
                    }

                    $item.fadeOut(150, function () {
                        $(this).remove();
                        if ($('.modal-body .cart_item').length === 0) {
                            $('.modal-body').html('<p class="empty-cart">Your cart is empty.</p>');
                        }
                    });
                    
                    $('#subtotal').text(res.subtotal);
                    $('#cart-total').text(res.cart_total);
                })
                .fail(function (jqXHR, textStatus, errorThrown) {
                    $item.data('deleting', false);
                    console.error('POST failed:', jqXHR.status, textStatus, errorThrown, jqXHR.responseText);
                });
            });
        });

        $(function () {
            $(document).on('change', '.prod_qty', function (e) {
                e.preventDefault();
                e.stopPropagation();

                const $input = $(this);
                const $item = $input.closest('.cart_item');
                const cartItemId = parseInt($item.find('.cart_id').val(), 10);
                const quantity = parseInt($input.val(), 10);

                if (!$item.length || !cartItemId || isNaN(quantity) || quantity < 0) return;
                if ($item.data('updating')) return;

                $item.data('updating', true);

                $.ajax({
                    url: '',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'UPDATE',
                        cart_item_id: cartItemId,
                        quantity: quantity,
                        csrf_token: csrfToken
                    }
                })
                .done(function (res) {
                    if (!res || !res.ok) {
                        alert((res && res.message) || 'Could not update item.');
                        return;
                    }

                    if (res.quantity === 0) {
                        $item.fadeOut(150, function () {
                            $(this).remove();
                            if ($('.modal-body .cart_item').length === 0) {
                                $('.modal-body').html('<p class="empty-cart">Your cart is empty.</p>');
                            }
                        });
                    } else {
                        $input.val(res.quantity);
                        if (res.subtotal !== undefined) {
                            $item.find('.line-total').text('RM' + res.subtotal);
                        }
                    }

                    if (res.cart_total !== undefined) {
                        $('#cart-total').text(res.cart_total);
                    }
                })
                .fail(function (jqXHR, textStatus, errorThrown) {
                    console.error('POST failed:', jqXHR.status, textStatus, errorThrown, jqXHR.responseText);
                })
                .always(function () {
                    $item.data('updating', false);
                });
            });
        });

        function refreshCartBadge() {
            let totalQty = 0;
            $('.modal-body .cart_item .prod_qty').each(function () {
                const qty = parseInt($(this).val(), 10) || 0;
                if (qty > 0) totalQty += qty;
            });

            const $badge = $('#cart-count');
            $badge.text(totalQty);
            $badge.toggleClass('is-empty', totalQty === 0);
        }
    </script>

    <main>