<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['message']) || empty($data['message'])) {
        jsonResponse(['success' => false, 'message' => 'Mensaje requerido'], 400);
    }
    
    $message = cleanInput($data['message']);
    $response = getChatbotResponse($message);
    
    jsonResponse(['success' => true, 'response' => $response]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error interno: ' . $e->getMessage()], 500);
}
?> 