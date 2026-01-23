<?php
// CRITICAL: Always start a session before setting session variables
session_start();

include_once 'includes/utils.php';
// --- CRITICAL: Call the get_db_connection function to establish $conn ---
$conn = get_db_connection();

// Check if $conn was successfully established
if ($conn === null) { 
    ob_clean(); 
    http_response_code(500); 
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed." 
    ]));
}

// Ensure character set is set for the connection
$conn->set_charset("utf8mb4");

// 1. Get and sanitize input
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$plain_password = filter_input(INPUT_POST, 'password', FILTER_SANITIZE_STRING); // Note: FILTER_SANITIZE_STRING is deprecated in PHP 8.1+, but works for now. 

if (empty($email) || empty($plain_password)) {
    http_response_code(400);
    die("Email and password are required.");
}

// 2. Prepare the SQL to find the user by email
$sql = "SELECT user_id, first_name, hashed_password FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    $hashed_password = $user['hashed_password'];

    // 3. Verify the password
    if (password_verify($plain_password, $hashed_password)) {
        
        // 4. Success: Start the session and store user info
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['first_name'];
        $_SESSION['logged_in'] = true;
        
        echo "success"; // Send success message back to AJAX

    } else {
        // Failure: Password mismatch
        // This is what will show up now instead of the "DEBUG FAIL" message
        echo "Invalid email or password."; 
    }
} else {
    // Failure: User not found
    echo "Invalid email or password.";
}

$stmt->close();
$conn->close();
?>