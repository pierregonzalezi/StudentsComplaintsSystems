<?php
// admin/manage_users.php
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Access control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'moderator'])) {
    header('Location: ../index.php'); exit;
}

// Fetch users
$users = $pdo->query("SELECT * FROM users ORDER BY role ASC, full_name ASC")->fetchAll();
$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Directory — INES Voice</title>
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
    <div class="space-y-6">
        <div class="bg-white rounded-[32px] soft-shadow border border-slate-100/50 overflow-hidden">
                <div class="px-10 py-8 border-b border-slate-50 bg-slate-50/30">
                    <h3 class="font-heading font-black text-slate-900 text-lg uppercase tracking-widest">Active Directory</h3>
                    <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-2">Managing <?= count($users) ?> registered users</p>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-slate-900/5 text-slate-400 text-[10px] font-black uppercase tracking-widest border-b border-slate-50">
                                <th class="px-10 py-6 text-left">Full Name</th>
                                <th class="px-6 py-6 text-left">Email Address</th>
                                <th class="px-6 py-6 text-left">Department</th>
                                <th class="px-6 py-6 text-left">Role</th>
                                <th class="px-10 py-6 text-left">Joined At</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($users as $u): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-10 py-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 font-black text-xs shadow-inner border border-slate-200">
                                            <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800 text-sm leading-none"><?= htmlspecialchars($u['full_name']) ?></p>
                                            <p class="text-[9px] text-[#4558A7] font-black uppercase tracking-[0.15em] mt-1.5"><?= htmlspecialchars($u['student_id'] ?: 'STAFF') ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-6 text-slate-600 text-xs font-medium"><?= htmlspecialchars($u['email']) ?></td>
                                <td class="px-6 py-6 text-slate-500 text-xs font-medium"><?= htmlspecialchars($u['department'] ?: 'N/A') ?></td>
                                <td class="px-6 py-6">
                                    <span class="px-3 py-1.5 rounded-full text-[8px] font-black uppercase tracking-[0.1em] border border-slate-200 
                                        <?= $u['role'] === 'admin' ? 'bg-purple-100 text-purple-700' : ($u['role'] === 'moderator' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-50 text-slate-500') ?>">
                                        <?= $u['role'] ?>
                                    </span>
                                </td>
                                <td class="px-10 py-6 text-slate-400 text-[10px] font-bold uppercase tracking-widest"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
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
