<?php
// This file creates a connection to our MySQL database
// Think of it as opening a phone line to talk to the database

// Database credentials - CHANGE THESE to match your setup
$host = 'localhost';        // Where MySQL is running (usually localhost)
$dbname = 'complaint_system';  // Name of our database
$username = 'root';         // MySQL username (default is 'root')
$password = '';             // MySQL password (usually empty on localhost)

// Enable error reporting for debugging
// This helps us see what went wrong during development
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');  // Allow requests from React app
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Try to connect to the database
try {
    // PDO is PHP's way to safely connect to databases
    // It prevents SQL injection attacks
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,  // Show errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // Return data as arrays
            PDO::ATTR_EMULATE_PREPARES => false  // Use real prepared statements
        ]
    );
} catch (PDOException $e) {
    // If connection fails, send error message
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]));
}

// Helper function to send JSON responses
function sendResponse($success, $message, $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}
?>