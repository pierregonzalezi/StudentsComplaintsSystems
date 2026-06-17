<?php
// student/dashboard.php
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Access control
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php'); exit;
}
if (in_array($_SESSION['role'], ['admin', 'moderator'])) {
    header('Location: ../admin/dashboard.php'); exit;
}

$userId = $_SESSION['user_id'];
$categoryFilter = $_GET['category'] ?? null;

// Fetch complaints
$query = "
    SELECT c.*,
           u.full_name, u.profile_picture, u.department as student_department,
           (SELECT COUNT(*) FROM solutions WHERE complaint_id=c.id) as solution_count
    FROM complaints c
    LEFT JOIN users u ON c.user_id=u.id
    WHERE c.user_id = :uid
";
if ($categoryFilter) $query .= " AND c.category=:cat ";
$query .= " ORDER BY c.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
if ($categoryFilter) $stmt->bindValue(':cat', $categoryFilter, PDO::PARAM_STR);
$stmt->execute();
$complaints = $stmt->fetchAll();

// Trending categories
$trending = $pdo->query("SELECT category, COUNT(*) as cnt FROM complaints WHERE category IS NOT NULL GROUP BY category ORDER BY cnt DESC LIMIT 6")->fetchAll();

// Unread notifications
$notifStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
$notifStmt->execute([$userId]);
$unreadCount = $notifStmt->fetchColumn();

// First name for greetings
$firstName = explode(' ', $_SESSION['full_name'])[0];
$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Feed — INES Voice</title>
    <link rel="icon" type="image/png" href="/complaintSystem/assets/ines-logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="/complaintSystem/js/social.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F7FE; }
        .font-heading { font-family: 'Outfit', sans-serif; }
        .soft-shadow { box-shadow: 0 8px 30px rgba(0, 0, 0, 0.04); }
        
        /* Custom scrollbar for search results */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="antialiased overflow-x-hidden relative min-h-screen">

