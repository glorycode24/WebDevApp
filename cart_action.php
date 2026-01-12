<?php
// cart_action.php - Handles adding/updating items in the user's cart

session_start();

include_once 'includes/utils.php';
// Set JSON header for the response
header('Content-Type: application/json');
$conn = get_db_connection();

// Security check: Must be logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die(json_encode(["success" => false, "message" => "You must be logged in to modify your cart."]));
}

// --- Retrieve required data ---
$user_id = $_SESSION['user_id']; 
$action = $_GET['action'] ?? ''; 
$product_id = $_POST['product_id'] ?? null;
$quantity = $_POST['quantity'] ?? null;

if (empty($product_id) || !is_numeric($product_id)) {
    http_response_code(400);
    die(json_encode(["success" => false, "message" => "Invalid product ID."]));
}

// Convert quantity to a safe integer, minimum of 1
if (empty($quantity) || !is_numeric($quantity)) {
    $quantity = 1; 
} else {
    $quantity = max(1, (int)$quantity); 
}

// --- NEW: Fetch Product Stock First ---
$sql_prod = "SELECT name, stock_quantity FROM products WHERE product_id = ?";
$stmt_prod = $conn->prepare($sql_prod);
$stmt_prod->bind_param("i", $product_id);
$stmt_prod->execute();
$result_prod = $stmt_prod->get_result();
$product_data = $result_prod->fetch_assoc();
$stmt_prod->close();

if (!$product_data) {
    http_response_code(404);
    die(json_encode(["success" => false, "message" => "Product not found."]));
}

$stock_available = (int)$product_data['stock_quantity'];
$product_name = $product_data['name'];


// --- Handle Actions ---
if ($action === 'add') {
    // Check if the product already exists in the cart for this user
    $sql_check = "SELECT quantity FROM carts WHERE user_id = ? AND product_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $user_id, $product_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($row = $result_check->fetch_assoc()) {
        // SCENARIO 1: Product ALREADY in cart
        $current_cart_qty = (int)$row['quantity'];
        $new_quantity = $current_cart_qty + $quantity;

        // --- VALIDATION: Check against stock ---
        if ($new_quantity > $stock_available) {
            echo json_encode([
                "success" => false, 
                "message" => "Stock Limit Reached: We only have $stock_available of '$product_name'. You already have $current_cart_qty in your cart."
            ]);
            exit;
        }

        // Proceed to Update
        $sql_update = "UPDATE carts SET quantity = ? WHERE user_id = ? AND product_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("iii", $new_quantity, $user_id, $product_id);
        
        if ($stmt_update->execute()) {
            echo json_encode([
                "success" => true, 
                "message" => "Cart updated! You now have $new_quantity of '$product_name'.", 
                "new_quantity" => $new_quantity,
                "total_items" => get_cart_item_count()
            ]);
        } else {
            error_log("Cart Update Error: " . $conn->error);
            echo json_encode(["success" => false, "message" => "Server error updating cart."]);
        }
        $stmt_update->close();

    } else {
        // SCENARIO 2: Product NOT in cart yet
        
        // --- VALIDATION: Check against stock ---
        if ($quantity > $stock_available) {
            echo json_encode([
                "success" => false, 
                "message" => "Stock Limit Reached: We only have $stock_available of '$product_name' available."
            ]);
            exit;
        }

        // Proceed to Insert
        $sql_insert = "INSERT INTO carts (user_id, product_id, quantity) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iii", $user_id, $product_id, $quantity);
        
        if ($stmt_insert->execute()) {
            echo json_encode([
                "success" => true, 
                "message" => "Added '$product_name' to your cart.",
                "total_items" => get_cart_item_count()
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Server error adding to cart."]);
        }
        $stmt_insert->close();
    }
    $stmt_check->close();

} else if ($action === 'update') {
    // This handles the +/- buttons on the Cart page
    // For 'update', $quantity is the FINAL desired amount, not an addition
    
    if ($quantity > $stock_available) {
        echo json_encode([
            "success" => false, 
            "message" => "We only have $stock_available items left.",
            "new_quantity" => $stock_available, // Tell frontend to revert to max stock
            "total_items" => get_cart_item_count()
        ]);
        exit;
    }

    $sql_update = "UPDATE carts SET quantity = ? WHERE user_id = ? AND product_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("iii", $quantity, $user_id, $product_id);

    if ($stmt_update->execute()) {
        echo json_encode([
            "success" => true, 
            "message" => "Quantity updated.", 
            "new_quantity" => $quantity,
            "total_items" => get_cart_item_count()
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Update failed."]);
    }
    $stmt_update->close();

} else if ($action === 'remove') {
    // Existing logic for remove...
    $sql_del = "DELETE FROM carts WHERE user_id = ? AND product_id = ?";
    $stmt_del = $conn->prepare($sql_del);
    $stmt_del->bind_param("ii", $user_id, $product_id);
    if ($stmt_del->execute()) {
        echo json_encode(["success" => true, "message" => "Item removed.", "total_items" => get_cart_item_count()]);
    } else {
        echo json_encode(["success" => false, "message" => "Remove failed."]);
    }
    $stmt_del->close();

} else {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid action."]);
}

$conn->close();
?>