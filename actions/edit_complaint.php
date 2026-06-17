<?php
// actions/edit_complaint.php
session_start();
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_user_id = $_SESSION['user_id'];
    $complaint_id = $_POST['complaint_id'] ?? null;
    $complaint_text = trim($_POST['complaint_text'] ?? '');
    $category = $_POST['category'] ?? '';

    if (!$complaint_id || empty($complaint_text) || empty($category)) {
        $_SESSION['error'] = "All fields are required to update the complaint.";
        header("Location: ../complaint_detail.php?id=" . $complaint_id);
        exit;
    }

    try {
        // Fetch complaint to verify authorship & pending status
        $stmt = $pdo->prepare("SELECT user_id, status FROM complaints WHERE id = ?");
        $stmt->execute([$complaint_id]);
        $complaint = $stmt->fetch();

        if (!$complaint) {
            $_SESSION['error'] = "Complaint not found.";
            header("Location: ../index.php");
            exit;
        }

        // Must be the author to edit
        if ($complaint['user_id'] != $current_user_id) {
            $_SESSION['error'] = "Unauthorized operation.";
            header("Location: ../complaint_detail.php?id=" . $complaint_id);
            exit;
        }

        // Must still be pending to edit
        if ($complaint['status'] !== 'pending') {
            $_SESSION['error'] = "You can only edit complaints that are still pending review.";
            header("Location: ../complaint_detail.php?id=" . $complaint_id);
            exit;
        }

        // Update the complaint
        $stmt = $pdo->prepare("UPDATE complaints SET complaint_text = ?, category = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$complaint_text, $category, $complaint_id]);

        logActivity($pdo, $current_user_id, 'edit_complaint', $_SERVER['REMOTE_ADDR'] ?? null);

        $_SESSION['success'] = "Grievance updated successfully.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Error updating complaint: " . $e->getMessage();
    }

    header("Location: ../complaint_detail.php?id=" . $complaint_id);
    exit;
}
?>
