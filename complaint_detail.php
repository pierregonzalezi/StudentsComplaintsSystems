<?php
// complaint_detail.php
require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

$complaint_id = $_GET['id'] ?? null;

if (!$complaint_id) {
    echo "<div class='text-center p-10'>Complaint not found.</div>";
    include 'includes/footer.php';
    exit;
}

// Fetch complaint details
$stmt = $pdo->prepare("
    SELECT c.*, 
           u.full_name, u.profile_picture, u.role, u.department as student_department
    FROM complaints c
    LEFT JOIN users u ON c.user_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$complaint_id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    echo "<div class='text-center p-10'>Complaint not found.</div>";
    include 'includes/footer.php';
    exit;
}

// ── Privacy and Access Control ────────────────────────────────────────────
$isLoggedIn      = isset($_SESSION['user_id']);
$currentUserRole = $_SESSION['role'] ?? null;
$currentUserId   = $_SESSION['user_id'] ?? null;

$isAuthor = ($isLoggedIn && $currentUserId == $complaint['user_id']);
$isAdmin  = ($isLoggedIn && in_array($currentUserRole, ['admin', 'moderator']));

// HOD: staff with role 'hod' whose department matches the student's department
$isHod = false;
if ($isLoggedIn && $currentUserRole === 'staff' && ($_SESSION['staff_role'] ?? '') === 'hod') {
    $hodDept = $_SESSION['department'] ?? '';
    if ($hodDept && $complaint['student_department'] === $hodDept) {
        $isHod = true;
    }
}

// Assigned Staff: any non-HOD staff member directly assigned to this complaint
$isAssignedStaff = false;
if ($isLoggedIn && $currentUserRole === 'staff' && !$isHod) {
    $isAssignedStaff = ($complaint['assigned_to'] == $currentUserId);
}

// Grant access: authors, admins/moderators, HODs of the student's department, assigned staff
if (!$isAdmin && !$isAuthor && !$isHod && !$isAssignedStaff) {
    echo "<div class='max-w-4xl mx-auto px-6 py-20 text-center'>";
    echo "<div class='w-20 h-20 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6 shadow-sm border border-red-100'>";
    echo "<i class='fa-solid fa-lock text-3xl'></i>";
    echo "</div>";
    echo "<h2 class='font-heading font-black text-2xl text-slate-900 mb-2'>Restricted Access</h2>";
    echo "<p class='text-slate-500 max-w-sm mx-auto'>You can only view your own submitted complaints.</p>";
    echo "<a href='index.php' class='btn-primary inline-block mt-8 px-8 py-3 rounded-2xl text-white font-bold'>Return to Home</a>";
    echo "</div>";
    include 'includes/footer.php';
    exit;
}

// ── Fetch solutions ───────────────────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name, u.role
    FROM solutions s
    JOIN users u ON s.posted_by = u.id
    WHERE s.complaint_id = ?
    ORDER BY s.upvotes_count DESC, s.created_at DESC
");
$stmt->execute([$complaint_id]);
$solutions = $stmt->fetchAll();

$authorName = $complaint['is_anonymous'] ? 'Anonymous Student' : htmlspecialchars($complaint['full_name']);
$initial    = strtoupper(substr($authorName, 0, 1));

// ── Fetch existing appointment for this complaint ─────────────────────────
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name as admin_name
    FROM appointments a
    LEFT JOIN users u ON a.admin_user_id = u.id
    WHERE a.complaint_id = ?
    LIMIT 1
");
$stmt->execute([$complaint_id]);
$appointment = $stmt->fetch();

