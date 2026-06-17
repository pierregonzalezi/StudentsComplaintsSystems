<?php
// auth/register.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php';

// Already logged in — redirect by role
if (isset($_SESSION['user_id'])) {
    if (in_array($_SESSION['role'], ['admin', 'moderator'])) {
        header('Location: ../admin/dashboard.php');
    } else if ($_SESSION['role'] === 'staff') {
        header('Location: ../staff_dashboard.php');
    } else {
        header('Location: ../student/dashboard.php');
    }
    exit;
}

$error = '';
$success = '';
$full_name = '';
$email = '';
$student_id = '';
$department = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name  = trim($_POST['full_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm_p  = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password) || empty($student_id) || empty($department)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm_p) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email is already registered.';
        } else {
            // Hash password and insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, student_id, department, password, role) VALUES (?, ?, ?, ?, ?, \'student\')');
            
            if ($stmt->execute([$full_name, $email, $student_id, $department, $hashed_password])) {
                // Auto-login
                $userId = $pdo->lastInsertId();
                $_SESSION['user_id']      = $userId;
                $_SESSION['email']        = $email;
                $_SESSION['full_name']    = $full_name;
                $_SESSION['role']         = 'student';
                $_SESSION['department']   = $department;
                $_SESSION['profile_pict'] = null;

                header('Location: ../student/dashboard.php');
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — INES Voice</title>
    <link rel="icon" type="image/png" href="/complaintSystem/assets/ines-logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F7FE; }
        .font-heading { font-family: 'Outfit', sans-serif; }
        .soft-shadow { box-shadow: 0 12px 40px rgba(0, 0, 0, 0.04); }
        .glass-card { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-10 px-4 relative overflow-hidden">

    <!-- Hero Curved Background -->
    <div class="fixed top-0 left-0 w-full h-[40vh] z-0 bg-[#4558A7]"></div>

    <div class="relative z-10 w-full max-w-lg">
        <!-- Logo -->
        <div class="flex justify-center mb-6">
            <a href="../index.php" class="flex items-center gap-3">
                <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fa-solid fa-bolt-lightning text-white text-lg"></i>
                </div>
                <span class="font-heading font-black text-2xl text-white">INES <span class="text-[#F5921E]">Voice</span></span>
            </a>
        </div>

        <div class="glass-card rounded-[32px] shadow-2xl p-8 sm:p-10 border border-slate-100/50">
            <div class="mb-6 text-center">
                <h2 class="font-heading font-black text-slate-900 text-xl leading-tight">Create your account</h2>
                <p class="text-slate-500 text-xs mt-1">Join the official student grievance platform</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-5 py-4 rounded-2xl text-xs mb-4 flex items-start gap-3">
                    <i class="fa-solid fa-circle-exclamation flex-shrink-0 mt-0.5"></i>
                    <div class="font-bold leading-tight">
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="space-y-4">
                
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1" for="full_name">Full Name *</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-user text-slate-400 text-xs"></i>
                        </div>
                        <input class="input-field w-full py-3 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white" id="full_name" type="text" name="full_name" placeholder="Pierre Gonzalezi" value="<?= htmlspecialchars($full_name) ?>" required>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1" for="email">University Email *</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-envelope text-slate-400 text-xs"></i>
                        </div>
                        <input class="input-field w-full py-3 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white" id="email" type="email" name="email" placeholder="gonzalezipierre@gmail.com" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1" for="student_id">Student ID *</label>
                        <input class="input-field w-full py-3 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="student_id" type="text" name="student_id" placeholder="STU1234" value="<?= htmlspecialchars($student_id) ?>" required>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1" for="department">Department *</label>
                        <select class="input-field w-full py-3 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="department" name="department" required>
                            <option value="">Select Dept...</option>
                            <option value="Computer Science" <?= $department==='Computer Science'?'selected':'' ?>>Computer Science</option>
                            <option value="Civil Engineering" <?= $department==='Civil Engineering'?'selected':'' ?>>Civil Engineering</option>
                            <option value="Finance" <?= $department==='Finance'?'selected':'' ?>>Finance & Accounting</option>
                            <option value="Law" <?= $department==='Law'?'selected':'' ?>>Law</option>
                            <option value="Business Administration" <?= $department==='Business Administration'?'selected':'' ?>>Business Admin</option>
                            <option value="Biotechnology" <?= $department==='Biotechnology'?'selected':'' ?>>Biotechnology</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1" for="password">Password *</label>
                        <input class="input-field w-full py-3 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="password" type="password" name="password" placeholder="••••••••" required>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1" for="confirm_password">Confirm *</label>
                        <input class="input-field w-full py-3 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="confirm_password" type="password" name="confirm_password" placeholder="••••••••" required>
                    </div>
                </div>

                <div class="pt-2">
                    <button class="w-full bg-[#F5921E] hover:bg-[#d97b16] text-white font-bold py-3.5 px-6 rounded-2xl flex justify-center items-center gap-2 text-sm shadow-lg shadow-orange-200" type="submit">
                        <span>Create Account</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
            </form>
            
            <div class="mt-6 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                Already have an account? <a href="login.php" class="text-indigo-600 font-bold hover:underline">Sign in →</a>
            </div>
        </div>
    </div>
</body>
</html>
