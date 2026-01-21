<?php
// product_action.php (Handles INSERT, UPDATE, DELETE)
session_start();
// Perform admin/login check


$servername = "localhost:3306";
$username = "root"; 
$password = "Asdasfssdafsadfadas123!";     
$dbname = "webappdata";

$conn = new mysqli($servername, $username, $password, $dbname);

$action = $_REQUEST['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid action.'];

switch ($action) {
    case 'insert':
    case 'update':
        $product_id = $_POST['product_id'] ?? null;
        $name = $_POST['name'];
        $price = $_POST['price'];
        $stock = $_POST['stock_quantity'];
        $desc = $_POST['description'];
        $product_image = $_POST['product_image'];


        if ($action == 'insert') {
            $sql = "INSERT INTO products (name, price, stock_quantity, description, product_image) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sdiss", $name, $price, $stock, $desc, $product_image);
        } else { // update
            $product_id = $_POST['product_id'] ?? $_POST['id'] ?? null;
            $sql = "UPDATE products SET name=?, price=?, stock_quantity=?, description=?, product_image=? WHERE product_id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sdissi", $name, $price, $stock, $desc, $product_image, $product_id);
        }

        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Product ' . $action . 'ed successfully.'];
        } else {
            $response = ['success' => false, 'message' => 'Database Error: ' . $stmt->error];
        }
        $stmt->close();
        break;

    case 'delete':
        // Check for BOTH 'product_id' AND 'id'
        $product_id = $_POST['product_id'] ?? $_POST['id'] ?? null;

        if($product_id) {
            $sql = "DELETE FROM products WHERE product_id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $product_id);

            try {
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Product deleted successfully.'];
                } else {
                    $response = ['success' => false, 'message' => 'Database Error: ' . $stmt->error];
                }
            } catch (mysqli_sql_exception $e) {
                // Error 1451 is the MySQL code for "Foreign Key Constraint Fails"
                if ($e->getCode() == 1451) {
                    $response = ['success' => false, 'message' => 'Cannot delete: This product is part of an existing customer order.'];
                } else {
                    $response = ['success' => false, 'message' => 'System Error: ' . $e->getMessage()];
                }
            }
            $stmt->close();
        } else {
            $response = ['success' => false, 'message' => 'No Product ID provided.'];
        }
        break;
}

header('Content-Type: application/json');
echo json_encode($response);
$conn->close();
?>