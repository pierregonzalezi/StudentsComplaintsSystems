<?php
// notifications.php
require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Mark all as read
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);

// Fetch notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

function getIconForType($type) {
    switch ($type) {
        case 'like': return '<div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center text-amber-500"><i class="fa-solid fa-hand"></i></div>';
        case 'comment': return '<div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-500"><i class="fa-solid fa-comment"></i></div>';
        case 'solution': return '<div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center text-green-500"><i class="fa-solid fa-lightbulb"></i></div>';
        case 'appointment': return '<div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center text-purple-500"><i class="fa-solid fa-calendar-check"></i></div>';
        case 'urgency_alert': return '<div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center text-orange-500"><i class="fa-solid fa-triangle-exclamation"></i></div>';
        default: return '<div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-500"><i class="fa-solid fa-bell"></i></div>';
    }
}

function getLinkForType($type, $ref_id) {
    if (in_array($type, ['like', 'comment', 'solution', 'appointment', 'urgency_alert'])) {
        return "complaint_detail.php?id=" . $ref_id;
    }
    return "#";
}
?>

<div class="max-w-2xl mx-auto py-8">
    <div class="glass rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 bg-white/50">
            <h2 class="text-xl font-black text-slate-900 flex items-center gap-3">
                <i class="fa-solid fa-bell text-indigo-600"></i> Notifications
            </h2>
        </div>
        
        <div class="divide-y divide-slate-100">
            <?php foreach ($notifications as $notif): ?>
                <a href="<?= getLinkForType($notif['type'], $notif['reference_id']) ?>" class="block p-6 hover:bg-indigo-50/50 transition-all <?= !$notif['is_read'] ? 'bg-indigo-50/30' : '' ?>">
                    <div class="flex gap-5 items-start">
                        <?= getIconForType($notif['type']) ?>
                        <div>
                            <p class="text-slate-800 font-medium leading-relaxed"><?= htmlspecialchars($notif['message']) ?></p>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-2"><?= time_elapsed_string($notif['created_at']) ?></p>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
            
            <?php if (count($notifications) === 0): ?>
                <div class="p-20 text-center text-slate-400">
                    <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fa-regular fa-bell-slash text-3xl opacity-20"></i>
                    </div>
                    <p class="font-bold text-slate-500">No notifications yet.</p>
                    <p class="text-xs mt-1">We'll notify you when updates or appointments are scheduled for your complaints.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
