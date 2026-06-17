<?php
// index.php  Public Landing Page
require_once 'config/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    if (in_array($_SESSION['role'], ['admin', 'moderator'])) {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'staff') {
        header('Location: staff_dashboard.php');
    } else {
        header('Location: student/dashboard.php');
    }
    exit;
}

try {
    $totalComplaints = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
    $resolvedCount   = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'resolved'")->fetchColumn();
    $totalUsers      = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
    $resolutionRate  = $totalComplaints > 0 ? round(($resolvedCount / $totalComplaints) * 100) : 0;
} catch (Exception $e) {
    $totalComplaints = $resolvedCount = $totalUsers = $resolutionRate = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INES Voice — Student Grievance Platform</title>
    <meta name="description" content="INES Ruhengeri's official AI-powered student grievance platform.">
    <link rel="icon" type="image/png" href="/complaintSystem/assets/ines-logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ─── Navbar ─── -->
<nav class="navbar">
    <div class="container">
        <!-- Logo -->
        <a href="index.php" class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-lg" style="background:var(--slate-200)">
                <img src="assets/ines-logo.png" alt="Logo">
            </div>
            <span class="font-heading font-bold text-2xl" style="color:var(--navy)">INES <span style="color:var(--orange)">Voice</span></span>
        </a>

        <!-- Nav links (desktop) -->
        <div class="hidden md:flex items-center gap-2">
            <a href="#" class="nav-link active">Home</a>
            <a href="#how" class="nav-link">How It Works</a>
            <a href="#features" class="nav-link">Features</a>
            <a href="auth/login.php?portal=student" class="nav-link font-bold" style="color:var(--purple)"><i class="fa-solid fa-graduation-cap mr-1.5"></i> Student Portal</a>
            <a href="auth/login.php?portal=staff" class="btn-orange-outline text-sm px-6 py-2.5 flex items-center gap-2 ml-4" style="border-width: 2px;">
                <i class="fa-solid fa-user-tie"></i> Staff Portal <i class="fa-solid fa-arrow-right ml-1 text-2xs"></i>
            </a>
        </div>

        <!-- Mobile toggle -->
        <button class="md:hidden p-2 rounded-lg" style="color:var(--purple)" id="mobile-menu-btn">
            <i class="fa-solid fa-bars text-xl"></i>
        </button>
    </div>

    <!-- Mobile menu -->
    <div id="mobile-menu" class="hidden md:hidden px-6 pb-6 rounded-b-3xl bg-white border-t border-gray-50 shadow-xl">
        <div class="flex flex-col gap-3 pt-4">
            <a href="#how" class="nav-link">How It Works</a>
            <a href="#features" class="nav-link">Features</a>
            <a href="auth/login.php?portal=student" class="nav-link"><i class="fa-solid fa-graduation-cap mr-1.5"></i> Student Portal</a>
            <a href="auth/login.php?portal=staff" class="btn-orange-outline text-center flex items-center justify-center gap-2 mt-2 py-3 px-6" style="border-width: 2px;">
                <i class="fa-solid fa-user-tie"></i> Staff Portal <i class="fa-solid fa-arrow-right ml-1 text-2xs"></i>
            </a>
        </div>
    </div>
</nav>

<?php include 'includes/auth_modal.php'; ?>

<!-- ─── Hero Section ─── -->
<section class="hero">
    <!-- Decorative ladder -->
    <div class="ladder">
        <div class="ladder-rail-l"></div>
        <div class="ladder-rail-r"></div>
        <div class="ladder-rungs">
            <?php for($i=0; $i<6; $i++): ?>
            <div class="ladder-rung"></div>
            <?php endfor; ?>
        </div>
    </div>

    <div class="max-w-6xl mx-auto px-6 relative z-10">
        <div class="flex flex-col md:flex-row items-center justify-between gap-16">
            <!-- Left: Text -->
            <div class="flex-1 max-w-xl text-white">
                <div class="inline-flex items-center gap-2 mb-6 px-4 py-2 rounded-full text-xs font-bold uppercase tracking-widest" style="background:rgba(255,255,255,.1); color:rgba(255,255,255,.9)">
                    <span class="w-2 h-2 rounded-full animate-pulse" style="background:var(--orange)"></span>
                    INES Ruhengeri official platform
                </div>

                <h1 class="font-heading font-black text-5xl sm:text-6xl leading-tight mb-8" style="color:#fff">
                    Your voice is the<br>
                    <span style="color:var(--orange)">engine of change.</span>
                </h1>

                <p class="text-lg leading-relaxed mb-10 opacity-90" style="max-width:480px">
                    INES Voice is your official, secure platform to raise grievances and track resolutions privately. Our Gemini AI ensures your voice reaches the right hands instantly.
                </p>

                <div class="flex flex-wrap gap-5">
                    <a href="auth/login.php?portal=student" class="btn-orange-outline text-base px-8 py-4 flex items-center gap-3" style="border-color:rgba(255,255,255,.3); color:#fff;">
                        <i class="fa-solid fa-graduation-cap"></i> Student Portal <i class="fa-solid fa-arrow-right ml-2 text-xs"></i>
                    </a>
                    <a href="auth/login.php?portal=staff" class="btn-orange-outline text-base px-8 py-4 flex items-center gap-3" style="border-color:rgba(255,255,255,.3); color:#fff;">
                        <i class="fa-solid fa-user-tie"></i> Staff Portal <i class="fa-solid fa-arrow-right ml-2 text-xs"></i>
                    </a>
                </div>
            </div>

            <!-- Right: Hero image -->
            <div class="flex-shrink-0 hidden lg:block">
                <div class="hero-image-wrap">
                    <div class="orange-blob"></div>
                    <div class="img-circle">
                        <div style="width:100%;height:100%;background:linear-gradient(135deg,rgba(86,83,196,0.8),rgba(61,58,143,0.8)),url('assets/inesBG.jpg') center/cover no-repeat;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:16px;">
                            <i class="fa-solid fa-graduation-cap text-white" style="font-size:80px;opacity:.8"></i>
                            <p class="text-white font-black text-lg opacity-80 uppercase tracking-widest">INES Ruhengeri</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Curved bottom -->
    <div class="hero-curve">
        <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
            <path d="M985.66,92.83C906.67,72,823.78,31,743.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86A600.21,600.21,0,0,1,0,27.35V120H1200V95.8C1132.19,118.92,1055.71,111.31,985.66,92.83Z" fill="#ffffff"></path>
        </svg>
    </div>
</section>

<!-- ─── Stats Strip ─── -->
<section class="stats-strip">
    <div class="max-w-5xl mx-auto px-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 reveal">
            <div class="stat-item">
                <div class="stat-num"><?= number_format($totalComplaints) ?><span>+</span></div>
                <div class="stat-label">Complaints Filed</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><span><?= number_format($resolvedCount) ?></span></div>
                <div class="stat-label">Issues Resolved</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= $resolutionRate ?><span>%</span></div>
                <div class="stat-label">Resolution Rate</div>
            </div>
            <div class="stat-item">
                <div class="stat-num"><?= number_format($totalUsers) ?><span>+</span></div>
                <div class="stat-label">Students Registered</div>
            </div>
        </div>
    </div>
</section>

<!-- ─── How It Works ─── -->
<section id="how" class="py-20 px-6" style="background:#fafafa">
    <div class="max-w-5xl mx-auto">
        <div class="text-center mb-4 reveal">
            <p style="color:var(--orange); font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:.12em">Simple Process</p>
        </div>
        <div class="text-center mb-14 reveal">
            <h2 class="font-heading font-black text-3xl sm:text-4xl section-title">
                <span class="bold">How</span> <span class="accent">It Works</span>
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="step-card reveal" style="transition-delay:.05s">
                <div class="step-badge">1</div>
                <h3 class="font-heading font-bold text-base mb-2" style="color:var(--navy)">Submit Your Complaint</h3>
                <p style="font-size:13px; color:#666; line-height:1.8">Describe your issue in plain language. Submit publicly or stay anonymous — your choice, always respected.</p>
            </div>
            <div class="step-card reveal" style="transition-delay:.15s">
                <div class="step-badge">2</div>
                <h3 class="font-heading font-bold text-base mb-2" style="color:var(--navy)">AI Classifies & Routes</h3>
                <p style="font-size:13px; color:#666; line-height:1.8">An AI that automatically categorizes your complaint and assigns urgency so it reaches the right person, fast.</p>
            </div>
            <div class="step-card reveal" style="transition-delay:.25s">
                <div class="step-badge">3</div>
                <h3 class="font-heading font-bold text-base mb-2" style="color:var(--navy)">Track & Get Resolved</h3>
                <p style="font-size:13px; color:#666; line-height:1.8">Monitor real-time status, receive notifications, and get appointment confirmations until solved.</p>
            </div>
        </div>
    </div>
</section>

<!-- ─── Features ─── -->
<section id="features" class="py-20 px-6" style="background:#fff">
    <div class="max-w-5xl mx-auto">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-12 gap-4">
            <div class="reveal">
                <p style="color:var(--orange); font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:.12em; margin-bottom:6px">Why INES Voice</p>
                <h2 class="font-heading font-black text-3xl sm:text-4xl section-title">
                    <span class="bold">Essential</span> <span class="accent">Features</span>
                </h2>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php
            $features = [
                ['fa-robot',          'AI Classification',    'Gemini AI categorizes complaints by topic and urgency — low, medium, high, critical — instantly.'],
                ['fa-user-secret',    'Anonymous Mode',       'Submit without revealing your identity. Speak freely without fear of any consequences.'],
                ['fa-bell',           'Live Notifications',   'Get real-time alerts when your complaint status changes or when an admin responds.'],
                ['fa-shield-halved',  'Private & Secure',     'Grievances are completely private. Only you and authorized university administration can see your complaints.'],
                ['fa-calendar-check', 'Appointments',         'Admins can schedule in-person or virtual meetings directly from your complaint.'],
                ['fa-chart-line',     'Admin Analytics',      'Administrators get powerful dashboards to track resolution trends and system health.'],
            ];
            foreach ($features as $i => [$icon, $title, $desc]):
            ?>
            <div class="feature-card reveal" style="transition-delay:<?= ($i % 3) * 0.1 ?>s">
                <div class="feature-icon"><i class="fa-solid <?= $icon ?>"></i></div>
                <div class="feature-title"><?= $title ?></div>
                <div class="feature-desc"><?= $desc ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ─── CTA Banner ─── -->
<section class="py-20 px-6" style="background:#fafafa">
    <div class="max-w-4xl mx-auto reveal">
        <div class="cta-banner text-center" style="background: linear-gradient(135deg, rgba(86,83,196,0.9), rgba(61,58,143,0.9)), url('assets/complaint.png') center/cover no-repeat; border-radius: 48px; box-shadow: 0 20px 40px rgba(79,70,229,0.15); padding: 56px 40px;">
            <div class="relative z-10 flex flex-col items-center">
                <h2 class="font-heading font-black text-3xl sm:text-4xl text-white mb-4">Ready to be heard?</h2>
                <p style="color:rgba(255,255,255,.75); font-size:15px; margin-bottom:32px; max-width:420px; margin-left:auto; margin-right:auto; line-height:1.7">
                    Join your fellow students and start raising your voice for a better INES campus experience.
                </p>
                <a href="auth/login.php?portal=student" class="btn-orange-outline text-base px-8 py-4 inline-flex items-center gap-3 justify-center" style="border-color:rgba(255,255,255,.3); color:#fff;">
                    Start Raising Your Voice <i class="fa-solid fa-arrow-right ml-2 text-xs"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ─── Footer ─── -->
<footer class="py-10 px-6">
    <div class="max-w-5xl mx-auto flex flex-col sm:flex-row justify-between items-center gap-5">
        <div class="flex items-center gap-2.5">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-lg" style="background:var(--slate-200)">
                <img src="assets/ines-logo.png" alt="Logo">
            </div>
            <span class="font-heading font-bold text-base text-white">INES <span style="color:var(--orange)">Voice</span></span>
        </div>
        <p style="color:rgba(255,255,255,.4); font  -size:12px">&copy; 2026 INES Ruhengeri Voice Platform. All rights reserved.</p>
        <div class="flex items-center gap-5">
            <a href="auth/login.php?portal=student" style="color:rgba(255,255,255,.5); font-size:13px; font-weight:600" class="hover:text-white transition-colors">Student Portal</a>
            <a href="auth/login.php?portal=staff" style="color:rgba(255,255,255,.5); font-size:13px; font-weight:600" class="hover:text-white transition-colors">Staff Portal</a>
        </div>
    </div>
</footer>

<script>
// Mobile menu
document.getElementById('mobile-menu-btn').addEventListener('click', () => {
    document.getElementById('mobile-menu').classList.toggle('hidden');
});

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        e.preventDefault();
        const el = document.querySelector(a.getAttribute('href'));
        if (el) el.scrollIntoView({ behavior: 'smooth' });
    });
});

// Scroll reveal
const observer = new IntersectionObserver(entries => {
    entries.forEach(e => {
        if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); }
    });
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
</script>
</body>
</html>
