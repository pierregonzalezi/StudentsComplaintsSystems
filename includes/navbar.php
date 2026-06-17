<?php
// includes/navbar.php
$isLoggedIn = isset($_SESSION['user_id']);
$role = $isLoggedIn ? $_SESSION['role'] : null;

$unreadCount = 0;
if ($isLoggedIn && isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $unreadCount = $stmt->fetchColumn();
    } catch (PDOException $e) {
        $unreadCount = 0;
    }
}
?>
<nav class="navbar">
    <div class="container">
        <div class="flex items-center gap-8">
            <div class="flex-shrink-0 flex items-center">
                <a href="/complaintSystem/index.php" class="text-indigo-600 font-black text-2xl flex items-center gap-3 tracking-tighter">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-lg" style="background:var(--slate-200)">
                <img src="assets/ines-logo.png" alt="Logo">
            </div>
                    <span class="hidden sm:inline font-heading font-bold text-xl text-slate-900">INES <span style="color:var(--orange)">Voice</span></span>
                </a>
            </div>
                
                <!-- Live Search -->
                <div class="hidden lg:flex relative">
                    <div class="flex items-center bg-slate-100 rounded-xl px-4 py-2 border border-transparent focus-within:border-indigo-300 focus-within:bg-white transition-all w-80 shadow-inner">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 mr-3"></i>
                        <input type="text" id="live-search-input" placeholder="Search grievances..." class="bg-transparent border-none outline-none text-sm w-full placeholder-slate-400 text-slate-600" autocomplete="off">
                        <i id="search-loading" class="fa-solid fa-spinner fa-spin text-slate-300 hidden"></i>
                    </div>
                    
                    <!-- Search Results Dropdown -->
                    <div id="search-results-dropdown" class="absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl shadow-2xl border border-slate-100 hidden z-50 overflow-hidden transition-all">
                        <div id="search-results-container" class="max-h-96 overflow-y-auto divide-y divide-slate-50">
                            <!-- Results will be injected here via JS -->
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-6">
                <?php if ($isLoggedIn): ?>
                    <a href="/complaintSystem/index.php" class="text-slate-500 hover:text-indigo-600 p-2 rounded-xl transition-all group flex flex-col items-center">
                        <i class="fa-solid fa-house-chimney text-xl"></i>
                        <span class="text-[10px] font-bold mt-1 uppercase hidden sm:block">Home</span>
                    </a>
                    
                    <a href="/complaintSystem/notifications.php" class="text-slate-500 hover:text-indigo-600 p-2 rounded-xl transition-all group flex flex-col items-center relative">
                        <i class="fa-solid fa-bell text-xl"></i>
                        <span class="text-[10px] font-bold mt-1 uppercase hidden sm:block">Inbox</span>
                        <?php if ($unreadCount > 0): ?>
                            <span class="absolute top-1 right-2 w-4 h-4 bg-red-500 rounded-full border border-white text-white text-[9px] font-bold flex items-center justify-center">
                                <?= $unreadCount > 9 ? '9+' : $unreadCount ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    
                    <?php if ($role === 'admin' || $role === 'moderator'): ?>
                        <a href="/complaintSystem/admin/dashboard.php" class="text-slate-500 hover:text-indigo-600 p-2 rounded-xl transition-all group flex flex-col items-center">
                            <i class="fa-solid fa-chart-pie text-xl"></i>
                            <span class="text-[10px] font-bold mt-1 uppercase hidden sm:block">Admin</span>
                        </a>
                    <?php elseif ($role === 'staff'): ?>
                        <a href="/complaintSystem/staff_dashboard.php" class="text-slate-500 hover:text-indigo-600 p-2 rounded-xl transition-all group flex flex-col items-center">
                            <i class="fa-solid fa-gauge-high text-xl"></i>
                            <span class="text-[10px] font-bold mt-1 uppercase hidden sm:block">Dashboard</span>
                        </a>
                    <?php endif; ?>
                    
                    <div class="h-8 w-px bg-slate-200 mx-1 hidden sm:block"></div>

                    <div class="relative group">
                        <button class="flex items-center gap-2 p-1 rounded-full hover:bg-slate-100 transition-all border border-transparent hover:border-slate-200">
                            <div class="w-9 h-9 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold shadow-md">
                                <?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?>
                            </div>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 mr-1 hidden sm:block"></i>
                        </button>
                        <div class="absolute right-0 w-56 mt-2 glass rounded-2xl shadow-2xl py-2 hidden group-hover:block border border-slate-200 animate-in fade-in slide-in-from-top-2 duration-200">
                            <div class="px-4 py-3 border-b border-slate-100 mb-2">
                                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Signed in as</p>
                                <p class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($_SESSION['full_name']) ?></p>
                            </div>
                            <a href="/complaintSystem/profile.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors">
                                <i class="fa-solid fa-user-circle text-lg opacity-70"></i> My Profile
                            </a>
                            <hr class="my-2 border-slate-100">
                            <a href="/complaintSystem/auth/logout.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors font-semibold">
                                <i class="fa-solid fa-power-off text-lg opacity-70"></i> Sign Out
                            </a>
                        </div>
                    </div>
            <?php else: ?>
                <a href="javascript:void(0)" onclick="openAuthModal('login')" class="text-slate-600 hover:text-indigo-600 px-4 py-2 rounded-xl font-bold transition-all">Log In</a>
                <a href="javascript:void(0)" onclick="openAuthModal('register')" class="btn-orange">Get Started</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php include 'auth_modal.php'; ?>

