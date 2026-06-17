<?php
// admin/manage_staff.php
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Access control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'moderator'])) {
    header('Location: ../index.php'); exit;
}

$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_staff') {
        $email      = trim($_POST['email'] ?? '');
        $full_name  = trim($_POST['full_name'] ?? '');
        $staff_role = trim($_POST['staff_role'] ?? '');
        $dept       = trim($_POST['department'] ?? '');
        $password   = $_POST['password'] ?? '';

        if (empty($email) || empty($full_name) || empty($staff_role) || empty($password)) {
            $error = 'Email, Full Name, Staff Role, and Password are required.';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $existing = $stmt->fetch();

            if ($existing) {
                $error = 'A user with this email already exists. You can assign them a staff role below.';
            } else {
                // Insert new staff member with hashed password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (email, full_name, role, staff_role, department, password) VALUES (?, ?, 'staff', ?, ?, ?)");
                if ($stmt->execute([$email, $full_name, $staff_role, empty($dept) ? null : $dept, $hashed_password])) {
                    $success = 'Staff account registered successfully!';
                } else {
                    $error = 'Failed to create staff account. Please try again.';
                }
            }
        }
    } elseif ($action === 'assign_role') {
        $email      = trim($_POST['email'] ?? '');
        $staff_role = trim($_POST['staff_role'] ?? '');
        $dept       = trim($_POST['department'] ?? '');

        if (empty($email) || empty($staff_role)) {
            $error = 'Email and Staff Role are required.';
        } else {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'No user found with this email. Please register them as a new staff member above.';
            } else {
                // Update existing user to staff role
                $stmt = $pdo->prepare("UPDATE users SET role = 'staff', staff_role = ?, department = ? WHERE id = ?");
                if ($stmt->execute([$staff_role, empty($dept) ? null : $dept, $user['id']])) {
                    $success = 'Staff role assigned successfully!';
                } else {
                    $error = 'Failed to assign staff role. Please try again.';
                }
            }
        }
    } elseif ($action === 'demote_staff') {
        $staff_id = (int)$_POST['staff_id'];
        
        // Safety: Do not demote yourself
        if ($staff_id === (int)$_SESSION['user_id']) {
            $error = 'You cannot demote or modify your own admin account role.';
        } else {
            // Reset role back to student and clear staff details
            $stmt = $pdo->prepare("UPDATE users SET role = 'student', staff_role = NULL, department = NULL WHERE id = ?");
            if ($stmt->execute([$staff_id])) {
                $success = 'Staff member demoted to student role successfully.';
            } else {
                $error = 'Failed to demote staff member.';
            }
        }
    }
}

