<?php
// profile_settings.php
require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /complaintSystem/index.php?auth=login');
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get current user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $full_name  = trim($_POST['full_name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $student_id = trim($_POST['student_id'] ?? '');

        if (empty($full_name)) {
            $error = 'Full name is required.';
        } else {
            // Handle profile picture upload
            $profile_pict_name = $user['profile_picture'];
            if (isset($_FILES['profile_pict']) && $_FILES['profile_pict']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['profile_pict']['tmp_name'];
                $fileName = $_FILES['profile_pict']['name'];
                $fileSize = $_FILES['profile_pict']['size'];
                $fileType = $_FILES['profile_pict']['type'];
                $fileNameCmps = explode(".", $fileName);
                $fileExtension = strtolower(end($fileNameCmps));

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    if ($fileSize < 5 * 1024 * 1024) { // Max 5MB
                        $uploadFileDir = __DIR__ . '/uploads/profiles/';
                        if (!is_dir($uploadFileDir)) {
                            mkdir($uploadFileDir, 0777, true);
                        }
                        
                        $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                        $dest_path = $uploadFileDir . $newFileName;
                        
                        if (move_uploaded_file($fileTmpPath, $dest_path)) {
                            $profile_pict_name = '/complaintSystem/uploads/profiles/' . $newFileName;
                        } else {
                            $error = 'There was an error moving the uploaded file.';
                        }
                    } else {
                        $error = 'File is too large. Maximum size allowed is 5MB.';
                    }
                } else {
                    $error = 'Invalid file extension. Only JPG, JPEG, PNG, and WEBP files are allowed.';
                }
            }

            if (empty($error)) {
                // Update database
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, department = ?, student_id = ?, profile_picture = ? WHERE id = ?");
                if ($stmt->execute([$full_name, empty($department) ? null : $department, empty($student_id) ? null : $student_id, $profile_pict_name, $user_id])) {
                    // Update session variables
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['department'] = $department;
                    $_SESSION['profile_pict'] = $profile_pict_name;

                    $success = 'Profile details updated successfully!';
                    
                    // Refresh data
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch();
                } else {
                    $error = 'Failed to update profile details.';
                }
            }
        }
    } elseif ($action === 'change_password') {
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } else {
            // Verify old password
            if ($user['password'] && password_verify($old_password, $user['password'])) {
                // Hash and update
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($stmt->execute([$new_hash, $user_id])) {
                    $success = 'Password updated successfully!';
                } else {
                    $error = 'Failed to update password.';
                }
            } else {
                $error = 'Incorrect old password.';
            }
        }
    }
}

$initial = strtoupper(substr($user['full_name'], 0, 1));
$avatarSrc = $user['profile_picture'] ?: '';
?>

