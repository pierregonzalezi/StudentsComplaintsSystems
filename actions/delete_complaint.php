<?php
// actions/delete_complaint.php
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

    if (!$complaint_id) {
        $_SESSION['error'] = "Complaint ID is required.";
        header("Location: ../student/dashboard.php");
        exit;
    }

    try {
        // Fetch complaint to verify authorship & pending status
        $stmt = $pdo->prepare("SELECT user_id, status FROM complaints WHERE id = ?");
        $stmt->execute([$complaint_id]);
        $complaint = $stmt->fetch();

        if (!$complaint) {
            $_SESSION['error'] = "Complaint not found.";
            header("Location: ../student/dashboard.php");
            exit;
        }

        // Must be the author to delete
        if ($complaint['user_id'] != $current_user_id) {
            $_SESSION['error'] = "Unauthorized operation.";
            header("Location: ../complaint_detail.php?id=" . $complaint_id);
            exit;
        }

        // Must still be pending to delete
        if ($complaint['status'] !== 'pending') {
            $_SESSION['error'] = "You can only delete complaints that are still pending review.";
            header("Location: ../complaint_detail.php?id=" . $complaint_id);
            exit;
        }

        // Delete the complaint
        $stmt = $pdo->prepare("DELETE FROM complaints WHERE id = ?");
        $stmt->execute([$complaint_id]);

        logActivity($pdo, $current_user_id, 'delete_complaint', $_SERVER['REMOTE_ADDR'] ?? null);

        $_SESSION['success'] = "Grievance has been permanently deleted.";
        header("Location: ../student/dashboard.php");
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Error deleting complaint: " . $e->getMessage();
    }

    header("Location: ../complaint_detail.php?id=" . $complaint_id);
    exit;
}
?>
