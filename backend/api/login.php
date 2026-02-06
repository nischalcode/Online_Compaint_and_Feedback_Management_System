<?php
// This API handles user login
// It checks if username and password are correct

require_once '../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Only POST method is allowed');
}

// Get the JSON data from React
$input = json_decode(file_get_contents('php://input'), true);

$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';

// Validate input
if (empty($username) || empty($password)) {
    sendResponse(false, 'Username and password are required');
}

// Find the user in the database
try {
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    // If user doesn't exist
    if (!$user) {
        sendResponse(false, 'Invalid username or password');
    }
    
    // Verify the password
    // password_verify compares the entered password with the hashed one
    if (!password_verify($password, $user['password'])) {
        sendResponse(false, 'Invalid username or password');
    }
    
    // Login successful!
    // Send back user data (except password)
    sendResponse(true, 'Login successful', [
        'user_id' => $user['id'],
        'username' => $user['username'],
        'role' => $user['role']
    ]);
    
} catch (PDOException $e) {
    sendResponse(false, 'Login failed: ' . $e->getMessage());
}
?>