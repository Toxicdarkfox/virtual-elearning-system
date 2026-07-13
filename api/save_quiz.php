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
$quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
$score = isset($_POST['score']) ? intval($_POST['score']) : 0;
$total_questions = isset($_POST['total_questions']) ? intval($_POST['total_questions']) : 0;

if ($quiz_id <= 0 || $total_questions <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
    exit;
}

try {
    // Record the quiz attempt
    $insert = $pdo->prepare('
        INSERT INTO quiz_attempts (user_id, quiz_id, score, total_questions) 
        VALUES (?, ?, ?, ?)
    ');
    $insert->execute([$user_id, $quiz_id, $score, $total_questions]);
    
    echo json_encode(['status' => 'success', 'message' => 'Score saved successfully.']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save score.']);
}
?>
