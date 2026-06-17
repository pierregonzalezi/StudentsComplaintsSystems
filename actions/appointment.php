<?php
// actions/appointment.php
session_start();
require_once '../config/db.php';
require_once '../includes/helpers.php';

// Enforce login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    $complaint_id = $_POST['complaint_id'] ?? null;
    $appointment_date = $_POST['appointment_date'] ?? null;
    $meeting_type = $_POST['meeting_type'] ?? null;
    $reason = trim($_POST['reason'] ?? '');
    $confirm_action = isset($_POST['confirm_action']) ? (int)$_POST['confirm_action'] : 0;

    if (!$complaint_id || !$appointment_date || !$meeting_type) {
        $_SESSION['error'] = "Missing required fields for scheduling.";
        header("Location: ../complaint_detail.php?id=" . $complaint_id);
        exit;
    }

    try {
        // Fetch the complaint
        $stmt = $pdo->prepare("SELECT user_id, created_at FROM complaints WHERE id = ?");
        $stmt->execute([$complaint_id]);
        $complaint = $stmt->fetch();

        if (!$complaint) {
            $_SESSION['error'] = "Grievance record not found.";
            header("Location: ../index.php");
            exit;
        }

        $student_id = $complaint['user_id'];
        $created_at = $complaint['created_at'];

        // 1. Strict Academic Year Range Check
        $range = getAcademicYearRange($created_at);
        $appDate = new DateTime($appointment_date);

        if ($appDate < $range['start'] || $appDate > $range['end']) {
            $_SESSION['error'] = "Error: The appointment date must fall within the complaint's corresponding academic year (" . $range['label'] . ": from " . $range['start']->format('M Y') . " to " . $range['end']->format('M Y') . ").";
            header("Location: ../complaint_detail.php?id=" . $complaint_id);
            exit;
        }

        // Check if there is already an existing appointment
        $stmt = $pdo->prepare("SELECT id, status FROM appointments WHERE complaint_id = ? LIMIT 1");
        $stmt->execute([$complaint_id]);
        $existing_appointment = $stmt->fetch();

        // 2. Student requested flow
        if ($role === 'student') {
            // Verify author
            if ($current_user_id != $student_id) {
                $_SESSION['error'] = "Unauthorized access.";
                header("Location: ../index.php");
                exit;
            }

            if ($existing_appointment) {
                $_SESSION['error'] = "An appointment is already scheduled or pending for this grievance.";
                header("Location: ../complaint_detail.php?id=" . $complaint_id);
                exit;
            }

            if (empty($reason)) {
                $_SESSION['error'] = "A reason for booking is required.";
                header("Location: ../complaint_detail.php?id=" . $complaint_id);
                exit;
            }

            // Create pending student appointment
            $stmt = $pdo->prepare("INSERT INTO appointments (complaint_id, user_id, admin_user_id, appointment_date, meeting_type, reason, status) VALUES (?, ?, NULL, ?, ?, ?, 'pending')");
            $stmt->execute([$complaint_id, $student_id, $appointment_date, $meeting_type, $reason]);

            logActivity($pdo, $student_id, 'student_requested_appointment', $_SERVER['REMOTE_ADDR'] ?? null);

            $_SESSION['success'] = "Your appointment request has been submitted successfully and is pending moderator review.";
        } 
        // 3. Admin / Moderator flow
        elseif ($role === 'admin' || $role === 'moderator') {
            if ($confirm_action && $existing_appointment) {
                // Confirm/Update a pending session
                $stmt = $pdo->prepare("UPDATE appointments SET appointment_date = ?, meeting_type = ?, admin_user_id = ?, status = 'confirmed' WHERE id = ?");
                $stmt->execute([$appointment_date, $meeting_type, $current_user_id, $existing_appointment['id']]);

                // Update complaint status to in_progress
                $stmt = $pdo->prepare("UPDATE complaints SET status = 'in_progress' WHERE id = ?");
                $stmt->execute([$complaint_id]);

                logActivity($pdo, $current_user_id, 'admin_confirmed_appointment', $_SERVER['REMOTE_ADDR'] ?? null);

                // Notify student
                createNotification($pdo, $student_id, 'appointment', $complaint_id, "Your requested appointment has been confirmed by " . $_SESSION['full_name'] . ".");

                $_SESSION['success'] = "Grievance appointment confirmed successfully.";
            } else {
                // Direct set appointment by admin
                if ($existing_appointment) {
                    // Update the existing appointment
                    $stmt = $pdo->prepare("UPDATE appointments SET appointment_date = ?, meeting_type = ?, admin_user_id = ?, reason = ?, status = 'confirmed' WHERE id = ?");
                    $stmt->execute([$appointment_date, $meeting_type, $current_user_id, $reason, $existing_appointment['id']]);
                } else {
                    // Insert brand new confirmed appointment
                    $stmt = $pdo->prepare("INSERT INTO appointments (complaint_id, user_id, admin_user_id, appointment_date, meeting_type, reason, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')");
                    $stmt->execute([$complaint_id, $student_id, $current_user_id, $appointment_date, $meeting_type, $reason]);
                }

                // Update complaint status to in_progress
                $stmt = $pdo->prepare("UPDATE complaints SET status = 'in_progress' WHERE id = ?");
                $stmt->execute([$complaint_id]);

                logActivity($pdo, $current_user_id, 'admin_set_appointment', $_SERVER['REMOTE_ADDR'] ?? null);

                // Notify student
                createNotification($pdo, $student_id, 'appointment', $complaint_id, "Administration has scheduled an appointment; your complaint is now in progress.");

                $_SESSION['success'] = "Grievance appointment scheduled successfully.";
            }
        } else {
            $_SESSION['error'] = "Unauthorized access role.";
        }

    } catch (Exception $e) {
        $_SESSION['error'] = "System Error: " . $e->getMessage();
    }

    header("Location: ../complaint_detail.php?id=" . $complaint_id);
    exit;
}
?>
