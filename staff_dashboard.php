<?php
// staff_dashboard.php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Access control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: index.php'); exit;
}

$staff_id = $_SESSION['user_id'];
$staff_role = $_SESSION['staff_role'];
$department = $_SESSION['department'];

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $complaint_id = (int)$_POST['complaint_id'];
    $new_status   = $_POST['status'];

    if (in_array($new_status, ['pending', 'in_progress', 'resolved'])) {
        // HODs can update any complaint from a student in their department
        // Other staff can only update complaints assigned to them
        if ($staff_role === 'hod' && $department) {
            $stmt = $pdo->prepare("
                UPDATE complaints SET status=?, assigned_to=COALESCE(assigned_to, ?)
                WHERE id=? AND user_id IN (
                    SELECT id FROM users WHERE department=? AND role='student'
                )
            ");
            $updated = $stmt->execute([$new_status, $staff_id, $complaint_id, $department]);
        } else {
            $stmt = $pdo->prepare("UPDATE complaints SET status=? WHERE id=? AND assigned_to=?");
            $updated = $stmt->execute([$new_status, $complaint_id, $staff_id]);
        }

        if ($updated && $stmt->rowCount() > 0) {
            // Notify student
            $owner = $pdo->prepare("SELECT user_id FROM complaints WHERE id=?");
            $owner->execute([$complaint_id]);
            $owner_id = $owner->fetchColumn();
            if ($owner_id) {
                createNotification($pdo, $owner_id, 'urgency_alert', $complaint_id,
                    "Your complaint status was updated to '" . str_replace('_', ' ', $new_status) . "' by " . htmlspecialchars($_SESSION['full_name']));
            }
        }
    }
    header('Location: staff_dashboard.php'); exit;
}

// ── Build complaint query based on role ──
// HOD: sees ALL complaints from students in their department
// Other staff: sees only complaints assigned to them
$isHod = ($staff_role === 'hod' && $department);

if ($isHod) {
    $scopeSql  = "c.user_id IN (SELECT id FROM users WHERE department=? AND role='student')";
    $scopeParams = [$department];
} else {
    $scopeSql  = "c.assigned_to=?";
    $scopeParams = [$staff_id];
}

// Fetch stats
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c WHERE $scopeSql");
$totalStmt->execute($scopeParams);
$totalCount = $totalStmt->fetchColumn();

$resolvedStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c WHERE $scopeSql AND c.status='resolved'");
$resolvedStmt->execute($scopeParams);
$resolvedCount = $resolvedStmt->fetchColumn();

$pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c WHERE $scopeSql AND c.status='pending'");
$pendingStmt->execute($scopeParams);
$pendingCount = $pendingStmt->fetchColumn();

$inProgressStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c WHERE $scopeSql AND c.status='in_progress'");
$inProgressStmt->execute($scopeParams);
$inProgressCount = $inProgressStmt->fetchColumn();

$successRate = $totalCount > 0 ? round(($resolvedCount / $totalCount) * 100) : 0;

// Filters & Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$statusFilter  = $_GET['status']  ?? '';
$urgencyFilter = $_GET['urgency'] ?? '';

$where  = [$scopeSql];
$params = $scopeParams;
if ($statusFilter)  { $where[] = "c.status=?";        $params[] = $statusFilter; }
if ($urgencyFilter) { $where[] = "c.urgency_level=?"; $params[] = $urgencyFilter; }
$whereSql = ' WHERE ' . implode(' AND ', $where);

$totalRecordsStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c LEFT JOIN users u ON c.user_id=u.id $whereSql");
$totalRecordsStmt->execute($params);
$totalRecords = $totalRecordsStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

