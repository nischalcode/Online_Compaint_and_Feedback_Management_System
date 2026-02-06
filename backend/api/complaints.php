<?php
// This API handles all complaint operations
// CREATE (submit new), READ (get complaints), UPDATE (change status)

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

// ========== CREATE NEW COMPLAINT (POST) ==========
if ($method === 'POST') {
    
    // Debug: Log what was received (remove this after fixing)
    error_log("POST data: " . print_r($_POST, true));
    error_log("FILES data: " . print_r($_FILES, true));
    
    // Check if it's FormData (with or without file) or JSON data
    // FormData is sent when we use FormData() in JavaScript
    if (isset($_POST['user_id'])) {
        // Handle FormData submission
        $user_id = $_POST['user_id'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $faculty = trim($_POST['faculty'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        // Debug: Log extracted values
        error_log("Extracted - user_id: $user_id, title: $title, description: $description");
        
        // Validate required fields
        if (empty($user_id) || empty($title) || empty($description)) {
            sendResponse(false, 'User ID, title, and description are required', [
                'received' => [
                    'user_id' => $user_id,
                    'title' => $title,
                    'description' => $description
                ]
            ]);
        }
        
        // Handle file upload (optional)
        $file_path = null;
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/';
            
            // Create uploads directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Validate file size (max 5MB)
            if ($_FILES['file']['size'] > 5000000) {
                sendResponse(false, 'File size must be less than 5MB');
            }
            
            // Generate unique filename to avoid conflicts
            $file_extension = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            // Move uploaded file to uploads directory
            if (!move_uploaded_file($_FILES['file']['tmp_name'], $file_path)) {
                sendResponse(false, 'Failed to upload file');
            }
        }
        
        // Insert complaint into database
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO complaints (user_id, title, faculty, description, file_path, status) 
                 VALUES (?, ?, ?, ?, ?, 'Pending')"
            );
            $stmt->execute([$user_id, $title, $faculty, $description, $file_path]);
            
            sendResponse(true, 'Complaint submitted successfully', [
                'complaint_id' => $pdo->lastInsertId()
            ]);
        } catch (PDOException $e) {
            sendResponse(false, 'Failed to submit complaint: ' . $e->getMessage());
        }
        
    } else {
        // Handle JSON data (legacy support - not used in current implementation)
        $input = json_decode(file_get_contents('php://input'), true);
        
        $user_id = $input['user_id'] ?? '';
        $title = trim($input['title'] ?? '');
        $faculty = trim($input['faculty'] ?? '');
        $description = trim($input['description'] ?? '');
        
        if (empty($user_id) || empty($title) || empty($description)) {
            sendResponse(false, 'User ID, title, and description are required');
        }
        
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO complaints (user_id, title, faculty, description, status) 
                 VALUES (?, ?, ?, ?, 'Pending')"
            );
            $stmt->execute([$user_id, $title, $faculty, $description]);
            
            sendResponse(true, 'Complaint submitted successfully', [
                'complaint_id' => $pdo->lastInsertId()
            ]);
        } catch (PDOException $e) {
            sendResponse(false, 'Failed to submit complaint: ' . $e->getMessage());
        }
    }
}

// ========== GET COMPLAINTS (GET) ==========
elseif ($method === 'GET') {
    
    $user_id = $_GET['user_id'] ?? '';
    $role = $_GET['role'] ?? '';
    
    if (empty($user_id) || empty($role)) {
        sendResponse(false, 'User ID and role are required');
    }
    
    try {
        // Admin sees all complaints
        if ($role === 'admin') {
            $stmt = $pdo->prepare(
                "SELECT c.*, u.username 
                 FROM complaints c 
                 JOIN users u ON c.user_id = u.id 
                 ORDER BY c.created_at DESC"
            );
            $stmt->execute();
        } 
        // Other users see only their complaints
        else {
            $stmt = $pdo->prepare(
                "SELECT c.*, u.username 
                 FROM complaints c 
                 JOIN users u ON c.user_id = u.id 
                 WHERE c.user_id = ? 
                 ORDER BY c.created_at DESC"
            );
            $stmt->execute([$user_id]);
        }
        
        $complaints = $stmt->fetchAll();
        
        sendResponse(true, 'Complaints retrieved successfully', $complaints);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to get complaints: ' . $e->getMessage());
    }
}

// ========== UPDATE COMPLAINT STATUS (PUT) ==========
elseif ($method === 'PUT') {
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $complaint_id = $input['complaint_id'] ?? '';
    $status = $input['status'] ?? '';
    $role = $input['role'] ?? '';
    
    // Only admin can update status
    if ($role !== 'admin') {
        sendResponse(false, 'Only admin can update complaint status');
    }
    
    // Validate status
    $validStatuses = ['Pending', 'In Progress', 'Resolved'];
    if (!in_array($status, $validStatuses)) {
        sendResponse(false, 'Invalid status');
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE complaints SET status = ? WHERE id = ?");
        $stmt->execute([$status, $complaint_id]);
        
        sendResponse(true, 'Complaint status updated successfully');
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to update status: ' . $e->getMessage());
    }
}

else {
    sendResponse(false, 'Method not allowed');
}
?>