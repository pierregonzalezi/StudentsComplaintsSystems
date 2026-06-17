<?php
// admin/includes/navbar.php
$current_page = basename($_SERVER['PHP_SELF']);
$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
$firstName = explode(' ', $_SESSION['full_name'])[0];

// Fetch unread count for badge if possible
$unreadNotif = 0;
if (isset($pdo)) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $unreadNotif = $stmt->fetchColumn();
}
?>

<!-- Floating Navbar - Solid White (Exactly matching student dashboard) -->
<nav class="sticky top-6 z-50 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 transition-all duration-300">
    <div class="bg-white rounded-full flex items-center justify-between px-3 py-2 sm:px-6 sm:py-3 shadow-[0_12px_40px_rgba(0,0,0,0.08)] border border-slate-100">
        
        <!-- Left: Logo -->
        <div class="flex items-center gap-6 flex-1">
            <a href="/complaintSystem/admin/dashboard.php" class="flex items-center gap-3 pl-2 shrink-0">
                <span class="font-heading font-extrabold text-2xl text-[#4558A7] tracking-tight hidden sm:block">INES <span class="text-[#F5921E]">Voice</span> <span class="text-[10px] bg-[#4558A7]/10 text-[#4558A7] px-2 py-1 rounded-lg ml-2 font-black uppercase tracking-widest">Admin</span></span>
                <span class="font-heading font-extrabold text-2xl text-[#4558A7] tracking-tight sm:hidden">IV</span>
            </a>
        </div>

        <!-- Center: Links (Desktop) -->
        <div class="hidden lg:flex items-center gap-2 bg-slate-50/50 p-1 rounded-full border border-slate-100/50">
            <a href="/complaintSystem/admin/dashboard.php" 
               class="px-6 py-2.5 rounded-full text-sm font-bold transition-all <?= $current_page === 'dashboard.php' ? 'bg-[#4558A7] text-white shadow-lg shadow-[#4558A7]/30' : 'text-slate-500 hover:text-[#4558A7]' ?>">
                Home
            </a>
            <a href="/complaintSystem/admin/manage_complaints.php" 
               class="px-6 py-2.5 rounded-full text-sm font-bold transition-all <?= $current_page === 'manage_complaints.php' ? 'bg-[#4558A7] text-white shadow-lg shadow-[#4558A7]/30' : 'text-slate-500 hover:text-[#4558A7]' ?>">
                Complaints
            </a>
            <!-- <a href="/complaintSystem/admin/manage_users.php" 
               class="px-6 py-2.5 rounded-full text-sm font-bold transition-all <?= $current_page === 'manage_users.php' ? 'bg-[#4558A7] text-white shadow-lg shadow-[#4558A7]/30' : 'text-slate-500 hover:text-[#4558A7]' ?>">
                Users
            </a> -->
            <a href="/complaintSystem/admin/manage_staff.php" 
               class="px-6 py-2.5 rounded-full text-sm font-bold transition-all <?= $current_page === 'manage_staff.php' ? 'bg-[#4558A7] text-white shadow-lg shadow-[#4558A7]/30' : 'text-slate-500 hover:text-[#4558A7]' ?>">
                Staff
            </a>
            <a href="/complaintSystem/admin/reports.php" 
               class="px-6 py-2.5 rounded-full text-sm font-bold transition-all <?= $current_page === 'reports.php' ? 'bg-[#4558A7] text-white shadow-lg shadow-[#4558A7]/30' : 'text-slate-500 hover:text-[#4558A7]' ?>">
                Reports
            </a>
        </div>

        <!-- Right: Actions -->
        <div class="flex items-center gap-2 sm:gap-4 pr-1 shrink-0 flex-1 justify-end">

            <!-- User Menu -->
            <div class="relative group ml-1">
                <button class="flex items-center gap-2 bg-[#F5921E] text-white rounded-full p-1 pr-3 hover:bg-[#e0851a] transition-colors shadow-md">
                    <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-sm">
                        <?= $initial ?>
                    </div>
                    <div class="text-left hidden sm:block leading-none">
                        <p class="text-[10px] font-black uppercase tracking-widest opacity-80"><?= $firstName ?></p>
                    </div>
                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </button>
                <div class="absolute right-0 top-full mt-3 w-56 bg-white rounded-[24px] shadow-[0_20px_50px_rgba(0,0,0,0.15)] py-2 hidden group-hover:block border border-slate-100 z-50 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-50 bg-slate-50/50 mb-1">
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1">Administrator</p>
                        <p class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($_SESSION['full_name']) ?></p>
                    </div>
                    <a href="/complaintSystem/profile_settings.php" class="block px-5 py-3 text-sm text-slate-600 hover:bg-slate-50 hover:text-[#4558A7] font-bold transition-all">
                        <i class="fa-solid fa-gauge-high mr-3 opacity-40"></i> Profile settings
                    </a>
                    <a href="/complaintSystem/auth/logout.php" class="block px-5 py-3 text-sm text-red-600 hover:bg-red-50 font-bold transition-all">
                        <i class="fa-solid fa-power-off mr-3 opacity-40"></i> Sign Out
                    </a>
                </div>
            </div>

            <!-- Mobile menu button -->
            <button id="mobile-menu-btn" class="lg:hidden w-10 h-10 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-50">
                <i class="fa-solid fa-bars-staggered"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Menu Dropdown -->
    <div id="mobile-menu" class="hidden lg:hidden absolute top-full left-4 right-4 mt-2 bg-white rounded-[32px] shadow-2xl border border-slate-100 overflow-hidden p-4">
        <div class="flex flex-col gap-2">
            <a href="/complaintSystem/admin/dashboard.php" class="px-6 py-4 rounded-2xl font-bold text-sm <?= $current_page === 'dashboard.php' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600' ?>">Home</a>
            <a href="/complaintSystem/admin/manage_complaints.php" class="px-6 py-4 rounded-2xl font-bold text-sm <?= $current_page === 'manage_complaints.php' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600' ?>">Complaints</a>
            <!-- <a href="/complaintSystem/admin/manage_users.php" class="px-6 py-4 rounded-2xl font-bold text-sm <?= $current_page === 'manage_users.php' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600' ?>">Users</a> -->
            <a href="/complaintSystem/admin/manage_staff.php" class="px-6 py-4 rounded-2xl font-bold text-sm <?= $current_page === 'manage_staff.php' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600' ?>">Staff</a>
            <a href="/complaintSystem/admin/reports.php" class="px-6 py-4 rounded-2xl font-bold text-sm <?= $current_page === 'reports.php' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600' ?>">Reports</a>
            <hr class="my-2 border-slate-50">
            <a href="/complaintSystem/auth/logout.php" class="px-6 py-4 rounded-2xl font-bold text-sm text-red-600">Sign Out</a>
        </div>
    </div>
</nav>

<script>
document.getElementById('mobile-menu-btn')?.addEventListener('click', () => {
    const menu = document.getElementById('mobile-menu');
    menu.classList.toggle('hidden');
    menu.classList.add('animate-in', 'fade-in', 'slide-in-from-top-2');
});
</script>
