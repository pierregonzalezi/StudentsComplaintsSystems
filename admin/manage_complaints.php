<?php
// admin/manage_complaints.php
require_once '../config/db.php';
require_once '../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Access control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'moderator'])) {
    header('Location: ../index.php'); exit;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $complaint_id = (int)$_POST['complaint_id'];
    $new_status   = $_POST['status'];

    if (in_array($new_status, ['pending', 'in_progress', 'resolved'])) {
        $pdo->prepare("UPDATE complaints SET status=? WHERE id=?")->execute([$new_status, $complaint_id]);
        
        $owner = $pdo->prepare("SELECT user_id FROM complaints WHERE id=?");
        $owner->execute([$complaint_id]);
        $owner_id = $owner->fetchColumn();
        if ($owner_id) {
            createNotification($pdo, $owner_id, 'urgency_alert', $complaint_id,
                "The status of your complaint has been updated to: " . str_replace('_', ' ', $new_status));
        }
    }
    header('Location: manage_complaints.php'); exit;
}

// Filters & Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$statusFilter = $_GET['status'] ?? '';
$urgencyFilter = $_GET['urgency'] ?? '';
$anonFilter = $_GET['anon'] ?? '';
$searchQuery = trim($_GET['q'] ?? '');

$where = []; $params = [];
if ($statusFilter) { $where[] = "c.status=?"; $params[] = $statusFilter; }
if ($urgencyFilter) { $where[] = "c.urgency_level=?"; $params[] = $urgencyFilter; }
if ($anonFilter !== '') { $where[] = "c.is_anonymous=?"; $params[] = (int)$anonFilter; }
if ($searchQuery) { $where[] = "(c.complaint_text LIKE ? OR u.full_name LIKE ?)"; $params[] = "%$searchQuery%"; $params[] = "%$searchQuery%"; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$totalRecords = $pdo->prepare("SELECT COUNT(*) FROM complaints c LEFT JOIN users u ON c.user_id=u.id $whereSql");
$totalRecords->execute($params);
$totalRecords = $totalRecords->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

$complaints = $pdo->prepare("
    SELECT c.*, u.full_name FROM complaints c LEFT JOIN users u ON c.user_id=u.id
    $whereSql ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset
");
$complaints->execute($params);
$complaints = $complaints->fetchAll();

$initial = strtoupper(substr($_SESSION['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feed — INES Voice</title>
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
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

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

            <!-- Summary Card -->
            <div class="bg-[#F5921E] rounded-[32px] p-8 text-white soft-shadow">
                <p class="text-[10px] font-black uppercase tracking-[0.2em] opacity-60 mb-2">Total Records</p>
                <h4 class="text-4xl font-black font-heading"><?= $totalRecords ?></h4>
                <p class="text-xs mt-4 opacity-80 leading-relaxed font-medium">Currently showing all grievance reports across categories.</p>
            </div>
        </div>

        <!-- Main Feed Area -->
        <div class="col-span-1 lg:col-span-9 space-y-6">
            
            <!-- Filters & Search -->
            <div class="bg-white rounded-[32px] soft-shadow p-6 border border-slate-100/50">
                <form action="manage_complaints.php" method="GET" class="flex flex-col gap-6">
                    <!-- Top Row: Search -->
                    <div class="relative w-full">
                        <i class="fa-solid fa-magnifying-glass absolute left-5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" 
                               placeholder="Search for keywords or student names..." 
                               class="w-full bg-slate-50 rounded-2xl pl-12 pr-6 py-4 text-sm font-medium text-slate-700 border border-slate-100 focus:outline-none focus:ring-2 focus:ring-[#4558A7]/20 transition-all">
                    </div>

                    <!-- Bottom Row: Multi-Filters -->
                    <div class="flex flex-wrap items-center gap-4">
                        <!-- Status -->
                        <div class="flex-1 min-w-[150px]">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 px-2">Status</p>
                            <select name="status" onchange="this.form.submit()" 
                                    class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-600 focus:outline-none">
                                <option value="">All Status</option>
                                <option value="pending" <?= $statusFilter=='pending'?'selected':'' ?>>Pending</option>
                                <option value="in_progress" <?= $statusFilter=='in_progress'?'selected':'' ?>>In Progress</option>
                                <option value="resolved" <?= $statusFilter=='resolved'?'selected':'' ?>>Resolved</option>
                            </select>
                        </div>

                        <!-- Urgency -->
                        <div class="flex-1 min-w-[150px]">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 px-2">Urgency</p>
                            <select name="urgency" onchange="this.form.submit()" 
                                    class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-600 focus:outline-none">
                                <option value="">All Urgencies</option>
                                <option value="low" <?= $urgencyFilter=='low'?'selected':'' ?>>Low</option>
                                <option value="medium" <?= $urgencyFilter=='medium'?'selected':'' ?>>Medium</option>
                                <option value="high" <?= $urgencyFilter=='high'?'selected':'' ?>>High</option>
                                <option value="critical" <?= $urgencyFilter=='critical'?'selected':'' ?>>Critical</option>
                            </select>
                        </div>

                        <!-- Privacy -->
                        <div class="flex-1 min-w-[150px]">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2 px-2">Privacy</p>
                            <select name="anon" onchange="this.form.submit()" 
                                    class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-xs font-bold text-slate-600 focus:outline-none">
                                <option value="">All Types</option>
                                <option value="1" <?= $anonFilter==='1'?'selected':'' ?>>Anonymous</option>
                                <option value="0" <?= $anonFilter==='0'?'selected':'' ?>>Public</option>
                            </select>
                        </div>

                        <!-- Reset -->
                        <div class="pt-6">
                            <a href="manage_complaints.php" class="bg-slate-100 text-slate-400 w-11 h-11 rounded-xl flex items-center justify-center hover:bg-[#4558A7] hover:text-white transition-all shadow-sm">
                                <i class="fa-solid fa-rotate-left text-xs"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Feed List -->
            <div class="space-y-6">
                <?php foreach ($complaints as $c): ?>
                <div class="bg-white rounded-[32px] soft-shadow p-8 sm:p-10 border border-slate-100/50 hover:-translate-y-1 transition-transform">
                    <div class="flex items-center justify-between mb-8">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-[#4558A7] rounded-full flex items-center justify-center text-white font-bold text-lg shadow-md">
                                <?= strtoupper(substr($c['is_anonymous'] ? 'A' : $c['full_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-900 text-sm"><?= $c['is_anonymous'] ? 'Anonymous Student' : htmlspecialchars($c['full_name']) ?></h4>
                                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-0.5"><?= time_elapsed_string($c['created_at']) ?></p>
                            </div>
                        </div>
                        <form action="manage_complaints.php" method="POST" class="relative group">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
                            <select name="status" onchange="this.form.submit()" 
                                    class="appearance-none bg-slate-50 border border-slate-100 rounded-full px-6 py-2.5 text-[9px] font-black uppercase tracking-widest text-slate-500 cursor-pointer hover:bg-slate-100 transition-colors">
                                <option value="pending" <?= $c['status']=='pending'?'selected':'' ?>>Pending</option>
                                <option value="in_progress" <?= $c['status']=='in_progress'?'selected':'' ?>>In Progress</option>
                                <option value="resolved" <?= $c['status']=='resolved'?'selected':'' ?>>Resolved</option>
                            </select>
                        </form>
                    </div>

                    <div class="mb-8 cursor-pointer" onclick="window.location.href='/complaintSystem/complaint_detail.php?id=<?= $c['id'] ?>'">
                        <p class="text-xl text-[#1E293B] font-medium leading-relaxed">
                            "<?= nl2br(htmlspecialchars($c['complaint_text'])) ?>"
                        </p>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-50 pt-6">
                        <div class="flex items-center gap-3">
                            <span class="px-4 py-2 rounded-full bg-slate-50 text-slate-400 text-[10px] font-black uppercase tracking-widest">#<?= $c['id'] ?></span>
                            <span class="px-4 py-2 rounded-full bg-[#4558A7]/5 text-[#4558A7] text-[10px] font-black uppercase tracking-widest"><?= htmlspecialchars($c['category'] ?: 'General') ?></span>
                        </div>
                        <a href="/complaintSystem/complaint_detail.php?id=<?= $c['id'] ?>" class="text-[10px] font-black text-[#4558A7] uppercase tracking-widest hover:underline flex items-center gap-2">
                            Manage case <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="flex items-center justify-center gap-2 mt-12">
                <?php for ($i=1; $i<=$totalPages; $i++): ?>
                <a href="?page=<?= $i ?>&status=<?= $statusFilter ?>&q=<?= urlencode($searchQuery) ?>" 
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
