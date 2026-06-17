<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

$query = $_GET['q'] ?? '';

if (strlen(trim($query)) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $currentUserId = $_SESSION['user_id'] ?? 0;
    $currentUserRole = $_SESSION['role'] ?? 'guest';
    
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

    $sql .= " ORDER BY c.created_at DESC LIMIT 5";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, "%$query%", PDO::PARAM_STR);
    $stmt->bindValue(2, "%$query%", PDO::PARAM_STR);
    if ($currentUserRole !== 'admin' && $currentUserRole !== 'moderator') {
        $stmt->bindValue(3, (int)$currentUserId, PDO::PARAM_INT);
    }
    $stmt->execute();
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format text to not show entire complaints
    foreach ($results as &$row) {
        $text = htmlspecialchars($row['complaint_text']);
        $row['preview'] = strlen($text) > 60 ? substr($text, 0, 60) . '...' : $text;
        if ($row['is_anonymous']) {
            $row['full_name'] = 'Anonymous Student';
        }
    }
    
    echo json_encode($results);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
