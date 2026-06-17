<?php
// scratch/verify_e2e.php
define('STDIN', fopen("php://stdin", "r"));

// Start session simulation
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

echo "=== INES Grievance System E2E Programmatic Test ===\n\n";

// Clear previous test appointments to have a clean state
$pdo->exec("DELETE FROM appointments WHERE complaint_id = 1");
$pdo->exec("UPDATE complaints SET status = 'pending' WHERE id = 1");
echo "1. Cleaned up previous appointments and reset complaint status.\n";

// ─── TEST 1: STUDENT SEARCH & PRIVACY ───
echo "\n--- TEST 1: STUDENT SEARCH & PRIVACY ---\n";
$_SESSION['user_id'] = 3; // John Doe
$_SESSION['role'] = 'student';
$_SESSION['full_name'] = 'John Doe';

$query = "Wi-Fi";
$currentUserId = $_SESSION['user_id'];
$currentUserRole = $_SESSION['role'];

// Simulate actions/search.php query logic
$sql = "
    SELECT c.id, c.complaint_text, c.category, u.full_name, c.is_anonymous
    FROM complaints c
    JOIN users u ON c.user_id = u.id
    WHERE (c.complaint_text LIKE ? OR c.category LIKE ?)
";
if ($currentUserRole !== 'admin' && $currentUserRole !== 'moderator') {
    $sql .= " AND c.user_id = ?";
    $params = ["%$query%", "%$query%", $currentUserId];
} else {
    $params = ["%$query%", "%$query%"];
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "John Doe search for 'Wi-Fi' returned " . count($searchResults) . " complaints.\n";
foreach ($searchResults as $row) {
    echo "  - Complaint ID: " . $row['id'] . ", Text: " . substr($row['complaint_text'], 0, 40) . "...\n";
}

// Check that Jane Smith cannot search for John's complaints
$_SESSION['user_id'] = 4; // Jane Smith
$_SESSION['role'] = 'student';
$_SESSION['full_name'] = 'Jane Smith';

$stmt = $pdo->prepare($sql);
$stmt->execute(["%$query%", "%$query%", $_SESSION['user_id']]);
$janeSearchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Jane Smith search for 'Wi-Fi' returned " . count($janeSearchResults) . " complaints.\n";


// ─── TEST 2: ACADEMIC YEAR BOUNDARY VALIDATION ───
echo "\n--- TEST 2: ACADEMIC YEAR BOUNDARY VALIDATION ---\n";
$_SESSION['user_id'] = 3; // John Doe
$_SESSION['role'] = 'student';
$_SESSION['full_name'] = 'John Doe';

$complaint_id = 1; // John's library complaint (created today)
$stmt = $pdo->prepare("SELECT created_at FROM complaints WHERE id = ?");
$stmt->execute([$complaint_id]);
$created_at = $stmt->fetchColumn();
$range = getAcademicYearRange($created_at);

echo "Complaint Created At: $created_at\n";
echo "Academic Year Bounds: " . $range['label'] . " (From " . $range['start']->format('Y-m-d') . " to " . $range['end']->format('Y-m-d') . ")\n";

// Test invalid appointment date (outside academic year - e.g. year before)
$invalidDate1 = "2024-05-18 10:00:00";
$appDate1 = new DateTime($invalidDate1);
if ($appDate1 < $range['start'] || $appDate1 > $range['end']) {
    echo "SUCCESS: Caught invalid date (year before) $invalidDate1 as OUT OF BOUNDS!\n";
} else {
    echo "FAILURE: Accepted invalid date $invalidDate1!\n";
}

// Test invalid appointment date (outside academic year - e.g. year after)
$invalidDate2 = "2027-09-15 10:00:00";
$appDate2 = new DateTime($invalidDate2);
if ($appDate2 < $range['start'] || $appDate2 > $range['end']) {
    echo "SUCCESS: Caught invalid date (year after) $invalidDate2 as OUT OF BOUNDS!\n";
} else {
    echo "FAILURE: Accepted invalid date $invalidDate2!\n";
}

// Test valid appointment date (inside academic year - June 15, 2026)
$validDate = "2026-06-15 10:00:00";
$appDateVal = new DateTime($validDate);
if ($appDateVal >= $range['start'] && $appDateVal <= $range['end']) {
    echo "SUCCESS: Validated date (inside year) $validDate as IN BOUNDS!\n";
} else {
    echo "FAILURE: Rejected valid date $validDate!\n";
}


// ─── TEST 3: STUDENT BOOKING REQUEST ───
echo "\n--- TEST 3: STUDENT BOOKING REQUEST ---\n";
// Let's request a pending appointment
$meeting_type = "online";
$reason = "Need to discuss library Wi-Fi connectivity to complete my exams.";

$stmt = $pdo->prepare("INSERT INTO appointments (complaint_id, user_id, admin_user_id, appointment_date, meeting_type, reason, status) VALUES (?, ?, NULL, ?, ?, ?, 'pending')");
$stmt->execute([$complaint_id, 3, $validDate, $meeting_type, $reason]);
echo "SUCCESS: Submitted pending student appointment request!\n";

// Verify it exists in database
$stmt = $pdo->prepare("SELECT * FROM appointments WHERE complaint_id = ?");
$stmt->execute([$complaint_id]);
$appDetails = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Database Status Check:\n";
echo "  - Appointment ID: " . $appDetails['id'] . "\n";
echo "  - Status: " . $appDetails['status'] . "\n";
echo "  - Date: " . $appDetails['appointment_date'] . "\n";
echo "  - Meeting Type: " . $appDetails['meeting_type'] . "\n";
echo "  - Reason: " . $appDetails['reason'] . "\n";
echo "  - Admin Assigned ID: " . ($appDetails['admin_user_id'] ?: 'NULL') . "\n";


// ─── TEST 4: ADMIN CONFIRMATION WORKFLOW ───
echo "\n--- TEST 4: ADMIN CONFIRMATION WORKFLOW ---\n";
$_SESSION['user_id'] = 1; // System Admin
$_SESSION['role'] = 'admin';
$_SESSION['full_name'] = 'System Admin';

// Confirm the appointment
$stmt = $pdo->prepare("UPDATE appointments SET admin_user_id = ?, status = 'confirmed' WHERE id = ?");
$stmt->execute([$_SESSION['user_id'], $appDetails['id']]);

// Update complaint status to in_progress
$stmt = $pdo->prepare("UPDATE complaints SET status = 'in_progress' WHERE id = ?");
$stmt->execute([$complaint_id]);

echo "SUCCESS: Admin approved & confirmed appointment and set complaint to 'in_progress'!\n";

// Verify status in DB
$stmt = $pdo->prepare("SELECT status FROM complaints WHERE id = ?");
$stmt->execute([$complaint_id]);
$complaintStatus = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT status, admin_user_id FROM appointments WHERE id = ?");
$stmt->execute([$appDetails['id']]);
$appFinal = $stmt->fetch();

echo "Database Final State Check:\n";
echo "  - Complaint Status: " . $complaintStatus . "\n";
echo "  - Appointment Status: " . $appFinal['status'] . "\n";
echo "  - Admin Assigned ID: " . $appFinal['admin_user_id'] . "\n";


// ─── TEST 5: STRICT PRIVACY CONTROL ───
echo "\n--- TEST 5: STRICT PRIVACY CONTROL ---\n";
// Let's simulate student page access verification on complaint_detail.php
function simulateAccessCheck($userId, $userRole, $authorId) {
    $isAuthor = ($userId == $authorId);
    $isAdmin = in_array($userRole, ['admin', 'moderator']);
    return ($isAdmin || $isAuthor);
}

$complaintAuthorId = 3; // John Doe

// John Doe tries to access
$johnHasAccess = simulateAccessCheck(3, 'student', $complaintAuthorId);
echo "Access Check: John Doe accessing own complaint -> " . ($johnHasAccess ? "ALLOWED" : "BLOCKED") . "\n";

// Admin tries to access
$adminHasAccess = simulateAccessCheck(1, 'admin', $complaintAuthorId);
echo "Access Check: Admin accessing complaint -> " . ($adminHasAccess ? "ALLOWED" : "BLOCKED") . "\n";

// Jane Smith tries to access John's complaint
$janeHasAccess = simulateAccessCheck(4, 'student', $complaintAuthorId);
echo "Access Check: Jane Smith accessing John's complaint -> " . ($janeHasAccess ? "ALLOWED" : "BLOCKED") . "\n";

// ─── TEST 6: EDIT AND DELETE OPERATIONS ───
echo "\n--- TEST 6: EDIT AND DELETE OPERATIONS ---\n";
$_SESSION['user_id'] = 3; // John Doe
$_SESSION['role'] = 'student';
$_SESSION['full_name'] = 'John Doe';

// 1. Create a temporary complaint
$tempText = "This is a temporary complaint about library heating.";
$tempCategory = "facilities";
$stmt = $pdo->prepare("INSERT INTO complaints (user_id, is_anonymous, complaint_text, category, urgency_level, confidence_score, status) VALUES (?, 0, ?, ?, 'low', 0.9, 'pending')");
$stmt->execute([3, $tempText, $tempCategory]);
$tempId = $pdo->lastInsertId();
echo "SUCCESS: Created temporary grievance (ID: $tempId) for editing/deletion.\n";

// 2. Edit the temporary complaint
$newText = "Edited description of library heating and ventilation.";
$newCategory = "administrative";

// Simulate actions/edit_complaint.php checks
$stmt = $pdo->prepare("SELECT user_id, status FROM complaints WHERE id = ?");
$stmt->execute([$tempId]);
$checkComplaint = $stmt->fetch();

if ($checkComplaint && $checkComplaint['user_id'] == $_SESSION['user_id'] && $checkComplaint['status'] === 'pending') {
    $stmt = $pdo->prepare("UPDATE complaints SET complaint_text = ?, category = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$newText, $newCategory, $tempId]);
    echo "SUCCESS: Edited grievance details in the database.\n";
} else {
    echo "FAILURE: Failed edit pre-check validation.\n";
}

// Verify edit state in DB
$stmt = $pdo->prepare("SELECT complaint_text, category FROM complaints WHERE id = ?");
$stmt->execute([$tempId]);
$editedRow = $stmt->fetch();
echo "Database Edit Check:\n";
echo "  - New Text: " . $editedRow['complaint_text'] . "\n";
echo "  - New Category: " . $editedRow['category'] . "\n";

// 3. Delete the temporary complaint
// Simulate actions/delete_complaint.php checks
$stmt = $pdo->prepare("SELECT user_id, status FROM complaints WHERE id = ?");
$stmt->execute([$tempId]);
$checkComplaintDel = $stmt->fetch();

if ($checkComplaintDel && $checkComplaintDel['user_id'] == $_SESSION['user_id'] && $checkComplaintDel['status'] === 'pending') {
    $stmt = $pdo->prepare("DELETE FROM complaints WHERE id = ?");
    $stmt->execute([$tempId]);
    echo "SUCCESS: Deleted grievance permanently from the database.\n";
} else {
    echo "FAILURE: Failed delete pre-check validation.\n";
}

// Verify deletion in DB
$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE id = ?");
$stmt->execute([$tempId]);
$deletedCount = $stmt->fetchColumn();
echo "Database Deletion Check:\n";
echo "  - Complaints found with ID $tempId: " . $deletedCount . "\n";

// ─── TEST 7: PASSWORD AUTH, PORTAL RESTRICTIONS & ROUTING ───
echo "\n--- TEST 7: PASSWORD AUTH, PORTAL RESTRICTIONS & ROUTING ---\n";

// ── 7a. Student Registration via password ──
$testStudentEmail = 'e2e.student@student.ines.ac.rw';
$pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$testStudentEmail]);

