<?php
// actions/like.php
session_start();
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if ($_SESSION['role'] === 'student') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Liking has been disabled.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $target_type = $_POST['target_type'];
    $target_id = $_POST['target_id'];
    
    // Check if already liked
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND target_type = ? AND target_id = ?");
    $stmt->execute([$user_id, $target_type, $target_id]);
    $existingLike = $stmt->fetch();
    
    if ($existingLike) {
        // Unlike
        $stmt = $pdo->prepare("DELETE FROM likes WHERE id = ?");
        $stmt->execute([$existingLike['id']]);
        $action = 'unliked';
        logActivity($pdo, $user_id, 'unliked_' . $target_type, $_SERVER['REMOTE_ADDR'] ?? null);
    } else {
        // Like
        $stmt = $pdo->prepare("INSERT INTO likes (user_id, target_type, target_id) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $target_type, $target_id]);
        $action = 'liked';
        logActivity($pdo, $user_id, 'liked_' . $target_type, $_SERVER['REMOTE_ADDR'] ?? null);
        
        // Notification
        if ($target_type === 'complaint') {
            $stmt = $pdo->prepare("SELECT user_id FROM complaints WHERE id = ?");
            $stmt->execute([$target_id]);
            $owner = $stmt->fetchColumn();
            if ($owner && $owner != $user_id) {
                createNotification($pdo, $owner, 'like', $target_id, $_SESSION['full_name'] . " liked your complaint.");
            }
        }
    }

    // Get new count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE target_type = ? AND target_id = ?");
    $stmt->execute([$target_type, $target_id]);
    $new_count = $stmt->fetchColumn();
    
    if (isset($_POST['ajax'])) {
        echo json_encode([
            'status' => 'success',
            'action' => $action,
            'new_count' => $new_count
        ]);
        exit;
    }
    
    header("Location: ../complaint_detail.php?id=" . ($target_type === 'complaint' ? $target_id : ''));
    exit;
}
?>
