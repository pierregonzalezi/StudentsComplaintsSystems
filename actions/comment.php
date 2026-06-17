<?php
// actions/comment.php
session_start();
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if ($_SESSION['role'] === 'student') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Commenting has been disabled.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $complaint_id = $_POST['complaint_id'];
    $content = trim($_POST['content']);
    
    if (!empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO comments (user_id, complaint_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $complaint_id, $content]);
        
        logActivity($pdo, $user_id, 'commented', $_SERVER['REMOTE_ADDR'] ?? null);
        
        // Notify owner
        $stmt = $pdo->prepare("SELECT user_id FROM complaints WHERE id = ?");
        $stmt->execute([$complaint_id]);
        $owner = $stmt->fetchColumn();
        if ($owner && $owner != $user_id) {
            createNotification($pdo, $owner, 'comment', $complaint_id, $_SESSION['full_name'] . " commented on your complaint.");
        }
    }

    // Get new count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE complaint_id = ?");
    $stmt->execute([$complaint_id]);
    $new_count = $stmt->fetchColumn();
    
    if (isset($_POST['ajax'])) {
        echo json_encode([
            'status' => 'success',
            'complaint_id' => $complaint_id,
            'new_count' => $new_count
        ]);
        exit;
    }
    
    header("Location: ../complaint_detail.php?id=" . $complaint_id);
    exit;
}
?>