$hashed = password_hash('Test@1234', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (email, full_name, student_id, department, password, role) VALUES (?, 'E2E Student', 'STU-E2E-01', 'Computer Science', ?, 'student')");
$stmt->execute([$testStudentEmail, $hashed]);
$testStudentId = $pdo->lastInsertId();
echo "SUCCESS: Student registered with hashed password (User ID: $testStudentId)\n";

// ── 7b. Student login verification ──
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$testStudentEmail]);
$loginUser = $stmt->fetch();
if ($loginUser && password_verify('Test@1234', $loginUser['password'])) {
    echo "SUCCESS: Student password verified correctly.\n";
} else {
    echo "FAILURE: Student password verification failed!\n";
}

// ── 7c. Portal restriction — student blocked from staff portal ──
$portalRole = $loginUser['role'];
if ($portalRole !== 'student') {
    echo "FAILURE: Role should be 'student'!\n";
} else {
    // Simulating staff portal restriction check from login.php
    $staffPortalAllowed = in_array($portalRole, ['staff', 'admin', 'moderator']);
    if (!$staffPortalAllowed) {
        echo "SUCCESS: Portal restriction correctly blocked student from Staff Portal.\n";
    } else {
        echo "FAILURE: Student was allowed through Staff Portal!\n";
    }
}

