<?php
// api/update_status.php
// Updates the status of a request
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$id     = isset($input['id'])     ? (int)$input['id']          : 0;
$status = isset($input['status']) ? sanitize($input['status'])  : '';

if ($id <= 0 || empty($status)) {
    jsonResponse(['success' => false, 'error' => 'id and status are required.'], 400);
}

$allowed = ['Pending', 'Processing', 'Completed', 'Cancelled'];
if (!in_array($status, $allowed, true)) {
    jsonResponse(['success' => false, 'error' => 'Invalid status value.'], 400);
}

$db = getDB();

$stmt = $db->prepare('UPDATE requests SET status = :status WHERE id = :id');
$stmt->execute([':status' => $status, ':id' => $id]);

if ($stmt->rowCount() === 0) {
    jsonResponse(['success' => false, 'error' => 'Request not found or status unchanged.'], 404);
}

// Return updated request
$stmtGet = $db->prepare(
    'SELECT r.*, s.name AS student_name
     FROM requests r
     JOIN students s ON s.student_id = r.student_id
     WHERE r.id = :id'
);
$stmtGet->execute([':id' => $id]);
$request = $stmtGet->fetch();

jsonResponse(['success' => true, 'request' => $request]);
