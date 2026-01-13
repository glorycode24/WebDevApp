<?php
// admin_order_api.php

// 1. Suppress Errors & Buffer Output (Prevents "JSON Parse Error")
error_reporting(0); 
ini_set('display_errors', 0);
ob_start();

session_start();
header('Content-Type: application/json');

include_once 'includes/utils.php';

$conn = get_db_connection();

// 2. Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    ob_clean();
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    // 3. GET SINGLE ORDER DETAILS (for "View Items" modal)
    if (isset($_GET['order_id'])) {
        $order_id = intval($_GET['order_id']); // Sanitize ID
        
        // Fetch Items
        $sql = "SELECT oi.quantity, oi.price_at_purchase, p.name, p.product_image 
                FROM order_items oi
                JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Fetch Order Info
        $sql2 = "SELECT shipping_address, payment_method, total_amount, order_status FROM orders WHERE order_id = ?";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->bind_param("i", $order_id);
        $stmt2->execute();
        $info = $stmt2->get_result()->fetch_assoc();
        
        // Output Clean JSON
        ob_clean(); 
        echo json_encode(['info' => $info, 'items' => $items]);
        exit;
    }

    // 4. GET ALL ORDERS (for the main table)
    $sql = "SELECT o.order_id, o.created_at, o.total_amount, o.order_status, u.first_name, u.last_name 
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            ORDER BY o.created_at DESC";

    $result = $conn->query($sql);
    
    // Check if query failed
    if (!$result) {
        throw new Exception("Query Failed: " . $conn->error);
    }

    $data = [];
    while ($row = $result->fetch_assoc()) {
        // Format the date nicely for JS (optional)
        $data[] = $row;
    }

    // Output Clean JSON
    ob_clean();
    echo json_encode(['data' => $data]);

} catch (Exception $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>