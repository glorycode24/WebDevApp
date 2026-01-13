<?php
// profile_update.php
session_start();
include_once 'includes/utils.php';

header('Content-Type: application/json');

if (!is_user_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = get_db_connection();
$user_id = $_SESSION['user_id'];

// 1. Get Input
$firstName = $_POST['first_name'] ?? '';
$lastName = $_POST['last_name'] ?? '';
$contact = $_POST['contact_number'] ?? '';
$address = $_POST['home_address'] ?? '';
$newPassword = $_POST['new_password'] ?? '';

// 2. Validation
if (empty($firstName) || empty($lastName) || empty($contact) || empty($address)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

try {
    // 3. Update Basic Info
    $sql = "UPDATE users SET first_name=?, last_name=?, contact_number=?, home_address=? WHERE user_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $firstName, $lastName, $contact, $address, $user_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update profile.");
    }
    $stmt->close();

    // 4. Update Password (if provided)
    if (!empty($newPassword)) {
        if (strlen($newPassword) < 6) {
            throw new Exception("Password must be at least 6 characters.");
        }
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $pwd_stmt = $conn->prepare("UPDATE users SET hashed_password=? WHERE user_id=?");
        $pwd_stmt->bind_param("si", $hash, $user_id);
        $pwd_stmt->execute();
        $pwd_stmt->close();
    }

    // Update Session Name if changed
    $_SESSION['user_name'] = $firstName;

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>