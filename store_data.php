<?php
// store_data.php

include_once 'includes/utils.php';

// 1. Establish Database Connection
$conn = get_db_connection();
if ($conn === null) {
    http_response_code(500);
    die("Server Error: Database connection failed.");
}

// 2. Get and Sanitize Input
$firstName = filter_input(INPUT_POST, 'firstName', FILTER_SANITIZE_STRING);
$lastName = filter_input(INPUT_POST, 'lastName', FILTER_SANITIZE_STRING);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$homeAddress = filter_input(INPUT_POST, 'homeAddress', FILTER_SANITIZE_STRING);
$registerContact = filter_input(INPUT_POST, 'registerContact', FILTER_SANITIZE_STRING);
$plainPassword = isset($_POST['password']) ? trim($_POST['password']) : '';

// 3. Validation
if (
    empty($firstName) ||
    empty($lastName) ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) || 
    empty($homeAddress) ||
    empty($registerContact) ||
    empty($plainPassword)
) {
    http_response_code(400);
    die("Error: Please fill in all required fields correctly.");
}

// --- FIX 1: CHECK IF EMAIL ALREADY EXISTS ---
$checkSql = "SELECT user_id FROM users WHERE email = ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    // Email found! Stop here.
    echo "Error: This email address is already registered. Please log in instead.";
    $checkStmt->close();
    $conn->close();
    exit(); 
}
$checkStmt->close();

// 4. Hash Password
$hashed_password = password_hash($plainPassword, PASSWORD_DEFAULT);

// 5. Insert New User
$sql = "INSERT INTO users (first_name, last_name, email, home_address, contact_number, hashed_password) VALUES (?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Error preparing database statement: " . $conn->error);
}

$stmt->bind_param(
    "ssssss", 
    $firstName, 
    $lastName, 
    $email, 
    $homeAddress, 
    $registerContact, 
    $hashed_password
);

if ($stmt->execute()) {
    echo "success";
} else {
    // --- FIX 2: Handle "Data too long" errors ---
    if (strpos($stmt->error, "Data too long") !== false) {
        echo "Error: Your email address or name is too long for our system.";
    } else {
        echo "Database Error: " . $stmt->error;
    }
}

$stmt->close();
$conn->close();
?>