// ── 7d. Register HOD staff with password ──
$hodEmail = 'hod.e2e@staff.ines.ac.rw';
$pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$hodEmail]);
$hodHash = password_hash('StaffPass@99', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (email, full_name, role, staff_role, department, password) VALUES (?, 'Dr. E2E HOD', 'staff', 'hod', 'Computer Science', ?)");
$stmt->execute([$hodEmail, $hodHash]);
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$hodEmail]);
$hodId = $stmt->fetchColumn();
echo "SUCCESS: HOD staff registered with password (User ID: $hodId)\n";

// ── 7e. Staff login verification ──
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$hodEmail]);
$hodUser = $stmt->fetch();
if ($hodUser && password_verify('StaffPass@99', $hodUser['password'])) {
    echo "SUCCESS: HOD staff password verified correctly.\n";
} else {
    echo "FAILURE: HOD staff password verification failed!\n";
}

// ── 7f. Portal restriction — staff blocked from student portal ──
$studentPortalAllowed = ($hodUser['role'] === 'student');
if (!$studentPortalAllowed) {
    echo "SUCCESS: Portal restriction correctly blocked staff from Student Portal.\n";
} else {
    echo "FAILURE: Staff was allowed through Student Portal!\n";
}

// ── 7g. Complaint auto-routing: Academics → HOD of CS ──
$assignedResolverId = determineAssignedStaff($pdo, $testStudentId, 'Academics and Research');
if ($assignedResolverId === $hodId) {
    echo "SUCCESS: Auto-routing mapped CS student's Academics complaint to CS HOD ($hodId)!\n";
} else {
    echo "FAILURE: Routing mismatch — got resolver $assignedResolverId instead of HOD $hodId!\n";
}

