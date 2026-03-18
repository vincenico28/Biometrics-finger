<?php
// api/create_request.php
// Creates a new service request and generates a queue number
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$student_id   = isset($input['student_id'])   ? sanitize($input['student_id'])   : '';
$service_type = isset($input['service_type']) ? sanitize($input['service_type']) : '';
$department   = isset($input['department'])   ? sanitize($input['department'])   : '';

// Validate
if (empty($student_id) || empty($service_type) || empty($department)) {
    jsonResponse(['success' => false, 'error' => 'student_id, service_type, and department are required.'], 400);
}

$allowed_departments = ['Registrar', 'Cashier'];
if (!in_array($department, $allowed_departments, true)) {
    jsonResponse(['success' => false, 'error' => 'Invalid department.'], 400);
}

$allowed_services = [
    'Request Transcript',
    'Enrollment Verification',
    'Payment Inquiry',
    'Document Request',
    'Good Moral Certificate',
];
if (!in_array($service_type, $allowed_services, true)) {
    jsonResponse(['success' => false, 'error' => 'Invalid service type.'], 400);
}

$db = getDB();

// Verify student exists
$stmtCheck = $db->prepare('SELECT student_id FROM students WHERE student_id = :sid LIMIT 1');
$stmtCheck->execute([':sid' => $student_id]);
if (!$stmtCheck->fetch()) {
    jsonResponse(['success' => false, 'error' => 'Student not found.'], 404);
}

// ── Generate queue number (atomic per-department, per-day counter) ──────────
$today = date('Y-m-d');
$prefix = ($department === 'Registrar') ? 'R' : 'C';

// Upsert counter row and get incremented value
$db->beginTransaction();
try {
    $stmtUpsert = $db->prepare(
        'INSERT INTO queue_counters (department, counter_date, last_number)
         VALUES (:dept, :date, 1)
         ON DUPLICATE KEY UPDATE last_number = last_number + 1'
    );
    $stmtUpsert->execute([':dept' => $department, ':date' => $today]);

    $stmtGet = $db->prepare(
        'SELECT last_number FROM queue_counters
         WHERE department = :dept AND counter_date = :date'
    );
    $stmtGet->execute([':dept' => $department, ':date' => $today]);
    $row = $stmtGet->fetch();
    $number = (int)$row['last_number'];

    $queue_number = $prefix . '-' . str_pad($number, 3, '0', STR_PAD_LEFT);

    $stmtInsert = $db->prepare(
        'INSERT INTO requests (student_id, service_type, department, queue_number, status)
         VALUES (:sid, :stype, :dept, :qnum, :status)'
    );
    $stmtInsert->execute([
        ':sid'    => $student_id,
        ':stype'  => $service_type,
        ':dept'   => $department,
        ':qnum'   => $queue_number,
        ':status' => 'Pending',
    ]);

    $request_id = $db->lastInsertId();
    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(['success' => false, 'error' => 'Failed to create request. Please try again.'], 500);
}

jsonResponse([
    'success'      => true,
    'queue_number' => $queue_number,
    'request_id'   => (int)$request_id,
    'department'   => $department,
    'service_type' => $service_type,
    'student_id'   => $student_id,
]);
