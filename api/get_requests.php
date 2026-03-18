<?php
// api/get_requests.php
// Returns all requests (with student info), optionally filtered
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$db = getDB();

$where  = [];
$params = [];

// Optional filters via GET
$status     = isset($_GET['status'])     ? sanitize($_GET['status'])     : '';
$department = isset($_GET['department']) ? sanitize($_GET['department']) : '';
$date       = isset($_GET['date'])       ? sanitize($_GET['date'])       : '';

if (!empty($status)) {
    $allowed = ['Pending', 'Processing', 'Completed', 'Cancelled'];
    if (in_array($status, $allowed, true)) {
        $where[]  = 'r.status = :status';
        $params[':status'] = $status;
    }
}

if (!empty($department)) {
    $allowed = ['Registrar', 'Cashier'];
    if (in_array($department, $allowed, true)) {
        $where[]  = 'r.department = :department';
        $params[':department'] = $department;
    }
}

if (!empty($date)) {
    $where[]  = 'DATE(r.created_at) = :date';
    $params[':date'] = $date;
} else {
    // Default: today only
    $where[]  = 'DATE(r.created_at) = CURDATE()';
}

$whereSQL = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT r.id, r.student_id, s.name AS student_name, s.course, s.year_level,
               r.service_type, r.department, r.queue_number, r.status,
               r.created_at, r.updated_at
        FROM requests r
        JOIN students s ON s.student_id = r.student_id
        {$whereSQL}
        ORDER BY r.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Stats summary
$stmtStats = $db->prepare(
    "SELECT status, COUNT(*) AS total
     FROM requests
     WHERE DATE(created_at) = CURDATE()
     GROUP BY status"
);
$stmtStats->execute();
$stats = [];
foreach ($stmtStats->fetchAll() as $row) {
    $stats[$row['status']] = (int)$row['total'];
}

jsonResponse([
    'success'  => true,
    'requests' => $requests,
    'stats'    => $stats,
    'count'    => count($requests),
]);
