<?php
// auth/login.php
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
$portal = $_GET['portal'] ?? 'student'; // target portal: student or staff
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $portal   = $_POST['portal'] ?? 'student';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both your email and password.';
    } else {
        // Query user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            
            // Enforce Portal Restrictions
            if ($portal === 'student') {
                if ($user['role'] !== 'student') {
                    $error = 'Access denied. Staff members cannot access the student portal.';
                }
            } else if ($portal === 'staff') {
                if (!in_array($user['role'], ['staff', 'admin', 'moderator'])) {
                    $error = 'Access denied. Students cannot access the staff portal.';
                }
            }

            if (empty($error)) {
                // Set session variables
                $_SESSION['user_id']      = $user['id'];
                $_SESSION['email']        = $user['email'];
                $_SESSION['full_name']    = $user['full_name'];
                $_SESSION['role']         = $user['role'];
                $_SESSION['staff_role']   = $user['staff_role'] ?? null;
                $_SESSION['department']   = $user['department'] ?? null;
                $_SESSION['profile_pict'] = $user['avatar'] ?? $user['profile_picture'] ?? null;

                // Redirect based on role
                if (in_array($user['role'], ['admin', 'moderator'])) {
                    header('Location: ../admin/dashboard.php');
                } else if ($user['role'] === 'staff') {
                    header('Location: ../staff_dashboard.php');
                } else {
                    header('Location: ../student/dashboard.php');
                }
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — INES Voice</title>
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
<body class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

    <!-- Hero Curved Background -->
    <div class="fixed top-0 left-0 w-full h-[40vh] z-0 bg-[#4558A7]"></div>

    <div class="relative z-10 w-full max-w-md">
        <!-- Logo -->
        <div class="flex justify-center mb-8">
            <a href="../index.php" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-lg" style="background:var(--slate-200)">
                    <img src="../assets/ines-logo.png" alt="Logo">
                </div>
                <span class="font-heading font-black text-2xl text-white">INES <span class="text-[#F5921E]">Voice</span></span>
            </a>
        </div>

        <div class="glass-card rounded-[32px] shadow-2xl p-8 sm:p-10 border border-slate-100/50">
            <div class="mb-8 text-center">
                <h2 class="font-heading font-black text-slate-900 text-xl leading-tight">
                    <?= $portal === 'staff' ? 'Staff Portal Sign-In' : 'Student Portal Sign-In' ?>
                </h2>
                <p class="text-slate-500 text-xs mt-1.5 leading-relaxed font-medium">
                    <?= $portal === 'staff' ? 'Access your assigned department complaints' : 'File grievances and view updates on your cases' ?>
                </p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-5 py-4 rounded-2xl text-xs mb-6 flex items-start gap-3">
                    <i class="fa-solid fa-circle-exclamation flex-shrink-0 mt-0.5"></i>
                    <div class="font-bold leading-tight">
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php?portal=<?= htmlspecialchars($portal) ?>" class="space-y-4">
                <input type="hidden" name="portal" value="<?= htmlspecialchars($portal) ?>">
                
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1" for="email">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-envelope text-slate-400 text-xs"></i>
                        </div>
                        <input
                            class="input-field w-full py-3.5 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white"
                            id="email" type="email" name="email"
                            placeholder="gonzalezi@gmail.com"
                            value="<?= htmlspecialchars($email) ?>"
                            required autofocus>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1" for="password">Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-key text-slate-400 text-xs"></i>
                        </div>
                        <input
                            class="input-field w-full py-3.5 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white"
                            id="password" type="password" name="password"
                            placeholder="••••••••"
                            required>
                    </div>
                </div>

                <button type="submit" class="w-full text-white font-bold py-4 px-6 rounded-2xl flex justify-center items-center gap-3 text-sm shadow-xl transition-all hover:-translate-y-0.5 <?= $portal === 'staff' ? 'bg-[#4558A7] hover:bg-[#344485]' : 'bg-[#F5921E] hover:bg-[#d97b16]' ?>">
                    <span>Sign In</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-between text-xs">
                <?php if ($portal === 'student'): ?>
                    <a href="register.php" class="text-indigo-600 font-bold hover:underline">Create Account</a>
                    <a href="login.php?portal=staff" class="text-slate-400 hover:text-[#4558A7] font-bold">Staff Login →</a>
                <?php else: ?>
                    <a href="login.php?portal=student" class="text-slate-400 hover:text-[#F5921E] font-bold">← Student Login</a>
                    <span class="text-slate-300">|</span>
                    <span class="text-slate-400 font-medium">Resolvers & Admins</span>
                <?php endif; ?>
            </div>
        </div>

        <p class="text-center text-xs text-slate-300 mt-8">
            © 2026 INES Ruhengeri Voice Platform. All rights reserved.
        </p>
    </div>
</body>
</html>
