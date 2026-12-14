<?php
require '../_base.php';

$message = '';
$error   = '';

if (is_post()) {
    //verify_csrf();
    $product_id = (int) post('product_id', 0);
    $productQty = (int) post('productQty', 0);
    $price      = (int) post('product_price',0);
    $user_id    = (int) ($_SESSION['user_id'] ?? 0);


    if ($product_id <= 0 || $productQty <= 0) {
        http_response_code(400);
        $error = 'Invalid product or quantity.';
    } elseif($user_id <= 0){
        $checkStmt = $pdo->prepare('SELECT product_id, product_name, stock_quantity FROM products WHERE product_id = ?');
        $checkStmt->execute([$product_id]);
        $product = $checkStmt->fetch();

        if (!$product) {
            http_response_code(404);
            $error = 'Product not found.';
        } else {
            $stockQty   = (int) $product['stock_quantity'];
            $cart       = get_cart();
            $currentQty = (is_array($cart) && isset($cart[$product_id])) ? (int) $cart[$product_id] : 0;
            $newQty     = min(10, $currentQty + $productQty);

            if ($newQty > $stockQty) {
                temp('info', 'Only ' . $stockQty . ' left in stock for ' . $product['product_name'] . '.');
                redirect();
            }

            update_cart($product_id, $newQty);
            temp('info', 'Added ' . $productQty . ' x ' . $product['product_name'] . ' to cart.');
            redirect();

        }
    } else {
        $checkStmt = $pdo->prepare('SELECT product_id, product_name, stock_quantity FROM products WHERE product_id = ?');
        $checkStmt->execute([$product_id]);
        $product = $checkStmt->fetch();

        if (!$product) {
            http_response_code(404);
            $error = 'Product not found.';
        } else {
            //Check whether a current cart item exist
            //If yes, then update, else insert
            $checkStmt = $pdo->prepare('SELECT cart_item_id,quantity FROM cart_items WHERE product_id = ? AND user_id = ?');
            $checkStmt->execute([$product_id,$user_id]);
            $cart = $checkStmt->fetch();
            if($cart){
                $productQty += $cart['quantity']; 
                $cart_item_id = $cart['cart_item_id'];

                $sql = 'UPDATE cart_items SET quantity = :productQty WHERE cart_item_id = :cart_item_id';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'productQty' => $productQty,
                    'cart_item_id' => $cart_item_id
                ]);
            }else{
                $sql = 'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user_id, :product_id, :productQty)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'user_id'    => $user_id,
                    'product_id' => $product_id,
                    'productQty' => $productQty,
                ]);
            }
            $message = 'Added ' . $productQty . ' x ' . $product['product_name'] . ' to cart.';
        }
        temp('info', 'Record inserted');
        redirect();
    }
}
?>

<?php require "../_head.php" ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://code.jquery.com/jquery-4.1.0.min.js" integrity="sha256-hjRvPkFLO1JGZFMXGrzdpG6TlsHDyjp4PQeqLWRcMzk=" crossorigin="anonymous"></script>
</head>
<body>
    <figure>
        <img src="" alt="Cavendish Bananas 1kg" style="display: block;width:100px;height:100px;">
        <figcaption>Cavendish Bananas 1kg</figcaption>
        <form action="" method="post">
            <input type="hidden" name="product_id" value="2">
            <input type="hidden" name="productName">
            <!-- <input type="number" name="productQty" id="productQty" min="1" max="20"> -->
            <select name="productQty" id="productQty">
                <option value=""></option>
                <option value="1">1</option>
                <option value="2">2</option>
                <option value="3">3</option>
                <option value="4">4</option>
                <option value="5">5</option>
                <option value="6">6</option>
                <option value="7">7</option>
            </select>
            <button class="submit">Add</button>
        </form>
    </figure>

    <figure>
        <img src="" alt="Banana" style="display: block;width:100px;height:100px;">
        <figcaption>Cameron Highland Broccoli 500g</figcaption>
        <form action="" method="post">
            <input type="hidden" name="product_id" value="1">
            <input type="hidden" name="product_price" value="20">
            <input type="hidden" name="productName">
            <!-- <input type="number" name="productQty" id="productQty" min="1" max="20"> -->
             <select name="productQty" id="productQty">
                <option value=""></option>
                <option value="1">1</option>
                <option value="2">2</option>
                <option value="3">3</option>
                <option value="4">4</option>
                <option value="5">5</option>
                <option value="6">6</option>
                <option value="7">7</option>
            </select>
            <button class="submit">Add</button>
        </form>
    </figure>

    
</body>
</html>