<div class="max-w-4xl mx-auto py-8 px-4">
    
    <!-- Header -->
    <div class="mb-10 text-center">
        <h1 class="font-heading font-black text-slate-900 text-3xl leading-tight">Profile Settings</h1>
        <p class="text-slate-500 text-sm mt-1">Manage your account information and preferences</p>
    </div>

    <!-- Alert Messages -->
    <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl text-xs mb-8 flex items-center gap-3 shadow-md animate-in fade-in slide-in-from-top-2">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span class="font-bold"><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl text-xs mb-8 flex items-center gap-3 shadow-md animate-in fade-in slide-in-from-top-2">
            <i class="fa-solid fa-circle-exclamation text-lg"></i>
            <span class="font-bold"><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        
        <!-- Navigation Menu -->
        <div class="space-y-4">
            <div class="glass rounded-[32px] p-4 border border-slate-100 shadow-xl">
                <div class="flex flex-col items-center pb-6 pt-4 border-b border-slate-100/50">
                    <div class="relative group">
                        <?php if ($avatarSrc): ?>
                            <img src="<?= htmlspecialchars($avatarSrc) ?>" class="w-20 h-20 rounded-[24px] object-cover shadow-lg border border-slate-100">
                        <?php else: ?>
                            <div class="w-20 h-20 bg-indigo-600 rounded-[24px] flex items-center justify-center text-white font-black text-3xl shadow-lg">
                                <?= $initial ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <h3 class="font-black text-slate-800 text-base mt-4 leading-tight"><?= htmlspecialchars($user['full_name']) ?></h3>
                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1.5"><?= htmlspecialchars($user['role']) ?></p>
                </div>
                
                <nav class="flex flex-col gap-1 mt-4">
                    <button onclick="showTab('personal')" id="btn-personal" class="tab-btn w-full flex items-center gap-3 px-5 py-3.5 rounded-[16px] transition-all font-bold text-sm bg-indigo-600 text-white shadow-lg shadow-indigo-100">
                        <i class="fa-solid fa-user-circle w-5 text-center text-base"></i> Personal Details
                    </button>
                    <button onclick="showTab('security')" id="btn-security" class="tab-btn w-full flex items-center gap-3 px-5 py-3.5 rounded-[16px] transition-all font-bold text-sm text-slate-500 hover:bg-slate-50 hover:text-indigo-600">
                        <i class="fa-solid fa-shield-halved w-5 text-center text-base"></i> Security & Password
                    </button>
                </nav>
            </div>
            
            <a href="/complaintSystem/profile.php" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3.5 rounded-2xl flex items-center justify-center gap-2 text-xs transition-all shadow-sm">
                <i class="fa-solid fa-arrow-left"></i> View Public Profile
            </a>
        </div>

        <!-- Form Panels -->
        <div class="md:col-span-2 space-y-6">
            
            <!-- Tab 1: Personal Details -->
            <div id="tab-personal" class="glass rounded-[40px] shadow-2xl p-8 border border-slate-100">
                <h2 class="font-heading font-black text-slate-900 text-lg mb-6 flex items-center gap-3">
                    <i class="fa-solid fa-user-circle text-indigo-600"></i> Personal Details
                </h2>
                
                <form method="POST" action="profile_settings.php" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <!-- Avatar Upload -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 ml-1">Profile Photo</label>
                        <div class="flex items-center gap-5">
                            <?php if ($avatarSrc): ?>
                                <img id="avatar-preview" src="<?= htmlspecialchars($avatarSrc) ?>" class="w-16 h-16 rounded-[18px] object-cover border border-slate-100 shadow-md">
                            <?php else: ?>
                                <div id="avatar-placeholder" class="w-16 h-16 bg-indigo-50 border border-indigo-100 rounded-[18px] flex items-center justify-center text-indigo-600 font-black text-2xl shadow-md">
                                    <?= $initial ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex-1">
                                <input type="file" name="profile_pict" id="profile_pict" class="hidden" accept="image/png, image/jpeg, image/webp" onchange="previewImage(this)">
                                <label for="profile_pict" class="cursor-pointer inline-flex items-center gap-2 bg-slate-50 border border-slate-200 hover:bg-slate-100 px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 transition-all shadow-inner">
                                    <i class="fa-solid fa-cloud-arrow-up"></i> Choose Photo
                                </label>
                                <p class="text-[10px] text-slate-400 mt-2 font-medium">JPEG, PNG, or WEBP. Max 5MB.</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Name -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1" for="full_name">Full Name</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-user text-slate-400 text-xs"></i>
                            </div>
                            <input class="input-field w-full py-3.5 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white" id="full_name" type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                    </div>
                    
                    <!-- Email (Read Only) -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">Email Address</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-envelope text-slate-400 text-xs"></i>
                            </div>
                            <input class="input-field w-full py-3.5 pl-11 pr-4 rounded-2xl text-slate-400 text-sm bg-slate-50 border-slate-100 cursor-not-allowed" type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly disabled>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-2 ml-1"><i class="fa-solid fa-info-circle opacity-60 mr-1"></i> Contact IT support if you need to modify your primary email.</p>
                    </div>

                    <?php if ($user['role'] === 'student'): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <!-- Student ID -->
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1" for="student_id">Student ID</label>
                                <input class="input-field w-full py-3.5 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="student_id" type="text" name="student_id" value="<?= htmlspecialchars($user['student_id'] ?: '') ?>" placeholder="e.g. STU1234">
                            </div>
                            <!-- Department -->
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1" for="department">Department</label>
                                <select class="input-field w-full py-3.5 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="department" name="department">
                                    <option value="">Select Dept...</option>
                                    <option value="Computer Science" <?= $user['department'] === 'Computer Science' ? 'selected' : '' ?>>Computer Science</option>
                                    <option value="Civil Engineering" <?= $user['department'] === 'Civil Engineering' ? 'selected' : '' ?>>Civil Engineering</option>
                                    <option value="Finance" <?= $user['department'] === 'Finance' ? 'selected' : '' ?>>Finance & Accounting</option>
                                    <option value="Law" <?= $user['department'] === 'Law' ? 'selected' : '' ?>>Law</option>
                                    <option value="Business Administration" <?= $user['department'] === 'Business Administration' ? 'selected' : '' ?>>Business Admin</option>
                                    <option value="Biotechnology" <?= $user['department'] === 'Biotechnology' ? 'selected' : '' ?>>Biotechnology</option>
                                </select>
                            </div>
                        </div>
                    <?php endif; ?>

                    <button class="w-full bg-[#F5921E] hover:bg-[#d97b16] text-white font-bold py-4 px-6 rounded-2xl flex justify-center items-center gap-2 text-sm shadow-lg shadow-orange-100 transition-all" type="submit">
                        <span>Save Changes</span>
                        <i class="fa-solid fa-check"></i>
                    </button>
                </form>
            </div>

            <!-- Tab 2: Security & Password -->
            <div id="tab-security" class="glass rounded-[40px] shadow-2xl p-8 border border-slate-100 hidden">
                <h2 class="font-heading font-black text-slate-900 text-lg mb-6 flex items-center gap-3">
                    <i class="fa-solid fa-shield-halved text-indigo-600"></i> Account Security
                </h2>
                
                <form method="POST" action="profile_settings.php" class="space-y-6">
                    <input type="hidden" name="action" value="change_password">
                    
                    <!-- Old Password -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1" for="old_password">Current Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-lock text-slate-400 text-xs"></i>
                            </div>
                            <input class="input-field w-full py-3.5 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white" id="old_password" type="password" name="old_password" placeholder="••••••••" required>
                        </div>
                    </div>

                    <!-- New Password -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1" for="new_password">New Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-key text-slate-400 text-xs"></i>
                            </div>
                            <input class="input-field w-full py-3.5 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white" id="new_password" type="password" name="new_password" placeholder="Minimum 6 characters" required>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1" for="confirm_password">Confirm New Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fa-solid fa-check text-slate-400 text-xs"></i>
                            </div>
                            <input class="input-field w-full py-3.5 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white" id="confirm_password" type="password" name="confirm_password" placeholder="••••••••" required>
                        </div>
                    </div>

                    <button class="w-full bg-[#F5921E] hover:bg-[#d97b16] text-white font-bold py-4 px-6 rounded-2xl flex justify-center items-center gap-2 text-sm shadow-lg shadow-orange-100 transition-all" type="submit">
                        <span>Update Password</span>
                        <i class="fa-solid fa-shield-halved"></i>
                    </button>
                </form>
            </div>
            
        </div>
    </div>