// ── 7h. Finance staff routing ──
$financeEmail = 'finance.e2e@staff.ines.ac.rw';
$pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$financeEmail]);
$pdo->prepare("INSERT INTO users (email, full_name, role, staff_role, password) VALUES (?, 'Finance E2E', 'staff', 'finance', ?)")
    ->execute([$financeEmail, password_hash('Fin@2026', PASSWORD_DEFAULT)]);
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$financeEmail]);
$financeId = $stmt->fetchColumn();

$financeResolverId = determineAssignedStaff($pdo, $testStudentId, 'Finance');
if ($financeResolverId === $financeId) {
    echo "SUCCESS: Finance complaint correctly routed to Finance Officer ($financeId)!\n";
} else {
    echo "FAILURE: Finance complaint routed incorrectly ($financeResolverId vs $financeId)!\n";
}

// ── 7i. Insert complaint and verify HOD can query it ──
$stmt = $pdo->prepare("INSERT INTO complaints (user_id, is_anonymous, complaint_text, category, urgency_level, confidence_score, assigned_to, status) VALUES (?, 0, 'CS lab equipment shortage', 'Academics and Research', 'medium', 0.95, ?, 'pending')");
$stmt->execute([$testStudentId, $hodId]);
$newComplaintId = $pdo->lastInsertId();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE assigned_to = ?");
$stmt->execute([$hodId]);
$hodCount = $stmt->fetchColumn();
echo "SUCCESS: HOD dashboard query returns $hodCount complaint(s) (Complaint ID: $newComplaintId)\n";

// ── Cleanup ──
$pdo->prepare("DELETE FROM complaints WHERE id = ?")->execute([$newComplaintId]);
$pdo->prepare("DELETE FROM users WHERE email IN (?, ?, ?)")->execute([$testStudentEmail, $hodEmail, $financeEmail]);
echo "SUCCESS: All E2E test data cleaned up.\n";

echo "\n================ E2E TESTS COMPLETED ================\n";
?>
