<?php
// This API handles user registration
// When someone fills the registration form, this code runs

require_once '../config/database.php';

// Only allow POST requests (form submissions)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Only POST method is allowed');
}

// Get the JSON data sent from React
// file_get_contents('php://input') reads the raw data from the request
$input = json_decode(file_get_contents('php://input'), true);

// Extract the data from the request
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';
$role = $input['role'] ?? '';

// VALIDATION: Check if all fields are provided
if (empty($username) || empty($password) || empty($role)) {
    sendResponse(false, 'All fields are required');
}

// Validate username length (must be at least 3 characters)
if (strlen($username) < 3) {
    sendResponse(false, 'Username must be at least 3 characters');
}

// Validate password length (must be at least 6 characters)
if (strlen($password) < 6) {
    sendResponse(false, 'Password must be at least 6 characters');
}

// Validate role (must be one of the allowed values)
$allowedRoles = ['student', 'teacher', 'staff', 'admin'];
if (!in_array($role, $allowedRoles)) {
    sendResponse(false, 'Invalid role selected');
}

// Check if username already exists
try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->fetch()) {
        sendResponse(false, 'Username already exists');
    }
} catch (PDOException $e) {
    sendResponse(false, 'Error checking username: ' . $e->getMessage());
}

// Hash the password for security
// NEVER store plain text passwords!
// password_hash creates a secure, one-way encryption
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert the new user into the database
try {
    $stmt = $pdo->prepare(
        "INSERT INTO users (username, password, role) VALUES (?, ?, ?)"
    );
    $stmt->execute([$username, $hashedPassword, $role]);
    
    // Get the ID of the newly created user
    $userId = $pdo->lastInsertId();
    
    // Send success response
    sendResponse(true, 'Registration successful', [
        'user_id' => $userId,
        'username' => $username,
        'role' => $role
    ]);
    
} catch (PDOException $e) {
    sendResponse(false, 'Registration failed: ' . $e->getMessage());
}
?>