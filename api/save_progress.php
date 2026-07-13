<?php
header('Content-Type: application/json');

require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check auth
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$lesson_id = isset($_POST['lesson_id']) ? intval($_POST['lesson_id']) : 0;
$force_complete = isset($_POST['force_complete']) ? intval($_POST['force_complete']) : 0;

if ($lesson_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid lesson ID.']);
    exit;
}

try {
    // Check if record exists
    $stmt = $pdo->prepare('SELECT id FROM user_progress WHERE user_id = ? AND lesson_id = ?');
    $stmt->execute([$user_id, $lesson_id]);
    $progress = $stmt->fetch();
    
    if ($progress) {
        if ($force_complete == 1) {
            // Already completed, just return success
            echo json_encode(['status' => 'success', 'action' => 'completed']);
            exit;
        }
        
        // Toggle off: Delete completed progress
        $delete = $pdo->prepare('DELETE FROM user_progress WHERE user_id = ? AND lesson_id = ?');
        $delete->execute([$user_id, $lesson_id]);
        echo json_encode(['status' => 'success', 'action' => 'uncompleted']);
    } else {
        // Mark as completed: Insert record
        $insert = $pdo->prepare('INSERT INTO user_progress (user_id, lesson_id) VALUES (?, ?)');
        $insert->execute([$user_id, $lesson_id]);
        echo json_encode(['status' => 'success', 'action' => 'completed']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error.']);
}
?>
