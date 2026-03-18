<?php
// api/get_all_templates.php
// Returns all registered fingerprint templates for 1:N verification
require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
}

try {
    $db = getDB();
    // Fetch all records from fingerprint_templates
    // We only need fingerprint_id and template_raw for matching
    $stmt = $db->query('SELECT fingerprint_id, template_raw FROM fingerprint_templates');
    $templates = $stmt->fetchAll();
    
    jsonResponse([
        'success' => true,
        'templates' => $templates
    ]);
} catch (Exception $e) {
    // Table might not exist yet if no one enrolled, return empty
    jsonResponse([
        'success' => true,
        'templates' => []
    ]);
}
