<?php
// api/enroll_student.php
// Saves a new student with their fingerprint_id into the database.
// Called by enroll.php after ZKTeco capture.
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

// Required fields
$student_id     = isset($input['student_id'])     ? sanitize($input['student_id'])     : '';
$name           = isset($input['name'])           ? sanitize($input['name'])           : '';
$course         = isset($input['course'])         ? sanitize($input['course'])         : '';
$year_level     = isset($input['year_level'])     ? (int)$input['year_level']          : 1;
$fingerprint_id = isset($input['fingerprint_id']) ? sanitize($input['fingerprint_id']) : '';

// Optional
$email          = isset($input['email'])  ? sanitize($input['email'])  : null;
$template_raw   = isset($input['template_raw']) ? $input['template_raw'] : null;

if (empty($student_id) || empty($name) || empty($course) || empty($fingerprint_id)) {
    jsonResponse(['success' => false, 'error' => 'student_id, name, course, and fingerprint_id are required.'], 400);
}

if ($year_level < 1 || $year_level > 6) {
    jsonResponse(['success' => false, 'error' => 'Invalid year level.'], 400);
}

if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'error' => 'Invalid email address.'], 400);
}

$db = getDB();

// Check if student_id already exists
$stmtCheck = $db->prepare('SELECT student_id FROM students WHERE student_id = :sid LIMIT 1');
$stmtCheck->execute([':sid' => $student_id]);
if ($stmtCheck->fetch()) {
    // Update existing student's fingerprint
    $stmtUpdate = $db->prepare(
        'UPDATE students SET fingerprint_id = :fp, name = :name, course = :course,
         year_level = :yr, email = :email
         WHERE student_id = :sid'
    );
    $stmtUpdate->execute([
        ':fp'    => $fingerprint_id,
        ':name'  => $name,
        ':course'=> $course,
        ':yr'    => $year_level,
        ':email' => $email ?: null,
        ':sid'   => $student_id,
    ]);
    jsonResponse([
        'success'    => true,
        'action'     => 'updated',
        'student_id' => $student_id,
        'message'    => 'Student fingerprint updated successfully.',
    ]);
}

// Check fingerprint_id uniqueness
$stmtFP = $db->prepare('SELECT student_id FROM students WHERE fingerprint_id = :fp LIMIT 1');
$stmtFP->execute([':fp' => $fingerprint_id]);
if ($stmtFP->fetch()) {
    jsonResponse(['success' => false, 'error' => 'This fingerprint is already registered to another student.'], 409);
}

// Insert new student
$stmtInsert = $db->prepare(
    'INSERT INTO students (student_id, name, course, year_level, fingerprint_id, email)
     VALUES (:sid, :name, :course, :yr, :fp, :email)'
);
$stmtInsert->execute([
    ':sid'   => $student_id,
    ':name'  => $name,
    ':course'=> $course,
    ':yr'    => $year_level,
    ':fp'    => $fingerprint_id,
    ':email' => $email ?: null,
]);

// Optionally store raw template for future 1:N matching
if (!empty($template_raw)) {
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
    'success'    => true,
    'action'     => 'created',
    'student_id' => $student_id,
    'message'    => 'Student enrolled successfully.',
]);
