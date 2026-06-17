<?php
// admin/reports.php
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Access control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'moderator'])) {
    header('Location: ../index.php'); exit;
}

// Comprehensive Metrics
$total = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$resolved = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='resolved'")->fetchColumn();
$pending = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='pending'")->fetchColumn();
$inProgress = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='in_progress'")->fetchColumn();

// Breakdown by category
$categories = $pdo->query("SELECT category, COUNT(*) as cnt FROM complaints GROUP BY category")->fetchAll();

// Breakdown by urgency
$urgencies = $pdo->query("SELECT urgency_level, COUNT(*) as cnt FROM complaints GROUP BY urgency_level")->fetchAll();

// Most active departments (from users table)
$departments = $pdo->query("SELECT department, COUNT(*) as cnt FROM users WHERE role='student' AND department IS NOT NULL GROUP BY department ORDER BY cnt DESC LIMIT 5")->fetchAll();

$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytical Reports — INES Voice</title>
    <link rel="icon" type="image/png" href="/complaintSystem/assets/ines-logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F7FE; }
        .font-heading { font-family: 'Outfit', sans-serif; }
        .soft-shadow { box-shadow: 0 12px 40px rgba(0, 0, 0, 0.04); }
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            .bg-white { background: white !important; }
            .soft-shadow { box-shadow: none !important; border: 1px solid #eee !important; }
            .fixed { position: static !important; }
        }
    </style>
</head>
<body class="antialiased overflow-x-hidden relative min-h-screen">

<!-- ─── Hero Background ─── -->
<div class="fixed top-0 left-0 w-full h-[50vh] z-0 overflow-hidden bg-[#4558A7] no-print">
    <div class="absolute bottom-0 left-0 w-full leading-none">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none" class="w-[calc(100%+1.3px)] h-[100px] fill-[#F4F7FE] block relative z-10">
            <path d="M985.66,92.83C906.67,72,823.78,31,743.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86A600.21,600.21,0,0,1,0,27.35V120H1200V95.8C1132.19,118.92,1055.71,111.31,985.66,92.83Z"></path>
        </svg>
    </div>
</div>

<div class="no-print"><?php include 'includes/navbar.php'; ?></div>

<div class="relative z-10 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 mt-10 pb-20">
    <div class="space-y-8">
            
            <!-- Report Header -->
            <div class="bg-white rounded-[32px] soft-shadow p-10 border border-slate-100/50 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                <div>
                    <div class="inline-flex items-center gap-2 mb-3 px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest bg-indigo-50 text-indigo-600 border border-indigo-100">
                        <i class="fa-solid fa-chart-line"></i> Analytics Engine
                    </div>
                    <h1 class="font-heading font-black text-slate-900 text-3xl">Grievance <span class="text-[#4558A7]">Report</span></h1>
                    <p class="text-slate-400 text-sm font-medium mt-2">Generated on <?= date('F j, Y — H:i') ?> by Admin Control</p>
                </div>
                <div class="flex items-center gap-3 no-print">
                    <button onclick="window.print()" class="bg-[#F5921E] text-white px-8 py-3.5 rounded-full text-xs font-black uppercase tracking-widest shadow-lg shadow-[#F5921E]/20 hover:scale-105 transition-all flex items-center gap-2">
                        <i class="fa-solid fa-print"></i> Print PDF
                    </button>
                </div>
            </div>

    <!-- Summary Grid -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-[24px] p-6 soft-shadow border border-slate-100/50">
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Total</p>
            <h4 class="text-3xl font-black font-heading text-slate-900"><?= $total ?></h4>
        </div>
        <div class="bg-white rounded-[24px] p-6 soft-shadow border border-slate-100/50">
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 text-green-500">Resolved</p>
            <h4 class="text-3xl font-black font-heading text-green-600"><?= $resolved ?></h4>
        </div>
        <div class="bg-white rounded-[24px] p-6 soft-shadow border border-slate-100/50">
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 text-amber-500">Pending</p>
            <h4 class="text-3xl font-black font-heading text-amber-500"><?= $pending ?></h4>
        </div>
        <div class="bg-white rounded-[24px] p-6 soft-shadow border border-slate-100/50">
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 text-blue-500">Active</p>
            <h4 class="text-3xl font-black font-heading text-blue-600"><?= $inProgress ?></h4>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <div class="bg-white rounded-[32px] soft-shadow p-8 border border-slate-100/50">
            <h3 class="font-heading font-black text-slate-900 text-sm uppercase tracking-widest mb-8 flex items-center gap-3">
                Category Breakdown
            </h3>
            <div class="h-[300px]"><canvas id="catChart"></canvas></div>
        </div>
        <div class="bg-white rounded-[32px] soft-shadow p-8 border border-slate-100/50">
            <h3 class="font-heading font-black text-slate-900 text-sm uppercase tracking-widest mb-8 flex items-center gap-3">
                Urgency Distribution
            </h3>
            <div class="h-[300px]"><canvas id="urgChart"></canvas></div>
        </div>
    </div>

    <!-- Data Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bg-white rounded-[32px] soft-shadow border border-slate-100/50 overflow-hidden">
            <div class="px-8 py-6 bg-slate-50/50 border-b border-slate-100">
                <h3 class="font-heading font-black text-slate-900 text-xs uppercase tracking-widest">Departmental Activity</h3>
            </div>
            <div class="divide-y divide-slate-50">
                <?php foreach ($departments as $d): ?>
                <div class="px-8 py-4 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600"><?= htmlspecialchars($d['department']) ?></span>
                    <span class="text-xs font-black text-[#4558A7]"><?= $d['cnt'] ?> Students</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="bg-white rounded-[32px] soft-shadow border border-slate-100/50 overflow-hidden text-center flex flex-col items-center justify-center p-12">
            <div class="w-16 h-16 rounded-full bg-indigo-50 text-indigo-500 flex items-center justify-center mb-6 shadow-inner border border-indigo-100">
                <i class="fa-solid fa-file-shield text-2xl"></i>
            </div>
            <h4 class="font-heading font-black text-slate-900 text-lg uppercase tracking-widest">Confidential Report</h4>
            <p class="text-xs text-slate-400 mt-2 leading-relaxed">This document is restricted to administrative staff. Unauthorized distribution is prohibited under university policy.</p>
        </div>
    </div>
        </div>
    </div>

<script>
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#94a3b8';

// Category Chart
new Chart(document.getElementById('catChart').getContext('2d'), {
    type: 'pie',
    data: {
        labels: <?= json_encode(array_column($categories, 'category')) ?>,
        datasets: [{ 
            data: <?= json_encode(array_column($categories, 'cnt')) ?>, 
            backgroundColor: ['#4558A7', '#F5921E', '#6366f1', '#10b981', '#f59e0b', '#ef4444'],
            borderWidth: 0
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }
});

// Urgency Chart
new Chart(document.getElementById('urgChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($urgencies, 'urgency_level')) ?>,
        datasets: [{ 
            label: 'Total',
            data: <?= json_encode(array_column($urgencies, 'cnt')) ?>, 
            backgroundColor: '#4558A7',
            borderRadius: 12
        }]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: false, 
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>

</body>
</html>
