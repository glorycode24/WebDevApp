<?php
// admin_order_status.php
session_start();
include_once 'includes/utils.php';

header('Content-Type: application/json');

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = get_db_connection();

$order_id = $_POST['order_id'] ?? null;
$new_status = $_POST['status'] ?? null;

if (!$order_id || !$new_status) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
    exit;
}

try {
    $conn->begin_transaction();

    // 1. Get Current Status
    $stmt = $conn->prepare("SELECT order_status FROM orders WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $current_status = $stmt->get_result()->fetch_assoc()['order_status'];
    $stmt->close();

    // 2. LOGIC: Handle Stock Restoration
    // If we are cancelling an order that wasn't already cancelled, return stock.
    if ($new_status === 'Cancelled' && $current_status !== 'Cancelled') {
        
        // Get items in this order
        $items_sql = "SELECT product_id, quantity FROM order_items WHERE order_id = ?";
        $items_stmt = $conn->prepare($items_sql);
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $result = $items_stmt->get_result();

        // Prepare restock query
        $restock_stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE product_id = ?");

        while ($item = $result->fetch_assoc()) {
            $restock_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
            $restock_stmt->execute();
        }
        $items_stmt->close();
        $restock_stmt->close();
    }
    // NOTE: If you wanted to handle "Un-cancelling" (Cancelled -> Pending), you would deduct stock here. 
    // For simplicity, let's assume once Cancelled, it stays Cancelled or requires manual stock adjustment if re-opened.

    // 3. Update Status
    $update_stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
    $update_stmt->bind_param("si", $new_status, $order_id);
    
    if ($update_stmt->execute()) {
        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Order updated to $new_status."]);
    } else {
        throw new Exception("Failed to update status.");
    }

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>