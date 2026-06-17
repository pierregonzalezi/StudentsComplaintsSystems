<?php
// admin/includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
?>
<div class="bg-white rounded-[32px] soft-shadow p-5 border border-slate-100/50">
    <nav class="flex flex-col gap-2">
        <a href="dashboard.php" class="flex items-center gap-4 px-6 py-4 rounded-[20px] transition-all <?= $current_page === 'dashboard.php' ? 'bg-[#4558A7] text-white shadow-xl shadow-[#4558A7]/20' : 'text-slate-500 hover:bg-slate-50 hover:text-[#4558A7]' ?>">
            <i class="fa-solid fa-gauge-high w-5 text-center"></i> 
            <span class="font-bold text-sm">Dashboard</span>
        </a>
        <a href="manage_complaints.php" class="flex items-center gap-4 px-6 py-4 rounded-[20px] transition-all <?= $current_page === 'manage_complaints.php' ? 'bg-[#4558A7] text-white shadow-xl shadow-[#4558A7]/20' : 'text-slate-500 hover:bg-slate-50 hover:text-[#4558A7]' ?>">
            <i class="fa-solid fa-list-check w-5 text-center"></i> 
            <span class="font-bold text-sm">Manage Feed</span>
        </a>
        <a href="manage_users.php" class="flex items-center gap-4 px-6 py-4 rounded-[20px] transition-all <?= $current_page === 'manage_users.php' ? 'bg-[#4558A7] text-white shadow-xl shadow-[#4558A7]/20' : 'text-slate-500 hover:bg-slate-50 hover:text-[#4558A7]' ?>">
            <i class="fa-solid fa-users w-5 text-center"></i> 
            <span class="font-bold text-sm">Students List</span>
        </a>
        <a href="manage_staff.php" class="flex items-center gap-4 px-6 py-4 rounded-[20px] transition-all <?= $current_page === 'manage_staff.php' ? 'bg-[#4558A7] text-white shadow-xl shadow-[#4558A7]/20' : 'text-slate-500 hover:bg-slate-50 hover:text-[#4558A7]' ?>">
            <i class="fa-solid fa-user-shield w-5 text-center"></i> 
            <span class="font-bold text-sm">Manage Staff</span>
        </a>
        <a href="reports.php" class="flex items-center gap-4 px-6 py-4 rounded-[20px] transition-all <?= $current_page === 'reports.php' ? 'bg-[#4558A7] text-white shadow-xl shadow-[#4558A7]/20' : 'text-slate-500 hover:bg-slate-50 hover:text-[#4558A7]' ?>">
            <i class="fa-solid fa-chart-line w-5 text-center"></i> 
            <span class="font-bold text-sm">Analytics Reports</span>
        </a>
    </nav>
</div>