// Fetch staff directory
$staff_list = $pdo->query("
    SELECT * FROM users 
    WHERE role IN ('staff', 'admin') 
    ORDER BY role ASC, staff_role ASC, full_name ASC
")->fetchAll();

$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff — INES Voice</title>
    <link rel="icon" type="image/png" href="/complaintSystem/assets/ines-logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F7FE; }
        .font-heading { font-family: 'Outfit', sans-serif; }
        .soft-shadow { box-shadow: 0 12px 40px rgba(0, 0, 0, 0.04); }
    </style>
</head>
<body class="antialiased overflow-x-hidden relative min-h-screen">

<!-- ─── Hero Background ─── -->
<div class="fixed top-0 left-0 w-full h-[50vh] z-0 overflow-hidden bg-[#4558A7]">
    <div class="absolute -left-10 top-10 opacity-10 scale-75 pointer-events-none">
        <div style="width:14px;height:360px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;left:0;"></div>
        <div style="width:14px;height:360px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;left:70px;"></div>
    </div>
    <div class="absolute bottom-0 left-0 w-full leading-none">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none" class="w-[calc(100%+1.3px)] h-[100px] fill-[#F4F7FE] block relative z-10">
            <path d="M985.66,92.83C906.67,72,823.78,31,743.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86A600.21,600.21,0,0,1,0,27.35V120H1200V95.8C1132.19,118.92,1055.71,111.31,985.66,92.83Z"></path>
        </svg>
    </div>
</div>

<?php include 'includes/navbar.php'; ?>

<div class="relative z-10 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 mt-10 pb-20">
    <div class="space-y-8">
            
            <!-- Messages -->
            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl text-sm flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-lg"></i>
                    <span class="font-bold"><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl text-sm flex items-center gap-3">
                    <i class="fa-solid fa-circle-exclamation text-lg"></i>
                    <span class="font-bold"><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Setup Forms Panel (Split Screen) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <!-- 1. Register Staff -->
                <div class="bg-white rounded-[32px] soft-shadow p-8 border border-slate-100/50">
                    <h3 class="font-heading font-black text-slate-900 text-sm uppercase tracking-widest mb-6 flex items-center gap-3">
                        <i class="fa-solid fa-user-plus text-[#4558A7]"></i> Register New Staff
                    </h3>
                    
                    <form method="POST" action="manage_staff.php" class="space-y-4">
                        <input type="hidden" name="action" value="create_staff">
                        
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Full Name</label>
                            <input type="text" name="full_name" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-700 focus:outline-none" placeholder="David Niyigena">
                        </div>

                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Email Address</label>
                            <input type="email" name="email" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-700 focus:outline-none" placeholder="pierregonzalezi@staff.ines.ac.rw">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Staff Role</label>
                                <select name="staff_role" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-700 focus:outline-none">
                                    <option value="hod">HOD</option>
                                    <option value="librarian">Librarian</option>
                                    <option value="finance">Finance Office</option>
                                    <option value="registrar">Registrar</option>
                                    <option value="facilities">Facilities & Hostels</option>
                                    <option value="ict">ICT Support</option>
                                    <option value="admin">Administrator</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Dept (HOD Only)</label>
                                <input type="text" name="department" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-700 focus:outline-none" placeholder="e.g. Computer Science">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Password *</label>
                            <input type="password" name="password" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-700 focus:outline-none" placeholder="Temporary login password">
                            <p class="text-[9px] text-slate-400 mt-1.5 ml-1">Staff will use this to sign in via the Staff Portal.</p>
                        </div>

                        <button type="submit" class="btn-primary w-full text-white font-bold py-3 rounded-xl shadow-lg text-xs mt-2 flex items-center justify-center gap-2">
                            <span>Register Staff</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </form>
                </div>

                <!-- 2. Upgrade Existing Student -->
                <div class="bg-white rounded-[32px] soft-shadow p-8 border border-slate-100/50">
                    <h3 class="font-heading font-black text-slate-900 text-sm uppercase tracking-widest mb-6 flex items-center gap-3">
                        <i class="fa-solid fa-circle-up text-[#F5921E]"></i> Assign Staff Role to User
                    </h3>
                    
                    <form method="POST" action="manage_staff.php" class="space-y-4">
                        <input type="hidden" name="action" value="assign_role">
                        
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Existing User Email</label>
                            <input type="email" name="email" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-700 focus:outline-none" placeholder="e.g. john.doe@student.ines.ac.rw">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Staff Role</label>
                                <select name="staff_role" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-700 focus:outline-none">
                                    <option value="hod">HOD</option>
                                    <option value="librarian">Librarian</option>
                                    <option value="finance">Finance Office</option>
                                    <option value="registrar">Registrar</option>
                                    <option value="facilities">Facilities & Hostels</option>
                                    <option value="ict">ICT Support</option>
                                    <option value="admin">Administrator</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Dept (HOD Only)</label>
                                <input type="text" name="department" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-700 focus:outline-none" placeholder="e.g. Computer Science">
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-[#F5921E] hover:bg-[#d97b16] text-white font-bold py-3 rounded-xl shadow-lg text-xs mt-16 flex items-center justify-center gap-2">
                            <span>Promote & Assign Role</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Staff Directory List -->
            <div class="bg-white rounded-[32px] soft-shadow border border-slate-100/50 overflow-hidden">
                <div class="px-10 py-8 border-b border-slate-50 bg-slate-50/30 flex justify-between items-center">
                    <div>
                        <h3 class="font-heading font-black text-slate-900 text-lg uppercase tracking-widest">Staff Directory</h3>
                        <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-2">Managing <?= count($staff_list) ?> active university staff</p>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-slate-900/5 text-slate-400 text-[10px] font-black uppercase tracking-widest border-b border-slate-50">
                                <th class="px-10 py-6 text-left">Resolver Name</th>
                                <th class="px-6 py-6 text-left">Email Address</th>
                                <th class="px-6 py-6 text-left">Staff Role</th>
                                <th class="px-6 py-6 text-left">Department</th>
                                <th class="px-10 py-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($staff_list as $s): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-10 py-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-full bg-indigo-50 flex items-center justify-center text-[#4558A7] font-black text-xs shadow-inner border border-slate-200">
                                            <?= strtoupper(substr($s['full_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800 text-sm leading-none"><?= htmlspecialchars($s['full_name']) ?></p>
                                            <p class="text-[9px] text-slate-400 font-black uppercase mt-1.5"><?= $s['role'] ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-6 text-slate-600 text-xs font-medium"><?= htmlspecialchars($s['email']) ?></td>
                                <td class="px-6 py-6">
                                    <span class="px-3 py-1.5 rounded-full text-[8px] font-black uppercase tracking-[0.1em] border border-indigo-200 bg-indigo-50 text-indigo-700">
                                        <?= htmlspecialchars($s['staff_role'] ?: 'administrator') ?>
                                    </span>
                                </td>
                                <td class="px-6 py-6 text-slate-500 text-xs font-medium"><?= htmlspecialchars($s['department'] ?: 'System (All)') ?></td>
                                <td class="px-10 py-6 text-center">
                                    <?php if ($s['id'] !== (int)$_SESSION['user_id']): ?>
                                        <form method="POST" action="manage_staff.php" onsubmit="return confirm('Are you sure you want to demote this staff member to student role?');">
                                            <input type="hidden" name="action" value="demote_staff">
                                            <input type="hidden" name="staff_id" value="<?= $s['id'] ?>">
                                            <button type="submit" class="text-[9px] font-black text-red-600 uppercase tracking-widest hover:underline flex items-center justify-center mx-auto gap-1">
                                                <i class="fa-solid fa-trash-can"></i> Demote
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-[9px] text-slate-400 font-bold uppercase tracking-widest italic">Logged In Admin</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

</body>
</html>
