<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
}

try {
    $stats = getDashboardStats();
    jsonResponse(['success' => true, 'stats' => $stats]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error interno: ' . $e->getMessage()], 500);
}
?> 