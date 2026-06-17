<?php
// includes/helpers.php

// Function to log activity
function logActivity($pdo, $user_id, $action, $ip_address) {
    $stmt = $pdo->prepare("INSERT INTO activities_logs (user_id, action, ip_address) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $action, $ip_address]);
}

// Function to create a notification
function createNotification($pdo, $user_id, $type, $reference_id, $message) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, reference_id, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $type, $reference_id, $message]);
}

// Function to classify complaint using local ML API
function classifyComplaint($text) {
    $url = 'http://127.0.0.1:3000';
    $data = json_encode(['query' => $text]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpcode == 200 && $response) {
        $result = json_decode($response, true);
        if (is_array($result) && isset($result['category']) && isset($result['urgency'])) {
            if (!isset($result['confidence'])) {
                $result['confidence'] = isset($result['category_confidence']) && isset($result['urgency_confidence'])
                    ? round(((float)$result['category_confidence'] + (float)$result['urgency_confidence']) / 2, 4)
                    : 0.90;
            }
            return $result;
        }
    }

    // Fallback if API is unavailable
    $fallback = simpleComplaintClassifier($text);
    $fallback['api_error'] = $curlError ?: 'ML API unavailable';
    return $fallback;
}

function simpleComplaintClassifier($text) {
    $t = strtolower($text);
    $categoryScores = [
        'Finance' => ['fee','payment','refund','invoice','billing','scholarship','clearance','tuition','receipt','balance'],
        'Academics and Research' => ['grade','marks','assignment','exam','lecture','course','syllabus','research','project','timetable'],
        'Hostel and Restaurant' => ['hostel','dormitory','cafeteria','restaurant','meal','food','kitchen','bedding','toilet','water'],
        'ICT' => ['wifi','wi-fi','internet','network','portal','software','computer','lab','printer','login','system'],
        'Facilities and Maintenance' => ['broken','leak','electricity','pipe','roof','window','chair','desk','toilet','pothole','repair'],
    ];

    $urgencyScores = [
        'critical' => ['emergency','unsafe','danger','risk','injured','fire','collapse','serious','immediate','urgent'],
        'high' => ['urgent','blocking','many students','cannot continue','major disruption','as soon as possible','repeatedly','quickly'],
        'medium' => ['attention','review','inconvenience','issue','problem','delay','time','check','moderate'],
        'low' => ['minor','suggestion','improvement','comfortable','convenience','small','simple','future'],
    ];

    $bestCategory = 'Facilities and Maintenance';
    $bestCategoryScore = -1;
    foreach ($categoryScores as $category => $keywords) {
        $score = 0;
        foreach ($keywords as $keyword) {
            if (strpos($t, $keyword) !== false) {
                $score++;
            }
        }
        if ($score > $bestCategoryScore) {
            $bestCategoryScore = $score;
            $bestCategory = $category;
        }
    }

    $bestUrgency = 'medium';
    $bestUrgencyScore = -1;
    foreach ($urgencyScores as $urgency => $keywords) {
        $score = 0;
        foreach ($keywords as $keyword) {
            if (strpos($t, $keyword) !== false) {
                $score++;
            }
        }
        if ($score > $bestUrgencyScore) {
            $bestUrgencyScore = $score;
            $bestUrgency = $urgency;
        }
    }

    return [
        'category' => $bestCategory,
        'urgency' => $bestUrgency,
        'confidence' => 0.55,
        'source' => 'fallback'
    ];
}

function getUrgencyColor($level) {
    switch(strtolower($level)) {
        case 'critical':
            return 'bg-purple-100 text-purple-800 border-purple-200';
        case 'high':
            return 'bg-red-100 text-red-800 border-red-200';
        case 'medium':
            return 'bg-yellow-100 text-yellow-800 border-yellow-200';
        case 'low':
            return 'bg-green-100 text-green-800 border-green-200';
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
    }
}

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

/**
 * Get the academic year range for a given date.
 * Academic year starts on September 1st and ends on August 31st.
 *
 * @param string $dateStr
 * @return array
 */
function getAcademicYearRange($dateStr) {
    $date = new DateTime($dateStr);
    $year = (int)$date->format('Y');
    $month = (int)$date->format('m');
    
    if ($month >= 9) {
        $startYear = $year;
        $endYear = $year + 1;
    } else {
        $startYear = $year - 1;
        $endYear = $year;
    }
    
    return [
        'start' => new DateTime("$startYear-09-01 00:00:00"),
        'end' => new DateTime("$endYear-08-31 23:59:59"),
        'label' => "$startYear/" . ($startYear + 1)
    ];
}

/**
 * Get the handling office for a complaint based on its category and the student's department.
 *
 * @param string $category
 * @param string|null $studentDepartment
 * @return string
 */
function getHandlingOffice($category, $studentDepartment) {
    switch ($category) {
        case 'Finance':
            return 'Finance Office';
        case 'Academics and Research':
            return 'Office of ' . ($studentDepartment ?: 'Academic Affairs');
        case 'Hostel and Restaurant':
            return 'Dormitory & Cafeteria Management Office';
        case 'Facilities and Maintenance':
            return 'Facilities & Infrastructure Office';
        case 'ICT':
            return 'ICT Support Helpdesk';
        case 'Library':
            return 'Library Services Desk';
        default:
            return 'Dean of Students Office';
    }
}

/**
 * Route a complaint to the appropriate staff member based on category and department.
 *
 * @param PDO $pdo
 * @param int $studentId
 * @param string $category
 * @return int|null Assigned user ID (staff or admin)
 */
function determineAssignedStaff($pdo, $studentId, $category) {
    // Get student's department
    $stmt = $pdo->prepare("SELECT department FROM users WHERE id = ?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();
    $dept = $student ? $student['department'] : null;

    $assignedUserId = null;

    if ($category === 'Academics and Research') {
        if ($dept) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'staff' AND staff_role = 'hod' AND department = ? LIMIT 1");
            $stmt->execute([$dept]);
            $staff = $stmt->fetch();
            if ($staff) {
                $assignedUserId = $staff['id'];
            }
        }
    } else if ($category === 'Finance') {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'staff' AND staff_role = 'finance' LIMIT 1");
        $stmt->execute();
        $staff = $stmt->fetch();
        if ($staff) {
            $assignedUserId = $staff['id'];
        }
    } else if ($category === 'Library') {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'staff' AND staff_role = 'librarian' LIMIT 1");
        $stmt->execute();
        $staff = $stmt->fetch();
        if ($staff) {
            $assignedUserId = $staff['id'];
        }
    } else if ($category === 'ICT') {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'staff' AND staff_role = 'ict' LIMIT 1");
        $stmt->execute();
        $staff = $stmt->fetch();
        if ($staff) {
            $assignedUserId = $staff['id'];
        }
    } else if (in_array($category, ['Hostel and Restaurant', 'Facilities and Maintenance'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'staff' AND staff_role = 'facilities' LIMIT 1");
        $stmt->execute();
        $staff = $stmt->fetch();
        if ($staff) {
            $assignedUserId = $staff['id'];
        }
    }

    // Fallback: If no matching staff user found, assign to any admin
    if (!$assignedUserId) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
        $stmt->execute();
        $admin = $stmt->fetch();
        if ($admin) {
            $assignedUserId = $admin['id'];
        }
    }

    return $assignedUserId;
}
?>
