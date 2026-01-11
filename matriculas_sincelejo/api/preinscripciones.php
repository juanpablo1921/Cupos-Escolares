<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGetPreinscripciones();
            break;
        case 'POST':
            handleCreatePreinscripcion();
            break;
        case 'PUT':
            handleUpdatePreinscripcion();
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
} catch (Exception $e) {
    error_log("Error en API preinscripciones: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error interno del servidor. Por favor, intenta nuevamente.'], 500);
}

function handleGetPreinscripciones() {
    session_start();
    
    // Si no está autenticado, solo puede ver sus propias preinscripciones (por email)
    if (!isAuthenticated()) {
        if (isset($_GET['email'])) {
            $email = cleanInput($_GET['email']);
            $sql = "SELECT p.*, c.nombre as colegio_nombre 
                    FROM preinscripciones p 
                    JOIN colegios c ON p.colegio_id = c.id 
                    WHERE p.email_acudiente = ? 
                    ORDER BY p.fecha_solicitud DESC";
            $preinscripciones = getRows($sql, [$email]);
            jsonResponse(['success' => true, 'preinscripciones' => $preinscripciones]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Email requerido para consultar preinscripciones'], 400);
        }
    }
    
    // Para administradores autenticados
    $filtros = [];
    $params = [];
    
    if (isset($_GET['estado']) && !empty($_GET['estado'])) {
        $filtros[] = "p.estado = ?";
        $params[] = cleanInput($_GET['estado']);
    }
    
    if (isset($_GET['colegio_id']) && !empty($_GET['colegio_id'])) {
        $filtros[] = "p.colegio_id = ?";
        $params[] = (int)$_GET['colegio_id'];
    }
    
    if (isset($_GET['grado']) && !empty($_GET['grado'])) {
        $filtros[] = "p.grado = ?";
        $params[] = cleanInput($_GET['grado']);
    }
    
    $whereClause = !empty($filtros) ? "WHERE " . implode(" AND ", $filtros) : "";
    
    $sql = "SELECT p.*, c.nombre as colegio_nombre, c.tipo as colegio_tipo,
                   u.nombre as admin_revisor_nombre
            FROM preinscripciones p 
            JOIN colegios c ON p.colegio_id = c.id 
            LEFT JOIN usuarios u ON p.admin_revisor_id = u.id 
            $whereClause
            ORDER BY p.fecha_solicitud DESC";
    
    $preinscripciones = getRows($sql, $params);
    jsonResponse(['success' => true, 'preinscripciones' => $preinscripciones]);
}

function handleCreatePreinscripcion() {
    // Validar que sea una solicitud POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
    
    // Validar datos requeridos
    $required = [
        'nombre_estudiante', 'documento_estudiante', 'colegio_id', 'grado',
        'nombre_acudiente', 'telefono_acudiente', 'email_acudiente', 'direccion'
    ];
    
    $datos = [];
    foreach ($required as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            jsonResponse(['success' => false, 'message' => "El campo $field es requerido"], 400);
        }
        $datos[$field] = cleanInput($_POST[$field]);
    }
    
    // Validar email
    if (!isValidEmail($datos['email_acudiente'])) {
        jsonResponse(['success' => false, 'message' => 'Email inválido'], 400);
    }
    
    // Validar teléfono
    if (!isValidPhone($datos['telefono_acudiente'])) {
        jsonResponse(['success' => false, 'message' => 'Teléfono inválido'], 400);
    }
    
    // Validar grado
    $grados_validos = ['Transición','1','2','3','4','5','6','7','8','9','10','11'];
    if (!in_array($datos['grado'], $grados_validos)) {
        jsonResponse(['success' => false, 'message' => 'Grado inválido'], 400);
    }
    
    // Verificar que el colegio existe y las inscripciones están abiertas
    $colegio = getRow("SELECT id, nombre, fecha_inicio_inscripcion, fecha_fin_inscripcion, inscripciones_activas FROM colegios WHERE id = ? AND activo = 1", [$datos['colegio_id']]);
    if (!$colegio) {
        jsonResponse(['success' => false, 'message' => 'Colegio no encontrado'], 404);
    }
    
    // Verificar si las inscripciones están activas
    if (!$colegio['inscripciones_activas']) {
        jsonResponse(['success' => false, 'message' => 'Las inscripciones para este colegio están desactivadas'], 403);
    }
    
    // Verificar fechas de inscripción
    $hoy = date('Y-m-d');
    if ($colegio['fecha_inicio_inscripcion'] && $hoy < $colegio['fecha_inicio_inscripcion']) {
        $fechaInicio = date('d/m/Y', strtotime($colegio['fecha_inicio_inscripcion']));
        jsonResponse(['success' => false, 'message' => "Las inscripciones para {$colegio['nombre']} abrirán el {$fechaInicio}"], 403);
    }
    
    if ($colegio['fecha_fin_inscripcion'] && $hoy > $colegio['fecha_fin_inscripcion']) {
        $fechaFin = date('d/m/Y', strtotime($colegio['fecha_fin_inscripcion']));
        jsonResponse(['success' => false, 'message' => "Las inscripciones para {$colegio['nombre']} cerraron el {$fechaFin}"], 403);
    }
    
    // Verificar límite de preinscripciones por usuario (máximo 2 en 24 horas)
    $sql = "SELECT COUNT(*) as total FROM preinscripciones WHERE email_acudiente = ? AND fecha_solicitud >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $result = getRow($sql, [$datos['email_acudiente']]);
    $totalPreinscripciones = $result['total'];
    
    if ($totalPreinscripciones >= 2) {
        // Calcular cuándo se podrá hacer la próxima preinscripción
        $sqlNext = "SELECT fecha_solicitud FROM preinscripciones WHERE email_acudiente = ? ORDER BY fecha_solicitud DESC LIMIT 1";
        $lastPreinscripcion = getRow($sqlNext, [$datos['email_acudiente']]);
        
        if ($lastPreinscripcion) {
            $nextAvailable = date('Y-m-d H:i:s', strtotime($lastPreinscripcion['fecha_solicitud']) + 86400); // 24 horas
            $timeRemaining = strtotime($nextAvailable) - time();
            $hoursRemaining = floor($timeRemaining / 3600);
            $minutesRemaining = floor(($timeRemaining % 3600) / 60);
            
            $mensaje = "Has alcanzado el límite máximo de 2 preinscripciones en 24 horas. ";
            if ($timeRemaining > 0) {
                $mensaje .= "Podrás hacer una nueva preinscripción en {$hoursRemaining} horas y {$minutesRemaining} minutos.";
            } else {
                $mensaje .= "Ya puedes hacer una nueva preinscripción.";
            }
        } else {
            $mensaje = "Has alcanzado el límite máximo de 2 preinscripciones en 24 horas.";
        }
        
        jsonResponse(['success' => false, 'message' => $mensaje], 429);
    }
    
    // Verificar que no haya una preinscripción duplicada
    $existing = getRow("SELECT id FROM preinscripciones WHERE documento_estudiante = ? AND colegio_id = ? AND grado = ?", 
                      [$datos['documento_estudiante'], $datos['colegio_id'], $datos['grado']]);
    if ($existing) {
        jsonResponse(['success' => false, 'message' => 'Ya existe una preinscripción para este estudiante en este colegio y grado'], 409);
    }
    
    // Procesar documentos si se subieron
    $documentos = [];
    if (isset($_FILES['documentos']) && !empty($_FILES['documentos']['name'][0])) {
        $uploadedFiles = uploadFiles($_FILES['documentos'], 'uploads/');
        if (!empty($uploadedFiles)) {
            $documentos = $uploadedFiles;
        }
    }
    
    $datos['documentos'] = $documentos;
    $datos['observaciones'] = isset($_POST['observaciones']) ? cleanInput($_POST['observaciones']) : '';
    
    // Crear la preinscripción
    $preinscripcionId = crearPreinscripcion($datos);
    
    if ($preinscripcionId && $preinscripcionId > 0) {
        // Enviar email de confirmación (deshabilitado temporalmente para pruebas)
        try {
            $subject = "Confirmación de Preinscripción - Sistema de Matrículas Sincelejo";
            $message = "
            <html>
            <body>
                <h2>Confirmación de Preinscripción</h2>
                <p>Hola {$datos['nombre_acudiente']},</p>
            <p>Hemos recibido tu preinscripción exitosamente. Aquí están los detalles:</p>
            <ul>
                <li><strong>Estudiante:</strong> {$datos['nombre_estudiante']}</li>
                <li><strong>Documento:</strong> {$datos['documento_estudiante']}</li>
                <li><strong>Colegio:</strong> {$colegio['nombre']}</li>
                <li><strong>Grado:</strong> {$datos['grado']}</li>
                <li><strong>Número de solicitud:</strong> #{$preinscripcionId}</li>
            </ul>
            <p>Te contactaremos pronto para informarte sobre el estado de tu solicitud.</p>
            <p>Gracias por usar nuestro sistema.</p>
        </body>
        </html>
        ";
        
        $emailSent = sendEmail($datos['email_acudiente'], $subject, $message);
        
        if ($emailSent) {
            jsonResponse([
                'success' => true, 
                'message' => 'Preinscripción enviada exitosamente. Te hemos enviado un email de confirmación.',
                'id' => $preinscripcionId
            ]);
        } else {
            // Si el email falla, aún devolver éxito pero con mensaje diferente
            jsonResponse([
                'success' => true, 
                'message' => 'Preinscripción enviada exitosamente. (Email de confirmación no pudo ser enviado)',
                'id' => $preinscripcionId,
                'email_warning' => true
            ]);
        }
    } catch (Exception $e) {
        // Si hay error en el email, aún devolver éxito pero con advertencia
        error_log("Error enviando email de confirmación: " . $e->getMessage());
        jsonResponse([
            'success' => true, 
            'message' => 'Preinscripción enviada exitosamente. (Error en email de confirmación)',
            'id' => $preinscripcionId,
            'email_warning' => true
        ]);
    }
    } else {
        error_log("Error: crearPreinscripcion retornó: " . var_export($preinscripcionId, true));
        jsonResponse(['success' => false, 'message' => 'Error al crear la preinscripción. Por favor, verifica los datos e intenta nuevamente.'], 500);
    }
}

function handleUpdatePreinscripcion() {
    session_start();
    if (!isAuthenticated()) {
        jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        jsonResponse(['success' => false, 'message' => 'ID de la preinscripción es requerido'], 400);
    }
    
    $preinscripcionId = (int)$data['id'];
    
    // Verificar que la preinscripción existe
    $existing = getRow("SELECT * FROM preinscripciones WHERE id = ?", [$preinscripcionId]);
    if (!$existing) {
        jsonResponse(['success' => false, 'message' => 'Preinscripción no encontrada'], 404);
    }
    
    // Solo permitir actualizar el estado
    if (!isset($data['estado'])) {
        jsonResponse(['success' => false, 'message' => 'Estado es requerido'], 400);
    }
    
    $estado = cleanInput($data['estado']);
    if (!in_array($estado, ['pendiente', 'aprobada', 'rechazada'])) {
        jsonResponse(['success' => false, 'message' => 'Estado inválido'], 400);
    }
    
    $sql = "UPDATE preinscripciones SET estado = ?, fecha_revision = NOW(), admin_revisor_id = ? WHERE id = ?";
    $params = [$estado, $_SESSION['user_id'], $preinscripcionId];
    
    $result = executeQuery($sql, $params);
    
    if ($result) {
        // Enviar email de notificación
        $preinscripcion = getRow("SELECT p.*, c.nombre as colegio_nombre 
                                 FROM preinscripciones p 
                                 JOIN colegios c ON p.colegio_id = c.id 
                                 WHERE p.id = ?", [$preinscripcionId]);
        
        $subject = "Actualización de Preinscripción - Sistema de Matrículas Sincelejo";
        $message = "
        <html>
        <body>
            <h2>Actualización de Preinscripción</h2>
            <p>Hola {$preinscripcion['nombre_acudiente']},</p>
            <p>Tu preinscripción ha sido actualizada:</p>
            <ul>
                <li><strong>Estudiante:</strong> {$preinscripcion['nombre_estudiante']}</li>
                <li><strong>Colegio:</strong> {$preinscripcion['colegio_nombre']}</li>
                <li><strong>Grado:</strong> {$preinscripcion['grado']}</li>
                <li><strong>Nuevo estado:</strong> " . ucfirst($estado) . "</li>
            </ul>
            " . ($estado === 'aprobada' ? "<p>¡Felicidades! Tu preinscripción ha sido aprobada. Te contactaremos para los siguientes pasos.</p>" : "") . "
            " . ($estado === 'rechazada' ? "<p>Tu preinscripción no pudo ser aprobada. Te contactaremos para más información.</p>" : "") . "
            <p>Gracias por tu paciencia.</p>
        </body>
        </html>
        ";
        
        sendEmail($preinscripcion['email_acudiente'], $subject, $message);
        
        jsonResponse(['success' => true, 'message' => 'Preinscripción actualizada exitosamente']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al actualizar la preinscripción'], 500);
    }
}

// Función para obtener estadísticas de preinscripciones
function getPreinscripcionesStats() {
    $sql = "SELECT 
                COUNT(*) as total_preinscripciones,
                COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
                COUNT(CASE WHEN estado = 'aprobada' THEN 1 END) as aprobadas,
                COUNT(CASE WHEN estado = 'rechazada' THEN 1 END) as rechazadas
            FROM preinscripciones";
    
    return getRow($sql);
}

// Función para obtener preinscripciones por colegio
function getPreinscripcionesPorColegio() {
    $sql = "SELECT 
                c.nombre as colegio_nombre,
                COUNT(p.id) as total_preinscripciones,
                COUNT(CASE WHEN p.estado = 'pendiente' THEN 1 END) as pendientes,
                COUNT(CASE WHEN p.estado = 'aprobada' THEN 1 END) as aprobadas,
                COUNT(CASE WHEN p.estado = 'rechazada' THEN 1 END) as rechazadas
            FROM colegios c 
            LEFT JOIN preinscripciones p ON c.id = p.colegio_id 
            WHERE c.activo = 1
            GROUP BY c.id, c.nombre
            ORDER BY total_preinscripciones DESC";
    
    return getRows($sql);
}

// Función para obtener preinscripciones por grado
function getPreinscripcionesPorGrado() {
    $sql = "SELECT 
                grado,
                COUNT(*) as total_preinscripciones,
                COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
                COUNT(CASE WHEN estado = 'aprobada' THEN 1 END) as aprobadas,
                COUNT(CASE WHEN estado = 'rechazada' THEN 1 END) as rechazadas
            FROM preinscripciones 
            GROUP BY grado
            ORDER BY grado";
    
    return getRows($sql);
}
?> 