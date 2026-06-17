<?php
// profile.php
require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /complaintSystem/index.php?auth=login');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user's complaints
$stmt = $pdo->prepare("
    SELECT c.*,
           (SELECT COUNT(*) FROM solutions WHERE complaint_id = c.id) as solution_count
    FROM complaints c
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$user_id]);
$complaints = $stmt->fetchAll();

// Get stats
$totalComplaints = count($complaints);
$resolvedComplaints = count(array_filter($complaints, fn($c) => $c['status'] == 'resolved'));

$initial = strtoupper(substr($user['full_name'], 0, 1));
?>

<<div class="max-w-4xl mx-auto py-8">
    <!-- Profile Header -->
    <div class="glass rounded-[40px] shadow-2xl border border-slate-100 overflow-hidden mb-12 relative">
        <div class="h-40" style="background:var(--purple)"></div>
        <div class="px-10 pb-10 relative">
            <div class="flex justify-between items-end -mt-16 mb-8">
                <div class="w-32 h-32 rounded-[32px] border-8 border-white bg-slate-50 flex items-center justify-center text-indigo-600 text-5xl font-black shadow-2xl rotate-3">
                    <?= $initial ?>
                </div>
                <a href="#" class="btn-orange-outline py-2.5 px-8 text-sm shadow-lg shadow-orange-100">
                    Edit Profile
                </a>
            </div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <h1 class="text-3xl font-black text-slate-900 mb-2 tracking-tight"><?= htmlspecialchars($user['full_name']) ?></h1>
                    <p class="text-slate-500 font-bold text-sm flex items-center gap-2">
                        <i class="fa-solid fa-envelope opacity-40"></i>
                        <?= htmlspecialchars($user['email']) ?>
                    </p>
                </div>
                
                <div class="flex flex-wrap gap-3">
                    <?php if ($user['student_id']): ?>
                        <span class="flex items-center gap-2 bg-slate-50 px-4 py-2 rounded-2xl text-xs font-black text-slate-600 border border-slate-100 uppercase tracking-widest"><i class="fa-solid fa-id-card opacity-40"></i> <?= htmlspecialchars($user['student_id']) ?></span>
                    <?php endif; ?>
                    <?php if ($user['department']): ?>
                        <span class="flex items-center gap-2 bg-indigo-50 px-4 py-2 rounded-2xl text-xs font-black text-indigo-600 border border-indigo-100 uppercase tracking-widest"><i class="fa-solid fa-building opacity-40"></i> <?= htmlspecialchars($user['department']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Stats -->
            <div class="flex gap-10 mt-10 pt-10 border-t border-slate-100">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-slate-50 rounded-2xl flex items-center justify-center text-slate-400">
                        <i class="fa-solid fa-file-invoice text-xl"></i>
                    </div>
                    <div>
                        <span class="block font-black text-2xl text-slate-900 leading-none"><?= $totalComplaints ?></span>
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-[0.1em] mt-1 block">Total Grievances</span>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-green-50 rounded-2xl flex items-center justify-center text-green-500">
                        <i class="fa-solid fa-check-double text-xl"></i>
                    </div>
                    <div>
                        <span class="block font-black text-2xl text-green-600 leading-none"><?= $resolvedComplaints ?></span>
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-[0.1em] mt-1 block">Resolved Cases</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <h2 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mb-8 px-4 flex items-center gap-4">
        <span class="w-12 h-px bg-slate-200"></span> Personal Activity History <span class="flex-1 h-px bg-slate-200"></span>
    </h2>

    <!-- User's Complaints -->
    <div class="space-y-6">
        <?php foreach ($complaints as $complaint): ?>
            <div class="glass rounded-[32px] shadow-xl border border-slate-100 p-8 cursor-pointer hover:shadow-2xl transition-all group" onclick="window.location.href='complaint_detail.php?id=<?= $complaint['id'] ?>'">
                <div class="flex justify-between items-center mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold shadow-lg">
                            <?= $initial ?>
                        </div>
                        <div>
                            <span class="font-bold text-slate-900 text-sm">You</span>
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest block"><?= time_elapsed_string($complaint['created_at']) ?></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <?php if ($complaint['is_anonymous']): ?>
                            <span class="text-[9px] font-black bg-slate-100 text-slate-500 px-3 py-1.5 rounded-full uppercase tracking-widest border border-slate-200"><i class="fa-solid fa-user-secret mr-1"></i> Anonymous</span>
                        <?php endif; ?>
                        <span class="text-[9px] font-black px-4 py-1.5 rounded-full border shadow-sm uppercase tracking-widest
                            <?= $complaint['status'] == 'pending' ? 'bg-amber-50 text-amber-700 border-amber-100' : '' ?>
                            <?= $complaint['status'] == 'in_progress' ? 'bg-blue-50 text-blue-700 border-blue-100' : '' ?>
                            <?= $complaint['status'] == 'resolved' ? 'bg-green-50 text-green-700 border-green-100' : '' ?>">
                            <?= str_replace('_', ' ', $complaint['status']) ?>
                        </span>
                    </div>
                </div>
                
                <div class="bg-slate-50/50 rounded-2xl p-6 border border-slate-100 mb-6 transition-colors group-hover:bg-white group-hover:border-indigo-100">
                    <p class="text-slate-800 text-lg font-medium leading-relaxed">
                        "<?= nl2br(htmlspecialchars($complaint['complaint_text'])) ?>"
                    </p>
                </div>
                
                <div class="flex items-center gap-8 text-slate-400 text-sm">
                    <span class="flex items-center gap-2 font-black"><i class="fa-solid fa-lightbulb text-xl text-amber-500"></i> <span class="text-slate-700"><?= $complaint['solution_count'] ?></span> <span class="text-xs text-slate-400">solutions</span></span>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if (count($complaints) === 0): ?>
            <div class="text-center py-20 glass rounded-[40px] border border-dashed border-slate-200">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fa-solid fa-folder-open text-3xl opacity-20"></i>
                </div>
                <p class="font-bold text-slate-500">No activity yet.</p>
                <p class="text-xs text-slate-400 mt-1">Start raising your voice to see your history here.</p>
                <a href="post_complaint.php" class="btn-orange mt-6 inline-block">Post First Grievance</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