$complaintsStmt = $pdo->prepare("
    SELECT c.*, u.full_name, u.department as student_department FROM complaints c 
    LEFT JOIN users u ON c.user_id=u.id
    $whereSql ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset
");
$complaintsStmt->execute($params);
$complaints = $complaintsStmt->fetchAll();

$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
$firstName = explode(' ', $_SESSION['full_name'])[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard   — INES Voice</title>
    <link rel="icon" type="image/png" href="/complaintSystem/assets/ines-logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F7FE; }
        .font-heading { font-family: 'Outfit', sans-serif; }
        .soft-shadow { box-shadow: 0 12px 40px rgba(0, 0, 0, 0.04); }
        .glass { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); }
    </style>
</head>
<body class="antialiased overflow-x-hidden relative min-h-screen">

<!-- ─── Hero Background ─── -->
<div class="fixed top-0 left-0 w-full h-[50vh] z-0 overflow-hidden bg-[#4558A7]">
    <div class="absolute -left-10 top-10 opacity-10 scale-75 pointer-events-none">
        <div style="width:14px;height:360px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;left:0;"></div>
        <div style="width:14px;height:360px;background:rgba(255,255,255,0.6);border-radius:99px;position:absolute;left:70px;"></div>
    </div>
    
    <!-- Bottom Curve -->
    <div class="absolute bottom-0 left-0 w-full leading-none">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none" class="w-[calc(100%+1.3px)] h-[100px] fill-[#F4F7FE] block relative z-10">
            <path d="M985.66,92.83C906.67,72,823.78,31,743.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86A600.21,600.21,0,0,1,0,27.35V120H1200V95.8C1132.19,118.92,1055.71,111.31,985.66,92.83Z"></path>
        </svg>
    </div>
</div>

<!-- Navbar -->
<nav class="sticky top-6 z-50 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-full flex items-center justify-between px-6 py-3 shadow-[0_12px_40px_rgba(0,0,0,0.08)] border border-slate-100">
        <a href="staff_dashboard.php" class="flex items-center gap-3">
            <span class="font-heading font-extrabold text-2xl text-[#4558A7] tracking-tight">INES <span class="text-[#F5921E]">Voice</span></span>
            <?php if ($isHod): ?>
                <span class="px-3 py-1 rounded-full text-[8px] font-black uppercase bg-amber-100 text-amber-700 border border-amber-200">HEAD OF DEPARTMENT</span>
            <?php else: ?>
                <span class="px-3 py-1 rounded-full text-[8px] font-black uppercase bg-[#4558A7]/10 text-[#4558A7] border border-[#4558A7]/20">STAFF RESOLVER</span>
            <?php endif; ?>
        </a>

        <div class="flex items-center gap-6">
            <span class="text-xs text-slate-500 font-bold hidden sm:inline">Role: <span class="text-indigo-600 font-black uppercase"><?= htmlspecialchars($staff_role) ?></span></span>
            
            <a href="auth/logout.php" class="flex items-center gap-2 text-xs font-black text-red-600 uppercase tracking-widest hover:underline">
                <i class="fa-solid fa-power-off"></i> Sign Out
            </a>
        </div>
    </div>
</nav>

<!-- Main Feed Layout -->
<div class="relative z-10 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 mt-10 pb-20">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Left Column: Resolver Profile & Stats -->
        <div class="col-span-1 lg:col-span-3 space-y-6">
            <!-- Profile Card -->
            <div class="bg-white rounded-[32px] soft-shadow overflow-hidden flex flex-col items-center border border-slate-100/50">
                <div class="h-24 w-full bg-[#4558A7]"></div>
                <div class="-mt-12 p-2 bg-white rounded-[24px]">
                    <div class="w-20 h-20 bg-[#f8faff] rounded-[20px] flex items-center justify-center text-[#4558A7] font-black text-3xl shadow-inner border border-[#eef2ff]">
                        <?= $initial ?>
                    </div>
                </div>
                <div class="pb-8 pt-4 text-center w-full px-6">
                    <h3 class="font-black text-slate-900 text-lg leading-tight"><?= htmlspecialchars($_SESSION['full_name']) ?></h3>
                    <?php if ($isHod): ?>
                        <p class="text-[9px] text-amber-700 font-black uppercase tracking-[0.2em] mt-2 bg-amber-50 inline-block px-4 py-1.5 rounded-full border border-amber-200"><i class="fa-solid fa-user-tie mr-1"></i> Head of Department</p>
                        <p class="text-[10px] font-bold mt-2 text-[#4558A7] uppercase tracking-wide"><?= htmlspecialchars($department) ?></p>
                        <p class="text-[9px] text-slate-400 font-medium mt-1">Full departmental visibility</p>
                    <?php else: ?>
                        <p class="text-[9px] text-[#4558A7] font-black uppercase tracking-[0.2em] mt-2 bg-[#4558A7]/5 inline-block px-4 py-1.5 rounded-full border border-[#4558A7]/10">Resolver: <?= strtoupper($staff_role) ?></p>
                        <?php if ($department): ?>
                            <p class="text-[10px] text-slate-400 font-bold mt-2 uppercase tracking-wide"><?= htmlspecialchars($department) ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Card -->
            <div class="bg-white rounded-[32px] p-6 soft-shadow border border-slate-100/50 space-y-6">
                <h4 class="font-heading font-black text-slate-900 text-xs uppercase tracking-widest"><?= $isHod ? 'Department Stats' : 'Complaints Stats' ?></h4>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-slate-50 p-4 rounded-2xl">
                        <p class="text-[9px] text-slate-400 font-black uppercase tracking-wider mb-1">Total</p>
                        <h5 class="font-heading font-black text-xl text-slate-900"><?= $totalCount ?></h5>
                    </div>
                    <div class="bg-amber-50 p-4 rounded-2xl">
                        <p class="text-[9px] text-amber-600 font-black uppercase tracking-wider mb-1">Pending</p>
                        <h5 class="font-heading font-black text-xl text-amber-700"><?= $pendingCount ?></h5>
                    </div>
                    <div class="bg-indigo-50 p-4 rounded-2xl">
                        <p class="text-[9px] text-indigo-600 font-black uppercase tracking-wider mb-1">Active</p>
                        <h5 class="font-heading font-black text-xl text-indigo-700"><?= $inProgressCount ?></h5>
                    </div>
                    <div class="bg-green-50 p-4 rounded-2xl">
                        <p class="text-[9px] text-green-600 font-black uppercase tracking-wider mb-1">Solved</p>
                        <h5 class="font-heading font-black text-xl text-green-700"><?= $resolvedCount ?></h5>
                    </div>
                </div>

                <div class="bg-indigo-900 text-white rounded-2xl p-5 text-center shadow-lg">
                    <p class="text-[9px] font-black uppercase tracking-widest opacity-60 mb-1">Success Rate</p>
                    <h4 class="text-4xl font-heading font-black"><?= $successRate ?>%</h4>
                </div>
            </div>
        </div>

        <!-- Right Column: Assigned omplaints Feed -->
        <div class="col-span-1 lg:col-span-9 space-y-6">
            
            <!-- Filters -->
            <div class="bg-white rounded-[32px] soft-shadow p-6 border border-slate-100/50">
                <form action="staff_dashboard.php" method="GET" class="flex flex-wrap items-center justify-between gap-4">
                    <h3 class="font-heading font-black text-slate-800 text-sm uppercase tracking-widest">
                        <?= $isHod ? 'Department Complaints — ' . htmlspecialchars($department) : 'Assigned Complaints Feed' ?>
                    </h3>
                    
                    <div class="flex items-center gap-4">
                        <select name="status" onchange="this.form.submit()" 
                                class="bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-600 focus:outline-none">
                            <option value="">All Statuses</option>
                            <option value="pending" <?= $statusFilter=='pending'?'selected':'' ?>>Pending</option>
                            <option value="in_progress" <?= $statusFilter=='in_progress'?'selected':'' ?>>In Progress</option>
                            <option value="resolved" <?= $statusFilter=='resolved'?'selected':'' ?>>Resolved</option>
                        </select>

                        <select name="urgency" onchange="this.form.submit()" 
                                class="bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-600 focus:outline-none">
                            <option value="">All Urgencies</option>
                            <option value="low" <?= $urgencyFilter=='low'?'selected':'' ?>>Low</option>
                            <option value="medium" <?= $urgencyFilter=='medium'?'selected':'' ?>>Medium</option>
                            <option value="high" <?= $urgencyFilter=='high'?'selected':'' ?>>High</option>
                            <option value="critical" <?= $urgencyFilter=='critical'?'selected':'' ?>>Critical</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Feed Feed -->
            <div class="space-y-6">
                <?php foreach ($complaints as $c): ?>
                <div class="bg-white rounded-[32px] soft-shadow p-8 sm:p-10 border border-slate-100/50 transition-transform hover:-translate-y-1">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-[#4558A7]/10 rounded-full flex items-center justify-center text-[#4558A7] font-bold text-lg">
                                <?= strtoupper(substr($c['is_anonymous'] ? 'A' : $c['full_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-900 text-sm"><?= $c['is_anonymous'] ? 'Anonymous Student' : htmlspecialchars($c['full_name']) ?></h4>
                                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-0.5"><?= time_elapsed_string($c['created_at']) ?></p>
                            </div>
                        </div>
                        
                        <!-- Status Form -->
                        <form method="POST" action="staff_dashboard.php">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
                            <select name="status" onchange="this.form.submit()" 
                                    class="appearance-none bg-slate-50 border border-slate-100 rounded-full px-6 py-2 text-[9px] font-black uppercase tracking-widest text-slate-500 cursor-pointer hover:bg-slate-100 transition-colors">
                                <option value="pending" <?= $c['status']=='pending'?'selected':'' ?>>Pending</option>
                                <option value="in_progress" <?= $c['status']=='in_progress'?'selected':'' ?>>In Progress</option>
                                <option value="resolved" <?= $c['status']=='resolved'?'selected':'' ?>>Resolved</option>
                            </select>
                        </form>
                    </div>

                    <div class="mb-6 cursor-pointer" onclick="window.location.href='complaint_detail.php?id=<?= $c['id'] ?>'">
                        <p class="text-lg text-slate-800 font-medium leading-relaxed">
                            "<?= nl2br(htmlspecialchars($c['complaint_text'])) ?>"
                        </p>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-50 pt-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1.5 rounded-full bg-slate-50 text-[9px] font-bold text-slate-400 uppercase tracking-widest">#<?= $c['id'] ?></span>
                            <span class="px-3 py-1.5 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-700 text-[9px] font-black uppercase tracking-widest"><?= htmlspecialchars($c['category'] ?: 'General') ?></span>
                            
                            <?php if ($c['student_department']): ?>
                                <span class="px-3 py-1.5 rounded-full bg-orange-50 border border-orange-100 text-orange-700 text-[9px] font-black uppercase tracking-widest"><i class="fa-solid fa-graduation-cap mr-1"></i> <?= htmlspecialchars($c['student_department']) ?></span>
                            <?php endif; ?>

                            <!-- HOD: show Unassigned badge if no resolver yet -->
                            <?php if ($isHod && !$c['assigned_to']): ?>
                                <span class="px-3 py-1.5 rounded-full bg-rose-50 border border-rose-200 text-rose-600 text-[9px] font-black uppercase tracking-widest"><i class="fa-solid fa-circle-exclamation mr-1"></i> Unassigned</span>
                            <?php endif; ?>
                            
                            <!-- Urgency badge -->
                            <span class="px-3 py-1.5 rounded-full border text-[9px] font-black uppercase tracking-widest 
                                <?= $c['urgency_level']=='critical' ? 'bg-red-50 border-red-200 text-red-600' : ($c['urgency_level']=='high' ? 'bg-amber-50 border-amber-200 text-amber-600' : 'bg-slate-50 text-slate-400') ?>">
                                <?= $c['urgency_level'] ?>
                            </span>
                        </div>
                        
                        <a href="complaint_detail.php?id=<?= $c['id'] ?>" class="text-[10px] font-black text-[#4558A7] uppercase tracking-widest hover:underline flex items-center gap-2">
                            Resolve Case <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($complaints)): ?>
                    <div class="bg-white rounded-[32px] soft-shadow p-16 text-center border border-slate-100/50">
                        <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fa-regular fa-folder-open text-3xl text-slate-300"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-base mb-2">No Complaints Found</h3>
                        <p class="text-slate-500 text-xs font-medium">Currently, there are no active complaints assigned to your department.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="flex items-center justify-center gap-2 mt-12">
                <?php for ($i=1; $i<=$totalPages; $i++): ?>
                <a href="?page=<?= $i ?>&status=<?= $statusFilter ?>&urgency=<?= $urgencyFilter ?>" 
                   class="w-12 h-12 rounded-full flex items-center justify-center font-bold text-sm transition-all <?= $i==$page ? 'bg-[#4558A7] text-white shadow-lg' : 'bg-white text-slate-400 hover:bg-slate-50' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

        </div>

    </div>
</div>

</body>
</html>
