<?php
// admin/dashboard.php
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Access control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'moderator'])) {
    header('Location: ../index.php'); exit;
}

// Fetch stats for the dashboard
$totalComplaints   = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$resolvedComplaints= $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='resolved'")->fetchColumn();
$pendingComplaints = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='pending'")->fetchColumn();
$totalUsers        = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$resolutionRate    = $totalComplaints > 0 ? round(($resolvedComplaints / $totalComplaints) * 100) : 0;

// Chart data — Category
$catData   = $pdo->query("SELECT category, COUNT(*) as cnt FROM complaints WHERE category IS NOT NULL GROUP BY category")->fetchAll();
$catLabels = []; $catValues = [];
foreach ($catData as $r) { $catLabels[] = ucfirst($r['category']); $catValues[] = $r['cnt']; }

// Chart data — Urgency
$urgData   = $pdo->query("SELECT urgency_level, COUNT(*) as cnt FROM complaints WHERE urgency_level IS NOT NULL GROUP BY urgency_level")->fetchAll();
$urgLabels = []; $urgValues = []; $urgColors = [];
foreach ($urgData as $r) { 
    $urgLabels[] = ucfirst($r['urgency_level']); $urgValues[] = $r['cnt']; 
    $urgColors[] = match($r['urgency_level']) { 'critical'=>'#ef4444','high'=>'#f59e0b','medium'=>'#6366f1',default=>'#10b981' };
}

