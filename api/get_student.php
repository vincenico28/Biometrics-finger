<?php
// api/get_student.php
// Returns student data matched by fingerprint_id
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$fingerprint_id = isset($input['fingerprint_id']) ? sanitize($input['fingerprint_id']) : '';

if (empty($fingerprint_id)) {
    jsonResponse(['success' => false, 'error' => 'fingerprint_id is required.'], 400);
}

$db = getDB();
$stmt = $db->prepare(
    'SELECT student_id, name, course, year_level, fingerprint_id, face_id, email
     FROM students
     WHERE fingerprint_id = :fp
     LIMIT 1'
);
$stmt->execute([':fp' => $fingerprint_id]);
$student = $stmt->fetch();

if (!$student) {
    jsonResponse(['success' => false, 'error' => 'Student not found. Fingerprint not recognized.'], 404);
}

jsonResponse(['success' => true, 'student' => $student]);