<!-- Hero Background (Fixed) - Solid Brand Blue -->
<div class="fixed top-0 left-0 w-full h-[50vh] z-0 overflow-hidden bg-[#4558A7]">
    <!-- Decorative Ladder -->
    <div class="absolute -left-10 top-10 opacity-10 scale-75 pointer-events-none">
        <div style="width:14px;height:360px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;left:0;"></div>
        <div style="width:14px;height:360px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;left:70px;"></div>
        <div style="width:84px;height:14px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;top:40px;left:0;"></div>
        <div style="width:84px;height:14px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;top:100px;left:0;"></div>
        <div style="width:84px;height:14px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;top:160px;left:0;"></div>
        <div style="width:84px;height:14px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;top:220px;left:0;"></div>
    </div>
    
    <!-- Bottom Curve -->
    <div class="absolute bottom-0 left-0 w-full leading-none">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none" class="w-[calc(100%+1.3px)] h-[100px] fill-[#F4F7FE] block relative z-10">
            <path d="M985.66,92.83C906.67,72,823.78,31,743.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86A600.21,600.21,0,0,1,0,27.35V120H1200V95.8C1132.19,118.92,1055.71,111.31,985.66,92.83Z"></path>
        </svg>
    </div>
</div>

<!-- Floating Navbar - Solid White -->
<nav class="sticky top-6 z-50 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 transition-all duration-300">
    <div class="bg-white rounded-full flex items-center justify-between px-3 py-2 sm:px-6 sm:py-3 shadow-[0_12px_40px_rgba(0,0,0,0.08)] border border-slate-100">
        
        <!-- Left: Logo & Search -->
        <div class="flex items-center gap-6 flex-1">
            <a href="/complaintSystem/student/dashboard.php" class="flex items-center gap-3 pl-2 shrink-0">
                <span class="font-heading font-extrabold text-2xl text-[#4558A7] tracking-tight hidden sm:block">INES <span class="text-[#F5921E]">Voice</span></span>
                <span class="font-heading font-extrabold text-2xl text-[#4558A7] tracking-tight sm:hidden">IV</span>
            </a>

            <!-- Search (Light Gray Pill) -->
            <div class="hidden lg:flex relative flex-1 ml-4 lg:mr-8 max-w-3xl">
                <div class="flex items-center bg-slate-50 hover:bg-slate-100 focus-within:bg-white rounded-full px-5 py-2.5 border border-slate-200 focus-within:border-[#4558A7] transition-all w-full shadow-inner">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 mr-3 text-sm"></i>
                    <input type="text" id="live-search-input" placeholder="Search grievances..." class="bg-transparent border-none outline-none text-sm w-full placeholder-slate-400 text-slate-700 font-medium" autocomplete="off">
                    <i id="search-loading" class="fa-solid fa-spinner fa-spin text-slate-300 hidden"></i>
                </div>
                <!-- Search Dropdown -->
                <div id="search-results-dropdown" class="absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl shadow-2xl border border-slate-100 hidden z-50 overflow-hidden">
                    <div id="search-results-container" class="max-h-80 overflow-y-auto divide-y divide-slate-50"></div>
                </div>
            </div>
        </div>

        <!-- Right: Actions -->
        <div class="flex items-center gap-2 sm:gap-4 pr-1 shrink-0">
            <a href="/complaintSystem/student/dashboard.php" class="font-semibold text-sm px-4 py-2 text-[#F5921E] hover:text-[#d97b16] transition-colors hidden md:block">
                Home
            </a>
            
            <a href="/complaintSystem/notifications.php" class="w-10 h-10 rounded-full text-slate-500 hover:text-[#4558A7] hover:bg-slate-50 flex items-center justify-center transition-colors relative">
                <i class="fa-solid fa-bell text-lg"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="absolute top-2 right-2 w-2.5 h-2.5 bg-[#F5921E] rounded-full border-2 border-white"></span>
                <?php endif; ?>
            </a>

            <!-- User Menu -->
            <div class="relative group ml-1">
                <button class="flex items-center gap-2 bg-[#F5921E] text-white rounded-full p-1 pr-3 hover:bg-[#e0851a] transition-colors shadow-md">
                    <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-sm">
                        <?= $initial ?>
                    </div>
                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </button>
                <div class="absolute right-0 top-full mt-3 w-48 bg-white rounded-2xl shadow-xl py-2 hidden group-hover:block border border-slate-100 z-50">
                    <a href="/complaintSystem/profile.php" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#4558A7] font-medium"><i class="fa-solid fa-user-circle mr-2 opacity-50"></i> Profile</a>
                    <a href="/complaintSystem/auth/logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 font-medium"><i class="fa-solid fa-power-off mr-2 opacity-50"></i> Sign Out</a>
                </div>
            </div>
        </div>

    </div>
</nav>

<!-- Main Grid Layout -->
<div class="relative z-10 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 mt-10 pb-20">
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

    <!-- Left Sidebar -->
    <div class="hidden lg:block lg:col-span-2 space-y-6 sticky top-32">
        
        <!-- Profile Card -->
        <div class="bg-white rounded-[24px] soft-shadow overflow-hidden flex flex-col items-center border border-slate-100/50">
            <div class="h-24 w-full bg-[#4558A7]"></div>
            <!-- Avatar overlapping -->
            <div class="-mt-12 p-2 bg-white rounded-[24px]">
                <div class="w-20 h-20 bg-[#f8faff] rounded-[18px] flex items-center justify-center text-[#4558A7] font-black text-3xl shadow-inner border border-[#eef2ff]">
                    <?= $initial ?>
                </div>
            </div>
            <div class="pb-6 pt-2 text-center w-full">
                <h3 class="font-bold text-slate-900 text-[15px]"><?= htmlspecialchars($_SESSION['full_name']) ?></h3>
                <p class="text-[9px] text-[#4558A7] font-bold uppercase tracking-[0.2em] mt-1 bg-[#4558A7]/10 inline-block px-2 py-0.5 rounded-md">Student</p>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="bg-white rounded-[24px] soft-shadow p-4 border border-slate-100/50 space-y-1">
            <a href="/complaintSystem/post_complaint.php" class="bg-[#F5921E] hover:bg-[#d97b16] text-white flex items-center justify-center gap-2 px-5 py-3.5 rounded-[16px] transition-all font-bold text-sm shadow-md shadow-orange-100">
                <i class="fa-solid fa-pen-to-square"></i> Send complaint
            </a>
            <a href="/complaintSystem/profile.php" class="text-slate-500 hover:bg-slate-50 hover:text-[#4558A7] flex items-center gap-3 px-5 py-3.5 rounded-[16px] transition-all">
                <i class="fa-solid fa-gear w-5 text-center"></i>
                <span class="font-bold text-sm">Settings</span>
            </a>
        </div>
    </div>

    <!-- Main Feed -->
    <div class="col-span-1 lg:col-span-7 space-y-6">
        
        <?php if ($categoryFilter): ?>
            <div class="flex items-center justify-between bg-white soft-shadow rounded-full px-6 py-3 border border-slate-100/50">
                <div class="flex items-center gap-3 text-[#F5921E] font-bold text-sm">
                    <i class="fa-solid fa-hashtag"></i>
                    <?= htmlspecialchars($categoryFilter) ?>
                </div>
                <a href="/complaintSystem/student/dashboard.php" class="text-[10px] font-bold text-slate-400 hover:text-red-500 uppercase tracking-widest">Clear</a>
            </div>
        <?php endif; ?>

        <!-- Post Box Match -->
        <div class="bg-white rounded-full soft-shadow p-3 pr-4 flex items-center gap-4 border border-slate-100/50">
            <div class="w-12 h-12 bg-[#4558A7]/10 rounded-full flex items-center justify-center text-[#4558A7] font-bold text-lg shrink-0">
                <?= $initial ?>
            </div>
            <a href="/complaintSystem/post_complaint.php" class="bg-slate-50 flex-1 rounded-full px-6 py-3.5 text-sm font-medium text-slate-400 hover:bg-slate-100 transition-colors border border-slate-100 cursor-text">
                What's on your mind, <?= $firstName ?>?
            </a>
        </div>

        <!-- Complaint Cards -->
        <div class="space-y-6" id="complaint-feed">
            <?php foreach ($complaints as $c):
                $author = $c['is_anonymous'] ? 'Anonymous Student' : htmlspecialchars($c['full_name']);
                $cardInitial = strtoupper(substr($author, 0, 1));
            ?>
            <div class="bg-white rounded-[32px] soft-shadow p-8 sm:p-10 transition-transform hover:-translate-y-1 duration-300 border border-slate-100/50">
                
                <!-- Header Match -->
                <div class="flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-4 mb-8">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-[#4558A7] rounded-full flex items-center justify-center text-white font-bold text-lg shadow-md shrink-0">
                            <?= $cardInitial ?>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900 text-sm"><?= $author ?></h4>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-0.5"><?= time_elapsed_string($c['created_at']) ?></p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <!-- Urgency Badge -->
                        <?php 
                        $uColor = 'bg-slate-50 border-slate-200 text-slate-600';
                        if ($c['urgency_level'] == 'low') $uColor = 'bg-[#4558A7]/10 border-[#4558A7]/20 text-[#4558A7]';
                        if ($c['urgency_level'] == 'medium') $uColor = 'bg-yellow-50 border-yellow-200 text-yellow-700';
                        if ($c['urgency_level'] == 'high') $uColor = 'bg-orange-50 border-orange-200 text-orange-600';
                        if ($c['urgency_level'] == 'critical') $uColor = 'bg-red-50 border-red-200 text-red-600';
                        ?>
                        <span class="px-3 py-1.5 rounded-full border <?= $uColor ?> text-[9px] font-black uppercase tracking-[0.15em] flex items-center justify-center">
                            <?= htmlspecialchars($c['urgency_level']) ?>
                        </span>
                        
                        <!-- Status Badge -->
                        <?php 
                        $dotColor = 'bg-amber-400';
                        if ($c['status'] == 'in_progress') $dotColor = 'bg-[#4558A7]';
                        if ($c['status'] == 'resolved') $dotColor = 'bg-[#F5921E]'; // Using brand orange for solved for pop
                        ?>
                        <span class="px-3 py-1.5 rounded-full border border-slate-200 text-[9px] font-black text-slate-500 tracking-[0.1em] flex items-center gap-1.5 uppercase">
                            <span class="w-1.5 h-1.5 rounded-full <?= $dotColor ?>"></span> <?= str_replace('_', ' ', $c['status']) ?>
                        </span>
                    </div>
                </div>

                <!-- Body Match (Large Typography) -->
                <div class="mb-8 cursor-pointer" onclick="window.location.href='/complaintSystem/complaint_detail.php?id=<?= $c['id'] ?>'">
                    <p class="text-[20px] md:text-[24px] lg:text-[26px] text-[#1E293B] font-medium leading-[1.4] tracking-tight">
                        "<?= nl2br(htmlspecialchars($c['complaint_text'])) ?>"
                    </p>
                </div>

                <!-- Footer / Actions Match -->
                <div class="flex flex-wrap items-center justify-between gap-4 mt-4">
                    <?php if ($c['category']): ?>
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="/complaintSystem/student/dashboard.php?category=<?= urlencode($c['category']) ?>" class="px-4 py-2 rounded-full border border-[#4558A7]/10 text-[#4558A7] hover:bg-[#4558A7]/5 text-[11px] font-bold flex items-center gap-1.5 transition-colors">
                                <i class="fa-solid fa-hashtag text-[#4558A7]/50"></i> <?= strtoupper(htmlspecialchars($c['category'])) ?>
                            </a>
                            <span class="px-4 py-2 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-700 text-[10px] font-black uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-building-user text-indigo-500/70"></i> Solver: <?= htmlspecialchars(getHandlingOffice($c['category'], $c['student_department'] ?? null)) ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <div></div>
                    <?php endif; ?>

                    <a href="/complaintSystem/complaint_detail.php?id=<?= $c['id'] ?>" class="text-[11px] font-black text-[#4558A7] uppercase tracking-widest hover:underline flex items-center gap-1.5">
                        More on complaint <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($complaints)): ?>
                <div class="bg-white rounded-[32px] soft-shadow p-16 text-center border border-slate-100/50">
                    <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fa-regular fa-folder-open text-3xl text-slate-300"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-lg mb-2">No complaints Yet</h3>
                    <p class="text-slate-500 text-sm">Be the first to share your thoughts.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Sidebar -->
    <div class="hidden lg:block lg:col-span-3 space-y-6 sticky top-32">
        <!-- Trending Match -->
        <div class="bg-white rounded-[24px] soft-shadow p-6 border border-slate-100/50">
            <h3 class="flex items-center gap-3 font-bold text-xs uppercase tracking-widest mb-6 text-slate-800">
                <div class="w-8 h-8 bg-[#F5921E]/10 rounded-full flex items-center justify-center text-[#F5921E]">
                    <i class="fa-solid fa-fire"></i>
                </div>
                Trending
            </h3>
            
            <div class="space-y-1">
                <?php foreach ($trending as $index => $t): ?>
                    <a href="/complaintSystem/student/dashboard.php?category=<?= urlencode($t['category']) ?>" class="flex items-center justify-between py-3 px-2 hover:bg-slate-50 rounded-xl transition-colors group">
                        <div>
                            <h4 class="font-bold text-slate-800 text-[11px] uppercase tracking-wide group-hover:text-[#4558A7] transition-colors">#<?= htmlspecialchars($t['category']) ?></h4>
                            <p class="text-[9px] text-slate-400 font-bold uppercase mt-1"><?= $t['cnt'] ?> Complaints</p>
                        </div>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-[#F5921E] transition-colors group-hover:translate-x-1"></i>
                    </a>
                    <?php if ($index < count($trending) - 1): ?>
                        <div class="h-px bg-slate-50 mx-2"></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="text-center px-4 pt-4">
            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">&copy; 2026 INES Voice</p>
        </div>
    </div>

</div>
</div>

</body>
</html>
