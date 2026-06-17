<?php
// auth/auth_ajax.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'login') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $portal   = $_POST['portal'] ?? 'student';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please enter your email and password.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Enforce portal restrictions
        if ($portal === 'student' && $user['role'] !== 'student') {
            echo json_encode(['success' => false, 'message' => 'Access denied. Staff accounts must use the Staff Portal.']);
            exit;
        }
        if ($portal === 'staff' && !in_array($user['role'], ['staff', 'admin', 'moderator'])) {
            echo json_encode(['success' => false, 'message' => 'Access denied. Student accounts must use the Student Portal.']);
            exit;
        }

        $_SESSION['user_id']      = $user['id'];
        $_SESSION['email']        = $user['email'];
        $_SESSION['full_name']    = $user['full_name'];
        $_SESSION['role']         = $user['role'];
        $_SESSION['staff_role']   = $user['staff_role'] ?? null;
        $_SESSION['department']   = $user['department'] ?? null;
        $_SESSION['profile_pict'] = $user['avatar'] ?? $user['profile_picture'] ?? null;

        if (in_array($user['role'], ['admin', 'moderator'])) {
            $redirect = 'admin/dashboard.php';
        } elseif ($user['role'] === 'staff') {
            $redirect = 'staff_dashboard.php';
        } else {
            $redirect = 'student/dashboard.php';
        }

        echo json_encode(['success' => true, 'redirect' => $redirect]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    }

} elseif ($action === 'register') {
    $full_name  = trim($_POST['full_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm_p  = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password) || empty($student_id) || empty($department)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }

    if ($password !== $confirm_p) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit;
    }

    // Check if email already exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email is already registered.']);
        exit;
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, student_id, department, password, role) VALUES (?, ?, ?, ?, ?, 'student')");

    if ($stmt->execute([$full_name, $email, $student_id, $department, $hashed_password])) {
        $userId = $pdo->lastInsertId();
        $_SESSION['user_id']      = $userId;
        $_SESSION['email']        = $email;
        $_SESSION['full_name']    = $full_name;
        $_SESSION['role']         = 'student';
        $_SESSION['department']   = $department;
        $_SESSION['profile_pict'] = null;

        echo json_encode(['success' => true, 'redirect' => 'student/dashboard.php']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
