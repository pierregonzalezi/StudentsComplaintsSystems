<?php
// post_complaint.php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $complaint_text = trim($_POST['complaint_text'] ?? '');
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    
    if (empty($complaint_text)) {
        $error = 'Complaint text cannot be empty.';
    } else {
        // Call AI API for classification
        $ai_result = classifyComplaint($complaint_text);
        $category = $ai_result['category'];
        $urgency = $ai_result['urgency'];
        $confidence = $ai_result['confidence'];
        $classification_source = $ai_result['source'] ?? 'ml';
        $model_version = $ai_result['model_version'] ?? null;
        
        // Auto-assign complaint to matching HOD, officer or admin resolver
        $assigned_to = determineAssignedStaff($pdo, $_SESSION['user_id'], $category);
        
        $stmt = $pdo->prepare('INSERT INTO complaints (user_id, is_anonymous, complaint_text, category, urgency_level, confidence_score, classification_source, model_version, assigned_to) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');

        if ($stmt->execute([$_SESSION['user_id'], $is_anonymous, $complaint_text, $category, $urgency, $confidence, $classification_source, $model_version, $assigned_to])) {
            $complaint_id = $pdo->lastInsertId();

            // Save classification log for future retraining
            $logStmt = $pdo->prepare('INSERT INTO complaint_classification_logs (complaint_id, complaint_text, predicted_category, predicted_urgency, category_confidence, urgency_confidence, model_version, source) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $logStmt->execute([
                $complaint_id,
                $complaint_text,
                $category,
                $urgency,
                $ai_result['category_confidence'] ?? null,
                $ai_result['urgency_confidence'] ?? null,
                $model_version ?? 'v1',
                $classification_source
            ]);

            // Log activity
            logActivity($pdo, $_SESSION['user_id'], 'posted_complaint', $_SERVER['REMOTE_ADDR'] ?? null);

            // If high urgency, notify admins
            if (in_array($urgency, ['critical', 'high'], true)) {
                $adminStmt = $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'moderator')");
                $admins = $adminStmt->fetchAll();
                foreach ($admins as $admin) {
                    createNotification($pdo, $admin['id'], 'urgency_alert', $complaint_id, "High urgency complaint posted in category: " . ucfirst($category));
                }
            }
            
            header("Location: complaint_detail.php?id=$complaint_id");
            exit;
        } else {
            $error = 'Failed to post complaint. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="max-w-2xl mx-auto py-8">
    <div class="glass rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-white/50">
            <h2 class="text-xl font-black text-slate-900 flex items-center gap-3">
                <i class="fa-solid fa-pen-nib text-indigo-600"></i> Post a complaint
            </h2>
            <a href="index.php" class="text-slate-400 hover:text-slate-600 transition-colors">
                <i class="fa-solid fa-times text-xl"></i>
            </a>
        </div>
        
        <div class="p-8">
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-100 text-red-600 px-5 py-4 rounded-2xl text-sm mb-6 flex items-center gap-3">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="post_complaint.php">
                <div class="flex gap-6">
                    <div class="w-14 h-14 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold flex-shrink-0 shadow-lg text-xl">
                        <?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?>
                    </div>
                    
                    <div class="flex-1">
                        <textarea name="complaint_text" rows="5" class="w-full border-0 focus:ring-0 text-xl md:text-2xl resize-none placeholder-slate-300 text-slate-800 bg-transparent font-medium" placeholder="What's happening? Describe your issue..." required autofocus></textarea>
                        
                        <div class="border-t border-slate-100 mt-6 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <div class="flex items-center text-slate-500 hover:text-slate-700 cursor-pointer">
                                <label class="flex items-center gap-3 cursor-pointer group">
                                    <input type="checkbox" name="is_anonymous" class="rounded-lg text-indigo-600 focus:ring-indigo-500 w-5 h-5 border-slate-300">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-slate-600">Post Anonymously</span>
                                        <i class="fa-solid fa-user-secret text-slate-400 group-hover:text-indigo-600 transition-colors" title="Your identity will be hidden from other students"></i>
                                    </div>
                                </label>
                            </div>
                            
                            <button type="submit" class="btn-orange w-full sm:w-auto px-12 py-3.5 shadow-xl">
                                Post Complaint
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 bg-indigo-50/50 p-5 rounded-2xl border border-indigo-100 flex items-start gap-4">
                    <div>
                        <p class="text-xs text-indigo-600 leading-relaxed font-medium">
                            Your complaint will be automatically categorized and prioritized for faster resolution by INES Ruhengeri administration.
                        </p>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
