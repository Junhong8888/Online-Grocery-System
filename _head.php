<?php 
    //Fetch user cart item from database    
    $user_id = (int)($_SESSION['user_id'] ?? 0);
    $sql = 'SELECT ci.cart_item_id,ci.quantity,p.product_name,p.price,p.stock_quantity,p.product_image 
            FROM products p JOIN cart_items ci ON p.product_id = ci.product_id
            WHERE ci.user_id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $carts = $stmt->fetchAll();
    //var_dump($cart_item);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-4.1.0.min.js" integrity="sha256-hjRvPkFLO1JGZFMXGrzdpG6TlsHDyjp4PQeqLWRcMzk=" crossorigin="anonymous"></script>
    <script src="js/app.js" defer></script>
    <title>Willem Mart</title>
</head>
<body>
   <header>
        <nav>
            <a href="index.php" id="logo">Willem Mart</a>
            <input type="search" name="searchBar" id="searchBar" placeholder="Search products...">
            <a id="modalBtn" class="button"><img src="images/cart.png" alt="cart" id="cart"></a>

            
            <!-- Shopping Cart Modal  -->
            <div id="simpleModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4>My Cart</h4>
                        <a class="closeBtn"><img src="images/cancel.png" alt="close"></a>
                    </div>
                    <div class="modal-body">
                        <?php foreach($carts as $cart): ?>
                        <div class="cart_item">
                            <img src="images/<?= htmlspecialchars($cart['product_image']) ?>" alt="<?= htmlspecialchars($cart['product_image']) ?>">
                            <p id="prod_desc"><?= htmlspecialchars($cart['product_name']) ?></p>
                            <p id="prod_price"><?= htmlspecialchars($cart['price']) ?></p>
                            <div id="prod_input">
                                <div id="option">
                                    <input type="number" name="prod_qty" id="prod_qty" value="<?= htmlspecialchars($cart['quantity']) ?>">
                                    <img src="images/delete.png" alt="delete" id="del">
                                </div>
                                <span>RM<?= htmlspecialchars(number_format(($cart['quantity'] * $cart['price']),2)) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="modal-footer">
                        <span>Total Payment: <span>RM15</span></span>
                        <button>Checkout</button>
                    </div>
                </div>
            </div>


            <!-- Authenticate Button -->
            <div class="auth-buttons">
                <?php if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
                    <a href="admin_members.php" class="btn-login">Manage Members</a>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php" class="btn-login">Profile</a>
                    <a href="logout.php" class="btn-register">Log Out</a>
                <?php else: ?>
                    <a href="login.php" id="loginBtn" class="btn-login">Log In</a>
                    <a href="register.php" id="registerBtn" class="btn-register">Register</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main>
