<?php
// user_order_details.php
session_start();
include_once 'includes/utils.php';

header('Content-Type: application/json');

if (!is_user_logged_in()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$conn = get_db_connection();
$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id'] ?? 0);

// Security: Ensure this order actually belongs to the logged-in user!
$check_sql = "SELECT total_amount FROM orders WHERE order_id = ? AND user_id = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Order not found or access denied.']);
    exit;
}
$order_info = $result->fetch_assoc();
$stmt->close();

// Fetch Items
$sql = "SELECT oi.quantity, oi.price_at_purchase, p.name, p.product_image 
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode(['info' => $order_info, 'items' => $items]);
$conn->close();
?>