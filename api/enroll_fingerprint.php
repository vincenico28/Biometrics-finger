<?php
// api/enroll_fingerprint.php
// Saves or updates a student's fingerprint_id and optional template_raw
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$student_id    = isset($input['student_id'])    ? sanitize($input['student_id'])    : '';
$fingerprint_id = isset($input['fingerprint_id']) ? sanitize($input['fingerprint_id']) : '';
$template_raw  = isset($input['template_raw'])  ? $input['template_raw']            : null;

if (empty($student_id) || empty($fingerprint_id)) {
    jsonResponse(['success' => false, 'error' => 'student_id and fingerprint_id are required.'], 400);
}

$db = getDB();

// Check student exists
$stmt = $db->prepare('SELECT student_id, name FROM students WHERE student_id = :sid LIMIT 1');
$stmt->execute([':sid' => $student_id]);
$student = $stmt->fetch();

if (!$student) {
    jsonResponse(['success' => false, 'error' => 'Student not found.'], 404);
}

// Check if fingerprint_id already used by a DIFFERENT student
$stmtConflict = $db->prepare(
    'SELECT student_id FROM students WHERE fingerprint_id = :fp AND student_id != :sid LIMIT 1'
);
$stmtConflict->execute([':fp' => $fingerprint_id, ':sid' => $student_id]);
if ($stmtConflict->fetch()) {
    jsonResponse(['success' => false, 'error' => 'This fingerprint is already registered to another student.'], 409);
}

// Update the student's fingerprint_id (and optionally template_raw in a separate table)
$stmtUpdate = $db->prepare(
    'UPDATE students SET fingerprint_id = :fp WHERE student_id = :sid'
);
$stmtUpdate->execute([':fp' => $fingerprint_id, ':sid' => $student_id]);

// Optionally store raw template for future 1:N matching
if ($template_raw) {
    // Create table if not exists (migration-safe)
    $db->exec("
        CREATE TABLE IF NOT EXISTS fingerprint_templates (
            id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            student_id      VARCHAR(20) NOT NULL UNIQUE,
            fingerprint_id  VARCHAR(64) NOT NULL,
            template_raw    MEDIUMTEXT NOT NULL,
            enrolled_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_fp_tpl FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $stmtTpl = $db->prepare(
        'INSERT INTO fingerprint_templates (student_id, fingerprint_id, template_raw)
         VALUES (:sid, :fp, :tpl)
         ON DUPLICATE KEY UPDATE fingerprint_id = :fp2, template_raw = :tpl2, enrolled_at = NOW()'
    );
    $stmtTpl->execute([
        ':sid'  => $student_id,
        ':fp'   => $fingerprint_id,
        ':tpl'  => $template_raw,
        ':fp2'  => $fingerprint_id,
        ':tpl2' => $template_raw,
    ]);
}

jsonResponse([
    'success'        => true,
    'message'        => "Fingerprint enrolled for {$student['name']}.",
    'student_id'     => $student_id,
    'fingerprint_id' => $fingerprint_id,
]);
