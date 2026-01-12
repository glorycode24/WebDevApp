<?php
// place_order.php
include_once 'includes/utils.php';
session_start();
header('Content-Type: application/json');

if (!is_user_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$conn = get_db_connection();
$user_id = $_SESSION['user_id'];
$address = $_POST['address'] ?? '';
$payment = $_POST['paymentMethod'] ?? 'Credit Card';

if (empty($address)) {
    echo json_encode(['success' => false, 'message' => 'Shipping address is required.']);
    exit;
}

try {
    // 1. Start Transaction (Ensures everything happens or nothing happens)
    $conn->begin_transaction();

    // 2. Get Cart Items
    $cart_sql = "SELECT c.product_id, c.quantity, p.price, p.stock_quantity, p.name 
                 FROM carts c JOIN products p ON c.product_id = p.product_id 
                 WHERE c.user_id = ?";
    $stmt = $conn->prepare($cart_sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (empty($cart_items)) {
        throw new Exception("Your cart is empty.");
    }

    // 3. Calculate Total & Check Stock
    $total_amount = 0;
    foreach ($cart_items as $item) {
        if ($item['quantity'] > $item['stock_quantity']) {
            throw new Exception("Not enough stock for " . $item['name']);
        }
        $total_amount += ($item['price'] * $item['quantity']);
    }

    // 4. Create Order
    $order_sql = "INSERT INTO orders (user_id, total_amount, payment_method, shipping_address) VALUES (?, ?, ?, ?)";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("idss", $user_id, $total_amount, $payment, $address);
    if (!$order_stmt->execute()) {
        throw new Exception("Failed to create order.");
    }
    $order_id = $conn->insert_id; // Get the new Order ID
    $order_stmt->close();

    // 5. Insert Order Items & Update Stock
    $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)";
    $stock_sql = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?";
    
    $item_stmt = $conn->prepare($item_sql);
    $stock_stmt = $conn->prepare($stock_sql);

    foreach ($cart_items as $item) {
        // Add to order_items
        $item_stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
        $item_stmt->execute();

        // Deduct Stock
        $stock_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
        $stock_stmt->execute();
    }
    $item_stmt->close();
    $stock_stmt->close();

    // 6. Clear User's Cart
    $clear_cart = $conn->prepare("DELETE FROM carts WHERE user_id = ?");
    $clear_cart->bind_param("i", $user_id);
    $clear_cart->execute();
    $clear_cart->close();

    // 7. Commit Transaction
    $conn->commit();

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $conn->rollback(); // Undo changes if something failed
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>