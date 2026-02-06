<?php
// This API handles all feedback operations
// CREATE (submit feedback) and READ (get feedback)

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

// ========== CREATE NEW FEEDBACK (POST) ==========
if ($method === 'POST') {
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $user_id = $input['user_id'] ?? '';
    $content = trim($input['content'] ?? '');
    
    // Validate input
    if (empty($user_id) || empty($content)) {
        sendResponse(false, 'User ID and content are required');
    }
    
    // Validate content length (at least 10 characters)
    if (strlen($content) < 10) {
        sendResponse(false, 'Feedback must be at least 10 characters');
    }
    
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO feedback (user_id, content) VALUES (?, ?)"
        );
        $stmt->execute([$user_id, $content]);
        
        sendResponse(true, 'Feedback submitted successfully', [
            'feedback_id' => $pdo->lastInsertId()
        ]);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to submit feedback: ' . $e->getMessage());
    }
}

// ========== GET FEEDBACK (GET) ==========
elseif ($method === 'GET') {
    
    $user_id = $_GET['user_id'] ?? '';
    $role = $_GET['role'] ?? '';
    
    if (empty($user_id) || empty($role)) {
        sendResponse(false, 'User ID and role are required');
    }
    
    try {
        // Admin sees all feedback
        if ($role === 'admin') {
            $stmt = $pdo->prepare(
                "SELECT f.*, u.username, u.role as user_role
                 FROM feedback f 
                 JOIN users u ON f.user_id = u.id 
                 ORDER BY f.created_at DESC"
            );
            $stmt->execute();
        } 
        // Other users see only their feedback
        else {
            $stmt = $pdo->prepare(
                "SELECT f.*, u.username, u.role as user_role
                 FROM feedback f 
                 JOIN users u ON f.user_id = u.id 
                 WHERE f.user_id = ? 
                 ORDER BY f.created_at DESC"
            );
            $stmt->execute([$user_id]);
        }
        
        $feedback = $stmt->fetchAll();
        
        sendResponse(true, 'Feedback retrieved successfully', $feedback);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to get feedback: ' . $e->getMessage());
    }
}

else {
    sendResponse(false, 'Method not allowed');
}
?>