</div>

<script>
function showTab(tabId) {
    // Hide all tabs
    document.getElementById('tab-personal').classList.add('hidden');
    document.getElementById('tab-security').classList.add('hidden');
    
    // Show active tab
    document.getElementById('tab-' + tabId).classList.remove('hidden');
    
    // Reset active button styling
    const btns = document.querySelectorAll('.tab-btn');
    btns.forEach(btn => {
        btn.className = 'tab-btn w-full flex items-center gap-3 px-5 py-3.5 rounded-[16px] transition-all font-bold text-sm text-slate-500 hover:bg-slate-50 hover:text-indigo-600';
    });
    
    // Add active styling
    const activeBtn = document.getElementById('btn-' + tabId);
    activeBtn.className = 'tab-btn w-full flex items-center gap-3 px-5 py-3.5 rounded-[16px] transition-all font-bold text-sm bg-indigo-600 text-white shadow-lg shadow-indigo-100';
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('avatar-preview');
            const placeholder = document.getElementById('avatar-placeholder');
            
            if (preview) {
                preview.src = e.target.result;
            } else if (placeholder) {
                // If preview didn't exist (using placeholder), replace it
                const img = document.createElement('img');
                img.id = 'avatar-preview';
                img.src = e.target.result;
                img.className = 'w-16 h-16 rounded-[18px] object-cover border border-slate-100 shadow-md';
                placeholder.parentNode.replaceChild(img, placeholder);
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'includes/footer.php'; ?>