// ── Determine resolver label & colours ───────────────────────────────────
if ($isHod) {
    $resolverTabClass    = 'text-amber-600 border-amber-500';
    $resolverAvatarClass = 'bg-amber-500';
    $resolverBtnClass    = 'bg-amber-500 hover:bg-amber-600 shadow-amber-100';
    $resolverTabLabel    = '<i class="fa-solid fa-user-tie mr-2"></i>HOD Resolution — ' . htmlspecialchars($_SESSION['department']);
    $resolverBtnLabel    = 'Submit HOD Resolution';
} elseif ($isAssignedStaff) {
    $resolverTabClass    = 'text-indigo-600 border-indigo-500';
    $resolverAvatarClass = 'bg-indigo-600';
    $resolverBtnClass    = 'bg-indigo-600 hover:bg-indigo-700 shadow-indigo-100';
    $resolverTabLabel    = '<i class="fa-solid fa-user-check mr-2"></i>Staff Resolution';
    $resolverBtnLabel    = 'Submit Staff Resolution';
} else {
    // Admin / Moderator
    $resolverTabClass    = 'text-green-600 border-green-500';
    $resolverAvatarClass = 'bg-green-600';
    $resolverBtnClass    = 'bg-green-600 hover:bg-green-700 shadow-green-100';
    $resolverTabLabel    = 'Resolve Complaint (Official Solution)';
    $resolverBtnLabel    = 'Resolve Complaint';
}
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="col-span-1 lg:col-span-2 space-y-6">

        <!-- ── style Detail Card ─────────────────────────────── -->
        <div class="glass rounded-3xl overflow-hidden shadow-2xl border border-slate-200">
            <!-- Back button -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-4">
                <a href="index.php" class="text-slate-400 hover:text-indigo-600 transition-all w-10 h-10 flex items-center justify-center rounded-full hover:bg-indigo-50">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h2 class="font-black text-slate-900 tracking-tight">Complaint Detail</h2>
            </div>

            <div class="p-8">
                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-full bg-gradient-to-br from-indigo-500 to-indigo-700 flex items-center justify-center text-white text-2xl font-bold shadow-lg ring-4 ring-white">
                            <?= $initial ?>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-xl leading-tight"><?= $authorName ?></h3>
                            <p class="text-xs text-slate-400 font-bold uppercase tracking-widest"><?= date('F j, Y  h:i a', strtotime($complaint['created_at'])) ?></p>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <span class="text-[10px] font-black px-4 py-1.5 rounded-full border shadow-sm uppercase tracking-widest <?= getUrgencyColor($complaint['urgency_level']) ?>">
                            <?= htmlspecialchars($complaint['urgency_level']) ?>
                        </span>
                        <div class="flex items-center gap-2 px-3 py-1 bg-slate-100 rounded-full border border-slate-200">
                            <div class="w-2 h-2 rounded-full <?= $complaint['status'] === 'resolved' ? 'bg-green-500' : ($complaint['status'] === 'in_progress' ? 'bg-blue-500' : 'bg-yellow-500') ?>"></div>
                            <span class="text-[10px] font-bold text-slate-600 uppercase tracking-tighter"><?= str_replace('_', ' ', $complaint['status']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50/50 rounded-3xl p-10 border border-slate-100 mb-8">
                    <p class="text-slate-800 text-2xl md:text-3xl font-medium leading-relaxed text-center">
                        "<?= nl2br(htmlspecialchars($complaint['complaint_text'])) ?>"
                    </p>
                </div>

                <?php if ($complaint['category']): ?>
                    <div class="mb-8 flex flex-wrap justify-center gap-4">
                        <span class="inline-flex items-center gap-2 text-xs font-black text-indigo-600 bg-indigo-50 px-5 py-2.5 rounded-2xl border border-indigo-100">
                            <i class="fa-solid fa-hashtag"></i> <?= strtoupper(htmlspecialchars($complaint['category'])) ?>
                        </span>
                        <span class="inline-flex items-center gap-2 text-xs font-black text-amber-700 bg-amber-50 px-5 py-2.5 rounded-2xl border border-amber-200">
                            <i class="fa-solid fa-building-user text-amber-600/70"></i> Solver: <?= htmlspecialchars(getHandlingOffice($complaint['category'], $complaint['student_department'] ?? null)) ?>
                        </span>
                    </div>
                <?php endif; ?>

                <!-- Edit & Delete Buttons for Authors (pending only) -->
                <?php if ($isAuthor && $complaint['status'] === 'pending'): ?>
                    <div class="mt-6 pt-6 border-t border-slate-100 flex items-center justify-center gap-4">
                        <button onclick="openEditModal()" class="inline-flex items-center gap-2 text-xs font-black text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-6 py-3 rounded-2xl border border-indigo-200 transition-all shadow-sm">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Complaint
                        </button>
                        <button onclick="openDeleteModal()" class="inline-flex items-center gap-2 text-xs font-black text-rose-600 bg-rose-50 hover:bg-rose-100 px-6 py-3 rounded-2xl border border-rose-200 transition-all shadow-sm">
                            <i class="fa-solid fa-trash-can"></i> Delete Complaint
                        </button>
                    </div>
                <?php elseif ($isAuthor): ?>
                    <div class="mt-6 pt-6 border-t border-slate-100 text-center">
                        <span class="inline-flex items-center gap-2 text-xs font-bold text-slate-400 bg-slate-50 px-5 py-2.5 rounded-2xl border border-slate-200">
                            <i class="fa-solid fa-circle-info text-indigo-500"></i> Edits and deletions are locked as Complaints review/action has commenced.
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Resolution Form (Admin / Moderator / HOD / Assigned Staff) ── -->
        <?php if ($isLoggedIn && ($isAdmin || $isHod || $isAssignedStaff)): ?>
            <div class="glass rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="flex border-b border-slate-100">
                    <div class="flex-1 py-4 font-black text-[10px] uppercase tracking-widest border-b-2 text-center <?= $resolverTabClass ?>">
                        <?= $resolverTabLabel ?>
                    </div>
                </div>
                <div class="p-6">
                    <form id="form-solution" action="actions/solution.php" method="POST" class="block">
                        <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                        <div class="flex gap-4">
                            <div class="w-10 h-10 rounded-full <?= $resolverAvatarClass ?> flex items-center justify-center text-white font-bold flex-shrink-0 shadow-sm">
                                <?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?>
                            </div>
                            <div class="flex-1 space-y-4">
                                <input type="text" name="title"
                                       class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm font-bold"
                                       placeholder="Solution Title (e.g., Action Taken)" required>
                                <textarea name="content" rows="3"
                                          class="w-full bg-slate-50 border-slate-200 rounded-2xl focus:ring-indigo-500 focus:border-indigo-500 resize-none px-4 py-3 text-sm"
                                          placeholder="Describe the official resolution or action taken..." required></textarea>
                                <div class="flex justify-end">
                                    <button type="submit" class="<?= $resolverBtnClass ?> text-white font-black py-2.5 px-8 rounded-xl transition-all text-[10px] uppercase tracking-widest shadow-lg">
                                        <?= $resolverBtnLabel ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- ── Solutions Section ─────────────────────────────────────────── -->
        <?php if (count($solutions) > 0): ?>
            <div class="mt-12">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mb-6 flex items-center gap-3">
                    <span class="w-8 h-px bg-slate-200"></span> Official Resolution <span class="flex-1 h-px bg-slate-200"></span>
                </h3>
                <div class="space-y-6">
                    <?php foreach ($solutions as $sol): ?>
                        <div class="glass rounded-3xl border-2 border-green-500/30 p-8 relative overflow-hidden bg-green-50/10">
                            <div class="absolute top-0 right-0 px-6 py-2 bg-green-500 text-white text-[10px] font-black uppercase tracking-widest rounded-bl-2xl">
                                <i class="fa-solid fa-check-double mr-1"></i> Solution Provided
                            </div>

                            <div class="flex items-center gap-3 mb-6">
                                <div class="w-10 h-10 rounded-full bg-green-600 flex items-center justify-center text-white font-bold shadow-lg">
                                    <?= strtoupper(substr($sol['full_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-900 leading-tight"><?= htmlspecialchars($sol['full_name']) ?></h4>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest"><?= time_elapsed_string($sol['created_at']) ?> &middot; ADMINISTRATION</p>
                                </div>
                            </div>

                            <h4 class="font-black text-slate-800 text-lg mb-3"><?= htmlspecialchars($sol['title']) ?></h4>
                            <p class="text-slate-700 leading-relaxed mb-6 bg-white/50 p-4 rounded-2xl border border-green-100/50 italic">
                                <?= nl2br(htmlspecialchars($sol['content'])) ?>
                            </p>

                            <div class="flex items-center gap-4">
                                <form action="actions/vote.php" method="POST" class="flex items-center gap-1 bg-white rounded-full px-3 py-1 border border-slate-200 shadow-sm">
                                    <input type="hidden" name="solution_id" value="<?= $sol['id'] ?>">
                                    <button type="submit" name="vote" value="up" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-green-600 transition-colors">
                                        <i class="fa-solid fa-arrow-up"></i>
                                    </button>
                                    <span class="font-black text-xs px-2"><?= $sol['upvotes_count'] ?></span>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="submit" name="vote" value="down" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-red-600 transition-colors">
                                        <i class="fa-solid fa-arrow-down"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div><!-- /col-span-2 -->

    <!-- ── Right Sidebar — Appointments ──────────────────────────────────── -->
    <div class="col-span-1 hidden lg:block">
        <div class="glass rounded-3xl shadow-xl border border-slate-200 p-8 sticky top-24">
            <h3 class="font-black text-slate-900 text-lg mb-6 flex items-center gap-3 uppercase tracking-tighter">
                <i class="fa-regular fa-calendar-check text-indigo-600 text-xl"></i> Appointment
            </h3>

            <!-- Session Status Banners -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 text-xs font-semibold rounded-2xl shadow-inner">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5 text-red-500"></i>
                    <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 text-xs font-semibold rounded-2xl shadow-inner">
                    <i class="fa-solid fa-circle-check mr-1.5 text-green-500"></i>
                    <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php
            $range   = getAcademicYearRange($complaint['created_at']);
            $minDate = $range['start']->format('Y-m-d\TH:i');
            $maxDate = $range['end']->format('Y-m-d\TH:i');

            $canSeeAppointment = false;
            if ($appointment) {
                $isAppointmentOwner = ($isLoggedIn && $_SESSION['user_id'] == $appointment['user_id']);
                if ($isAppointmentOwner || $isAdmin || $isHod || $isAssignedStaff) {
                    $canSeeAppointment = true;
                }
            }
            ?>

            <?php if ($canSeeAppointment): ?>
                <!-- ── Appointment exists ── -->
                <div class="space-y-6">
                    <div class="p-6 bg-indigo-600 rounded-3xl text-white shadow-xl shadow-indigo-100 relative overflow-hidden">
                        <div class="absolute -top-4 -right-4 w-16 h-16 bg-white/10 rounded-full blur-xl"></div>
                        <div class="text-[10px] font-black uppercase tracking-[0.2em] opacity-60 mb-4">Scheduled Session</div>

                        <div class="space-y-3 relative z-10">
                            <div class="flex items-center gap-3 font-bold text-lg">
                                <i class="fa-solid fa-clock opacity-60"></i>
                                <?= date('M j, g:i a', strtotime($appointment['appointment_date'])) ?>
                            </div>
                            <div class="flex items-center gap-3 text-sm opacity-90 font-medium">
                                <i class="fa-solid fa-location-dot opacity-60"></i>
                                <?= ucfirst(str_replace('_', ' ', $appointment['meeting_type'])) ?>
                            </div>
                        </div>

                        <?php if (!empty($appointment['reason'])): ?>
                            <div class="mt-4 p-4 bg-white/10 rounded-2xl text-xs font-semibold leading-relaxed border border-white/5 relative z-10">
                                <span class="font-bold opacity-60 block uppercase tracking-wider mb-1 text-[9px]"><i class="fa-solid fa-circle-info mr-1"></i>Reason for Meeting:</span>
                                <?= nl2br(htmlspecialchars($appointment['reason'])) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($appointment['admin_name']): ?>
                            <div class="mt-6 pt-6 border-t border-white/10 text-xs flex items-center gap-3">
                                <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center font-bold">
                                    <?= strtoupper(substr($appointment['admin_name'], 0, 1)) ?>
                                </div>
                                <span class="opacity-80">Moderator: <span class="font-black"><?= htmlspecialchars($appointment['admin_name']) ?></span></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="text-center">
                        <span class="inline-block px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-widest border-2
                            <?= $appointment['status'] == 'confirmed' ? 'border-green-500 text-green-600' : 'border-amber-400 text-amber-500' ?>">
                            <i class="fa-solid <?= $appointment['status'] == 'confirmed' ? 'fa-check' : 'fa-hourglass' ?> mr-1"></i>
                            <?= strtoupper($appointment['status']) ?>
                        </span>
                    </div>

                    <!-- Admin confirmation form if student-booked appointment is pending -->
                    <?php if ($appointment['status'] == 'pending' && $isAdmin): ?>
                        <div class="p-6 bg-slate-50 border border-slate-200 rounded-3xl space-y-4">
                            <h4 class="font-black text-slate-800 text-xs uppercase tracking-wider">
                                <i class="fa-solid fa-circle-question text-indigo-500 mr-1.5"></i>Action Required
                            </h4>
                            <p class="text-[11px] text-slate-500 font-bold leading-relaxed">The student has requested this session. You can accept it as is, or modify details below to confirm it.</p>

                            <form action="actions/appointment.php" method="POST" class="space-y-4">
                                <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                                <input type="hidden" name="confirm_action" value="1">
                                <div>
                                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2">Adjust/Confirm Date</label>
                                    <input type="datetime-local" name="appointment_date"
                                           min="<?= $minDate ?>" max="<?= $maxDate ?>"
                                           value="<?= date('Y-m-d\TH:i', strtotime($appointment['appointment_date'])) ?>"
                                           required
                                           class="w-full bg-white border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-3 py-2.5 text-xs font-bold">
                                </div>
                                <div>
                                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2">Adjust/Confirm Protocol</label>
                                    <select name="meeting_type" class="w-full bg-white border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-3 py-2.5 text-xs font-bold appearance-none">
                                        <option value="in_person"  <?= $appointment['meeting_type'] === 'in_person' ? 'selected' : '' ?>>Physical Meeting (Office)</option>
                                        <option value="online"     <?= $appointment['meeting_type'] === 'online'    ? 'selected' : '' ?>>Virtual Session (Google Meet)</option>
                                        <option value="phone"      <?= $appointment['meeting_type'] === 'phone'     ? 'selected' : '' ?>>Priority Phone Call</option>
                                    </select>
                                </div>
                                <button type="submit"
                                        class="w-full bg-green-600 hover:bg-green-700 text-white font-black py-3 rounded-xl transition-all text-[10px] uppercase tracking-widest shadow-lg shadow-green-100 flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-circle-check"></i> Approve &amp; Confirm Session
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($isLoggedIn && ($isAdmin || $isHod || $isAssignedStaff)): ?>
                <!-- ── Admin / HOD / Assigned Staff schedule appointment directly ── -->
                <p class="text-xs text-slate-500 font-bold leading-relaxed mb-6">Schedule a formal session with the student to resolve this Complaint officially.</p>
                <form action="actions/appointment.php" method="POST" class="space-y-4">
                    <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Select Date &amp; Time</label>
                        <span class="text-[9px] text-indigo-600 font-bold block mb-2">Must be within Academic Year: <?= htmlspecialchars($range['label']) ?></span>
                        <input type="datetime-local" name="appointment_date"
                               min="<?= $minDate ?>" max="<?= $maxDate ?>" required
                               class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Meeting Protocol</label>
                        <select name="meeting_type" class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm font-bold appearance-none">
                            <option value="in_person">Physical Meeting (Office)</option>
                            <option value="online">Virtual Session (Google Meet)</option>
                            <option value="phone">Priority Phone Call</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Purpose / Message</label>
                        <textarea name="reason" rows="2"
                                  class="w-full bg-slate-50 border-slate-200 rounded-2xl focus:ring-indigo-500 focus:border-indigo-500 resize-none px-4 py-3 text-sm"
                                  placeholder="Provide context or instructions..."></textarea>
                    </div>
                    <button type="submit" class="w-full btn-orange py-3.5 shadow-lg shadow-orange-100">
                        Confirm Appointment
                    </button>
                </form>

            <?php elseif ($isLoggedIn && $complaint['user_id'] == $_SESSION['user_id']): ?>
                <!-- ── Student booking flow ── -->
                <p class="text-xs text-slate-500 font-bold leading-relaxed mb-6">Need to discuss this Complaint with administrators? Request a formal session below.</p>
                <form action="actions/appointment.php" method="POST" class="space-y-4">
                    <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Select Date &amp; Time</label>
                        <span class="text-[9px] text-indigo-600 font-bold block mb-2">Must be within Academic Year: <?= htmlspecialchars($range['label']) ?></span>
                        <input type="datetime-local" name="appointment_date"
                               min="<?= $minDate ?>" max="<?= $maxDate ?>" required
                               class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Meeting Protocol</label>
                        <select name="meeting_type" class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm font-bold appearance-none">
                            <option value="in_person">Physical Meeting (Office)</option>
                            <option value="online">Virtual Session (Google Meet)</option>
                            <option value="phone">Priority Phone Call</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Reason for Appointment</label>
                        <textarea name="reason" rows="3" required
                                  class="w-full bg-slate-50 border-slate-200 rounded-2xl focus:ring-indigo-500 focus:border-indigo-500 resize-none px-4 py-3 text-sm"
                                  placeholder="Please specify why you are asking for an appointment..."></textarea>
                    </div>
                    <button type="submit" class="w-full btn-orange py-3.5 shadow-lg shadow-orange-100">
                        Request Appointment
                    </button>
                </form>

            <?php elseif (!$isLoggedIn): ?>
                <div class="text-center">
                    <a href="javascript:void(0)" onclick="openAuthModal('login')" class="btn-orange w-full py-3">Sign in to book</a>
                </div>

            <?php else: ?>
                <div class="p-6 text-center bg-slate-50 rounded-2xl border border-slate-100">
                    <i class="fa-solid fa-lock text-slate-300 mb-3 text-xl"></i>
                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Appointment Restricted</p>
                </div>
            <?php endif; ?>

        </div>
    </div><!-- /sidebar -->

</div><!-- /grid -->

<!-- ── Edit & Delete Modals (Student Authors — pending only) ──────────────── -->
<?php if ($isAuthor && $complaint['status'] === 'pending'): ?>

    <!-- Edit Complaint Modal -->
    <div id="edit-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-3xl max-w-lg w-full mx-4 overflow-hidden shadow-2xl border border-slate-200 transform scale-95 transition-transform duration-300">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-slate-800 text-sm uppercase tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-indigo-600"></i> Edit Complaint
                </h3>
                <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 transition-colors w-8 h-8 flex items-center justify-center rounded-full hover:bg-slate-200">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
            <form action="actions/edit_complaint.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">

                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Complaint Category</label>
                    <select name="category" required class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm font-bold appearance-none">
                        <option value="administrative" <?= $complaint['category'] === 'administrative' ? 'selected' : '' ?>>Administrative &amp; Rules</option>
                        <option value="academics"      <?= $complaint['category'] === 'academics'      ? 'selected' : '' ?>>Academics Department</option>
                        <option value="finance"        <?= $complaint['category'] === 'finance'        ? 'selected' : '' ?>>Finance Office</option>
                        <option value="facilities"     <?= $complaint['category'] === 'facilities'     ? 'selected' : '' ?>>Facilities &amp; Maintenance</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Description</label>
                    <textarea name="complaint_text" rows="6" required
                              class="w-full bg-slate-50 border-slate-200 rounded-2xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm"
                              placeholder="Describe your Complaint in detail..."><?= htmlspecialchars($complaint['complaint_text']) ?></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeEditModal()"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 transition-colors font-bold text-xs uppercase tracking-widest">
                        Cancel
                    </button>
                    <button type="submit"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white font-black py-2.5 px-6 rounded-xl transition-all text-xs uppercase tracking-widest shadow-lg shadow-indigo-100">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Complaint Modal -->
    <div id="delete-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-3xl max-w-md w-full mx-4 overflow-hidden shadow-2xl border border-slate-200 transform scale-95 transition-transform duration-300">
            <div class="p-6 text-center space-y-4">
                <div class="w-16 h-16 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-4 border border-rose-100 shadow-sm animate-bounce">
                    <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                </div>
                <h3 class="font-black text-slate-900 text-xl">Delete Complaint?</h3>
                <p class="text-sm text-slate-500 leading-relaxed px-4">Are you sure you want to permanently delete this Complaint? This action cannot be undone and will cancel any scheduled sessions.</p>

                <form action="actions/delete_complaint.php" method="POST" class="flex items-center justify-center gap-3 pt-6 border-t border-slate-100">
                    <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                    <button type="button" onclick="closeDeleteModal()"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 transition-colors font-bold text-xs uppercase tracking-widest">
                        Keep It
                    </button>
                    <button type="submit"
                            class="bg-rose-600 hover:bg-rose-700 text-white font-black py-2.5 px-6 rounded-xl transition-all text-xs uppercase tracking-widest shadow-lg shadow-rose-100">
                        Delete Permanently
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
    function openEditModal() {
        const modal = document.getElementById('edit-modal');
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            modal.querySelector('.transform').classList.remove('scale-95');
        }, 10);
    }
    function closeEditModal() {
        const modal = document.getElementById('edit-modal');
        modal.classList.add('opacity-0');
        modal.querySelector('.transform').classList.add('scale-95');
        setTimeout(() => modal.classList.add('hidden'), 300);
    }
    function openDeleteModal() {
        const modal = document.getElementById('delete-modal');
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            modal.querySelector('.transform').classList.remove('scale-95');
        }, 10);
    }
    function closeDeleteModal() {
        const modal = document.getElementById('delete-modal');
        modal.classList.add('opacity-0');
        modal.querySelector('.transform').classList.add('scale-95');
        setTimeout(() => modal.classList.add('hidden'), 300);
    }
    </script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>