// Recent complaints
$recentComplaints = $pdo->query("
    SELECT c.*, u.full_name FROM complaints c LEFT JOIN users u ON c.user_id=u.id
    ORDER BY c.created_at DESC LIMIT 6
")->fetchAll();

$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
$firstName = explode(' ', $_SESSION['full_name'])[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — INES Voice</title>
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
        .glass { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); }
    </style>
</head>
<body class="antialiased overflow-x-hidden relative min-h-screen">

<!-- ─── Hero Background (Exactly matching student/dashboard.php) ─── -->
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

<?php include 'includes/navbar.php'; ?>


<!-- ─── Main Content Layout ─── -->
<div class="relative z-10 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 mt-10 pb-20">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- Left Sidebar (Admin Navigation) -->
        <div class="hidden lg:block lg:col-span-3 space-y-6 sticky top-32">
            
            <!-- Admin Profile Card -->
            <div class="bg-white rounded-[32px] soft-shadow overflow-hidden flex flex-col items-center border border-slate-100/50">
                <div class="h-24 w-full bg-[#4558A7]"></div>
                <div class="-mt-12 p-2 bg-white rounded-[24px]">
                    <div class="w-20 h-20 bg-[#f8faff] rounded-[20px] flex items-center justify-center text-[#4558A7] font-black text-3xl shadow-inner border border-[#eef2ff]">
                        <?= $initial ?>
                    </div>
                </div>
                <div class="pb-8 pt-4 text-center w-full px-6">
                    <h3 class="font-black text-slate-900 text-lg leading-tight"><?= htmlspecialchars($_SESSION['full_name']) ?></h3>
                    <p class="text-[10px] text-[#4558A7] font-black uppercase tracking-[0.2em] mt-2 bg-[#4558A7]/5 inline-block px-4 py-1.5 rounded-full border border-[#4558A7]/10">System Admin</p>
                </div>
            </div>
        </div>

        <!-- Main Feed Area (Stats & Recent activity) -->
        <div class="col-span-1 lg:col-span-9 space-y-8">
            
            <!-- Stats Row -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <!-- Total -->
                <div class="bg-white rounded-[32px] p-8 soft-shadow border border-slate-100/50 hover:-translate-y-1 transition-transform">
                    <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center mb-6 shadow-sm border border-indigo-100/50">
                        <i class="fa-solid fa-folder-open text-xl"></i>
                    </div>
                    <p class="text-[10px] text-slate-400 font-black uppercase tracking-widest mb-1">Total Cases</p>
                    <h4 class="font-heading font-black text-3xl text-slate-900"><?= $totalComplaints ?></h4>
                </div>
                <!-- Pending -->
                <div class="bg-white rounded-[32px] p-8 soft-shadow border border-slate-100/50 hover:-translate-y-1 transition-transform">
                    <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-2xl flex items-center justify-center mb-6 shadow-sm border border-amber-100/50">
                        <i class="fa-solid fa-hourglass-half text-xl"></i>
                    </div>
                    <p class="text-[10px] text-slate-400 font-black uppercase tracking-widest mb-1">Pending</p>
                    <h4 class="font-heading font-black text-3xl text-slate-900"><?= $pendingComplaints ?></h4>
                </div>
                <!-- Resolved -->
                <div class="bg-white rounded-[32px] p-8 soft-shadow border border-slate-100/50 hover:-translate-y-1 transition-transform">
                    <div class="w-12 h-12 bg-green-50 text-green-600 rounded-2xl flex items-center justify-center mb-6 shadow-sm border border-green-100/50">
                        <i class="fa-solid fa-check-double text-xl"></i>
                    </div>
                    <p class="text-[10px] text-slate-400 font-black uppercase tracking-widest mb-1">Resolved</p>
                    <h4 class="font-heading font-black text-3xl text-slate-900"><?= $resolvedComplaints ?></h4>
                </div>
                <!-- Rate -->
                <div class="bg-white rounded-[32px] p-8 soft-shadow border border-slate-100/50 hover:-translate-y-1 transition-transform">
                    <div class="w-12 h-12 bg-purple-50 text-purple-600 rounded-2xl flex items-center justify-center mb-6 shadow-sm border border-purple-100/50">
                        <i class="fa-solid fa-chart-line text-xl"></i>
                    </div>
                    <p class="text-[10px] text-slate-400 font-black uppercase tracking-widest mb-1">Success Rate</p>
                    <h4 class="font-heading font-black text-3xl text-slate-900"><?= $resolutionRate ?>%</h4>
                </div>
            </div>

            <!-- Charts & Lists -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Recent Activity Table -->
                <div class="bg-white rounded-[32px] soft-shadow border border-slate-100/50 overflow-hidden">
                    <div class="px-8 py-6 border-b border-slate-50 flex items-center justify-between">
                        <h3 class="font-heading font-black text-slate-900 text-sm uppercase tracking-widest flex items-center gap-3">
                            <i class="fa-solid fa-clock-rotate-left text-[#4558A7]"></i> Recent activity
                        </h3>
                        <a href="manage_complaints.php" class="text-[10px] font-black text-[#F5921E] uppercase tracking-widest hover:underline">View All</a>
                    </div>
                    <div class="divide-y divide-slate-50">
                        <?php foreach ($recentComplaints as $c): ?>
                        <div class="px-8 py-5 flex items-center justify-between hover:bg-slate-50/50 transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-full bg-slate-50 flex items-center justify-center text-slate-400 font-bold text-xs border border-slate-100">
                                    <?= strtoupper(substr($c['is_anonymous'] ? 'A' : $c['full_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-800 line-clamp-1"><?= htmlspecialchars($c['complaint_text']) ?></p>
                                    <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest mt-1"><?= $c['is_anonymous'] ? 'Anonymous Student' : htmlspecialchars($c['full_name']) ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="px-3 py-1 rounded-full text-[8px] font-black uppercase tracking-widest border border-slate-200 text-slate-500">
                                    <?= $c['status'] ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Category Chart -->
                <div class="bg-white rounded-[32px] soft-shadow border border-slate-100/50 p-8">
                    <h3 class="font-heading font-black text-slate-900 text-sm uppercase tracking-widest mb-8 flex items-center gap-3">
                        <i class="fa-solid fa-chart-simple text-[#4558A7]"></i> Distribution
                    </h3>
                    <div class="h-[240px]"><canvas id="categoryChart"></canvas></div>
                </div>

                <!-- Urgency Chart (NEW) -->
                <div class="bg-white rounded-[32px] soft-shadow border border-slate-100/50 p-8">
                    <h3 class="font-heading font-black text-slate-900 text-sm uppercase tracking-widest mb-8 flex items-center gap-3">
                        <i class="fa-solid fa-bolt-lightning text-[#F5921E]"></i> Urgency Analysis
                    </h3>
                    <div class="h-[240px]"><canvas id="urgencyChart"></canvas></div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
// Charts Styling
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#94a3b8';

// Category Chart
new Chart(document.getElementById('categoryChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($catLabels) ?>,
        datasets: [{ 
            data: <?= json_encode($catValues) ?>, 
            backgroundColor: ['#4558A7', '#F5921E', '#6366f1', '#10b981', '#f59e0b', '#ef4444'],
            borderWidth: 0,
            hoverOffset: 15
        }]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: false, 
        cutout: '75%',
        plugins: {
            legend: { position: 'bottom', labels: { padding: 20, font: { size: 10, weight: 'bold' }, usePointStyle: true, pointStyle: 'circle' } }
        }
    }
});

// Urgency Chart
new Chart(document.getElementById('urgencyChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($urgLabels) ?>,
        datasets: [{ 
            label: 'Complaints',
            data: <?= json_encode($urgValues) ?>, 
            backgroundColor: <?= json_encode($urgColors) ?>,
            borderRadius: 12,
            barThickness: 25
        }]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: false, 
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: { beginAtZero: true, grid: { borderDash: [4, 4], color: '#f1f5f9' }, ticks: { font: { size: 10, weight: 'bold' } } },
            x: { grid: { display: false }, ticks: { font: { size: 10, weight: 'bold' } } }
        }
    }
});
</script>

</body>
</html>
