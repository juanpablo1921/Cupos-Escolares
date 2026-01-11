<?php
require_once __DIR__ . '/../config/database.php';

// Cargar PHPMailer si está disponible
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Función para limpiar y validar datos de entrada
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para generar hash de contraseña
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Función para verificar contraseña
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Función para generar token JWT simple
function generateToken($userId, $username, $role) {
    $payload = [
        'user_id' => $userId,
        'username' => $username,
        'role' => $role,
        'exp' => time() + (24 * 60 * 60) // 24 horas
    ];
    return base64_encode(json_encode($payload));
}

// Función para verificar token
function verifyToken($token) {
    try {
        $payload = json_decode(base64_decode($token), true);
        if ($payload && $payload['exp'] > time()) {
            return $payload;
        }
        return false;
    } catch (Exception $e) {
        return false;
    }
}

// Función para obtener colegios con filtros
function getColegios($filtros = []) {
    $sql = "SELECT c.*, 
            c.valor_matricula,
            c.costo_mensual,
            c.fecha_inicio_inscripcion,
            c.fecha_fin_inscripcion,
            c.inscripciones_activas,
            (SELECT AVG(calificacion) FROM calificaciones WHERE colegio_id = c.id) as promedio_calificacion,
            (SELECT COUNT(*) FROM calificaciones WHERE colegio_id = c.id) as total_calificaciones,
            CASE 
                WHEN c.inscripciones_activas = 0 THEN 'cerradas'
                WHEN c.fecha_inicio_inscripcion IS NULL OR c.fecha_fin_inscripcion IS NULL THEN 'sin_fechas'
                WHEN CURDATE() < c.fecha_inicio_inscripcion THEN 'pronto'
                WHEN CURDATE() BETWEEN c.fecha_inicio_inscripcion AND c.fecha_fin_inscripcion THEN 'abiertas'
                WHEN CURDATE() > c.fecha_fin_inscripcion THEN 'cerradas'
                ELSE 'sin_fechas'
            END as estado_inscripcion
            FROM colegios c WHERE c.activo = 1";
    
    $params = [];
    
    if (!empty($filtros['tipo'])) {
        $sql .= " AND c.tipo = ?";
        $params[] = $filtros['tipo'];
    }
    
    if (!empty($filtros['jornada'])) {
        $sql .= " AND c.jornada = ?";
        $params[] = $filtros['jornada'];
    }
    
    if (!empty($filtros['zona'])) {
        $sql .= " AND c.zona = ?";
        $params[] = $filtros['zona'];
    }
    
    if (!empty($filtros['buscar'])) {
        $sql .= " AND c.nombre LIKE ?";
        $params[] = '%' . $filtros['buscar'] . '%';
    }
    
    // Filtrar por estado de inscripciones
    if (isset($filtros['estado_inscripcion'])) {
        switch ($filtros['estado_inscripcion']) {
            case 'abiertas':
                $sql .= " AND c.inscripciones_activas = 1 AND c.fecha_inicio_inscripcion IS NOT NULL AND c.fecha_fin_inscripcion IS NOT NULL AND CURDATE() BETWEEN c.fecha_inicio_inscripcion AND c.fecha_fin_inscripcion";
                break;
            case 'cerradas':
                $sql .= " AND (c.inscripciones_activas = 0 OR (c.fecha_fin_inscripcion IS NOT NULL AND CURDATE() > c.fecha_fin_inscripcion))";
                break;
            case 'pronto':
                $sql .= " AND c.fecha_inicio_inscripcion IS NOT NULL AND CURDATE() < c.fecha_inicio_inscripcion";
                break;
        }
    }
    
    // Si el filtro 'todos' está presente, no filtrar por destacado
    if (!(isset($filtros['todos']) && $filtros['todos'])) {
        // Filtro para colegios destacados (solo para página principal)
        if (isset($filtros['destacado']) && $filtros['destacado']) {
            $sql .= " AND c.destacado = 1";
        }
    }
    
    $sql .= " ORDER BY c.destacado DESC, c.nombre ASC";
    
    return getRows($sql, $params);
}

// Función para obtener cupos de un colegio
function getCuposColegio($colegioId, $grado = null, $etapa = null) {
    $sql = "SELECT * FROM cupos WHERE colegio_id = ?";
    $params = [$colegioId];
    
    if ($grado) {
        $sql .= " AND grado = ?";
        $params[] = $grado;
    }
    if ($etapa) {
        $sql .= " AND etapa = ?";
        $params[] = $etapa;
    }
    
    return getRows($sql, $params);
}

// Función para actualizar cupos
function actualizarCupos($colegioId, $grado, $disponibles, $ocupados, $total) {
    $sql = "INSERT INTO cupos (colegio_id, grado, cupos_disponibles, cupos_ocupados, cupos_total) 
            VALUES (?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            cupos_disponibles = VALUES(cupos_disponibles),
            cupos_ocupados = VALUES(cupos_ocupados),
            cupos_total = VALUES(cupos_total)";
    
    return executeQuery($sql, [$colegioId, $grado, $disponibles, $ocupados, $total]);
}

// Función para crear preinscripción
function crearPreinscripcion($datos) {
    try {
        // Verificar si el campo mensaje_aprobacion existe
        $checkField = "SHOW COLUMNS FROM preinscripciones LIKE 'mensaje_aprobacion'";
        $fieldExists = getRow($checkField);
        
        if ($fieldExists) {
            // Campo existe, usar SQL completo
            $sql = "INSERT INTO preinscripciones (
                nombre_estudiante, documento_estudiante, colegio_id, grado,
                nombre_acudiente, telefono_acudiente, email_acudiente, direccion,
                documentos, observaciones, mensaje_aprobacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $datos['nombre_estudiante'],
                $datos['documento_estudiante'],
                $datos['colegio_id'],
                $datos['grado'],
                $datos['nombre_acudiente'],
                $datos['telefono_acudiente'],
                $datos['email_acudiente'],
                $datos['direccion'],
                json_encode($datos['documentos']),
                $datos['observaciones'] ?? '',
                null // mensaje_aprobacion
            ];
        } else {
            // Campo no existe, usar SQL sin mensaje_aprobacion
            $sql = "INSERT INTO preinscripciones (
                nombre_estudiante, documento_estudiante, colegio_id, grado,
                nombre_acudiente, telefono_acudiente, email_acudiente, direccion,
                documentos, observaciones
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $datos['nombre_estudiante'],
                $datos['documento_estudiante'],
                $datos['colegio_id'],
                $datos['grado'],
                $datos['nombre_acudiente'],
                $datos['telefono_acudiente'],
                $datos['email_acudiente'],
                $datos['direccion'],
                json_encode($datos['documentos']),
                $datos['observaciones'] ?? ''
            ];
        }
        
        $result = insertAndGetId($sql, $params);
        
        if ($result && $result > 0) {
            error_log("Preinscripción creada exitosamente con ID: " . $result);
            return $result;
        } else {
            error_log("Error: insertAndGetId retornó: " . var_export($result, true));
            return false;
        }
    } catch (Exception $e) {
        error_log("Error en crearPreinscripcion: " . $e->getMessage());
        return false;
    }
}

// Función para subir archivos
function uploadFiles($files, $directory = 'uploads/') {
    error_log("FILES: " . print_r($files, true));
    $uploadedFiles = [];
    
    // Asegurar que el directorio sea relativo al directorio raíz del proyecto
    if (strpos($directory, '/') !== 0) {
        $directory = __DIR__ . '/../' . $directory;
    }
    
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
    
    foreach ($files['tmp_name'] as $key => $tmp_name) {
        $fileName = $files['name'][$key];
        $fileSize = $files['size'][$key];
        $fileType = $files['type'][$key];
        
        // Validar tipo de archivo
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($fileType, $allowedTypes)) {
            continue;
        }
        
        // Validar tamaño (5MB máximo)
        if ($fileSize > 5 * 1024 * 1024) {
            continue;
        }
        
        // Generar nombre único y forzar extensión correcta
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        if ($fileType === 'application/pdf') {
            $extension = 'pdf';
        } elseif ($fileType === 'image/jpeg' || $fileType === 'image/jpg') {
            $extension = 'jpg';
        } elseif ($fileType === 'image/png') {
            $extension = 'png';
        }
        $newFileName = uniqid() . '_' . time() . '.' . $extension;
        $filePath = $directory . $newFileName;
        
        if (move_uploaded_file($tmp_name, $filePath)) {
            // Guardar solo la ruta relativa para la base de datos
            $relativePath = 'uploads/' . $newFileName;
            $uploadedFiles[] = $relativePath;
        } else {
            error_log("Fallo al mover el archivo: $tmp_name a $filePath");
        }
    }
    
    return $uploadedFiles;
}

// Función para enviar email
function sendEmail($to, $subject, $message) {
    // Verificar si existe configuración SMTP
    $smtpConfigFile = __DIR__ . '/../config/smtp.php';
    
    if (file_exists($smtpConfigFile)) {
        $smtpConfig = include $smtpConfigFile;
        
        // Verificar si la configuración está completa
        if (!empty($smtpConfig['username']) && $smtpConfig['username'] !== 'tu-email@gmail.com') {
            // Usar PHPMailer con SMTP
            return sendEmailWithSMTP($to, $subject, $message, $smtpConfig);
        }
    }
    
    // En desarrollo local, mostrar el enlace en pantalla en lugar de enviar email
    if ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false) {
        // Extraer el enlace del mensaje HTML
        preg_match('/href=[\'"]([^\'"]+)[\'"]/', $message, $matches);
        if (isset($matches[1])) {
            $resetLink = $matches[1];
            // Guardar el enlace en sesión para mostrarlo
            $_SESSION['password_reset_link'] = [
                'email' => $to,
                'link' => $resetLink,
                'subject' => $subject
            ];
            return true;
        }
    }
    
    // Fallback: usar la función mail() normal
    $headers = "From: Sistema de Matrículas <noreply@matriculas-sincelejo.com>\r\n";
    $headers .= "Reply-To: noreply@matriculas-sincelejo.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// Función para enviar email con SMTP usando PHPMailer
function sendEmailWithSMTP($to, $subject, $message, $smtpConfig) {
    try {
        // Verificar si PHPMailer está disponible
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            // Si no está PHPMailer, usar mail() normal
            $headers = "From: {$smtpConfig['from_name']} <{$smtpConfig['from_email']}>\r\n";
            $headers .= "Reply-To: {$smtpConfig['from_email']}\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            
            return mail($to, $subject, $message, $headers);
        }
        
        // Usar PHPMailer
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Configuración del servidor
        $mail->isSMTP();
        $mail->Host = $smtpConfig['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtpConfig['username'];
        $mail->Password = $smtpConfig['password'];
        $mail->SMTPSecure = $smtpConfig['encryption'];
        $mail->Port = $smtpConfig['port'];
        
        // Configuración del remitente
        $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name']);
        $mail->addReplyTo($smtpConfig['from_email'], $smtpConfig['from_name']);
        
        // Configuración del destinatario
        $mail->addAddress($to);
        
        // Contenido
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->CharSet = 'UTF-8';
        
        return $mail->send();
        
    } catch (Exception $e) {
        error_log("Error enviando email SMTP: " . $e->getMessage());
        return false;
    }
}

// Función para generar respuesta JSON
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Función para validar email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Función para validar teléfono
function isValidPhone($phone) {
    return preg_match('/^[0-9+\-\s\(\)]{7,15}$/', $phone);
}

// Función para obtener estadísticas del dashboard
function getDashboardStats() {
    $stats = [];
    $userRole = $_SESSION['user_role'] ?? '';
    $colegioId = $_SESSION['colegio_id'] ?? null;

    if ($userRole === 'admin_colegio' && $colegioId) {
        // Solo estadísticas de su colegio
        // Colegio
        $stats['total_colegios'] = 1;
        // Preinscripciones de su colegio
        $sql = "SELECT COUNT(*) as total FROM preinscripciones WHERE colegio_id = ?";
        $result = getRow($sql, [$colegioId]);
        $stats['total_preinscripciones'] = $result['total'];
        // Preinscripciones pendientes de su colegio
        $sql = "SELECT COUNT(*) as total FROM preinscripciones WHERE colegio_id = ? AND estado = 'pendiente'";
        $result = getRow($sql, [$colegioId]);
        $stats['preinscripciones_pendientes'] = $result['total'];
        // Cupos disponibles de su colegio
        $sql = "SELECT SUM(cupos_disponibles) as total FROM cupos WHERE colegio_id = ?";
        $result = getRow($sql, [$colegioId]);
        $stats['cupos_disponibles'] = $result['total'] ?? 0;
    } else {
        // Estadísticas globales
        $sql = "SELECT COUNT(*) as total FROM colegios WHERE activo = 1";
        $result = getRow($sql);
        $stats['total_colegios'] = $result['total'];
        $sql = "SELECT COUNT(*) as total FROM preinscripciones";
        $result = getRow($sql);
        $stats['total_preinscripciones'] = $result['total'];
        $sql = "SELECT COUNT(*) as total FROM preinscripciones WHERE estado = 'pendiente'";
        $result = getRow($sql);
        $stats['preinscripciones_pendientes'] = $result['total'];
        $sql = "SELECT SUM(cupos_disponibles) as total FROM cupos";
        $result = getRow($sql);
        $stats['cupos_disponibles'] = $result['total'] ?? 0;
    }
    return $stats;
}

// Función para el chatbot
function getChatbotResponse($message) {
    $message = strtolower(trim($message));
    
    // Obtener información de contacto desde la base de datos
    $contactInfo = getContactInfo();
    
    $responses = [
        'hola' => '¡Hola! Soy tu asistente virtual. ¿En qué puedo ayudarte con el proceso de matrícula?',
        'cupos' => 'Para consultar cupos disponibles, ve a la sección "Cupos" y selecciona el colegio y grado que te interesa.',
        'preinscripcion' => 'Para realizar una preinscripción, ve a la sección "Preinscripción" y llena el formulario con los datos del estudiante.',
        'documentos' => 'Los documentos necesarios incluyen: carné de vacunas, certificados académicos, documento de identidad del estudiante y acudiente.',
        'colegios' => 'Puedes explorar todos los colegios en la sección "Colegios" y usar los filtros para encontrar el que mejor se adapte a tus necesidades.',
        'contacto' => $contactInfo,
        'horarios' => 'Los horarios de atención son de lunes a viernes de 8:00 AM a 5:00 PM.',
        'gratis' => 'Sí, el servicio es completamente gratuito para todos los usuarios.',
        'ayuda' => 'Te puedo ayudar con: consulta de cupos, preinscripción, información de colegios, documentos requeridos y más.',
        'default' => 'No entiendo tu pregunta. ¿Podrías reformularla? También puedes preguntarme sobre cupos, preinscripción, colegios o documentos.'
    ];
    
    foreach ($responses as $keyword => $response) {
        if ($keyword === 'default') continue;
        if (strpos($message, $keyword) !== false) {
            return $response;
        }
    }
    
    return $responses['default'];
}

// Función para obtener información de contacto actualizada
function getContactInfo() {
    // Intentar obtener desde la base de datos primero
    $sql = "SELECT valor FROM configuracion WHERE clave = 'contacto_chatbot'";
    $result = getRow($sql);
    
    if ($result && !empty($result['valor'])) {
        return $result['valor'];
    }
    
    // Si no existe en la base de datos, usar valor por defecto
    $defaultContact = 'Para más información puedes contactarnos al teléfono (605) 123-4567 o al correo info@matriculas-sincelejo.com';
    
    // Guardar en la base de datos para futuras consultas
    $sql = "INSERT INTO configuracion (clave, valor, descripcion) VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE valor = VALUES(valor)";
    executeQuery($sql, ['contacto_chatbot', $defaultContact, 'Información de contacto para el chatbot']);
    
    return $defaultContact;
}

// Función para verificar si el usuario está autenticado
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

// Función para verificar rol de usuario
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Función para redirigir
function redirect($url) {
    header("Location: $url");
    exit;
}

// Función para mostrar mensajes de error/éxito
function showMessage($message, $type = 'info') {
    $_SESSION['message'] = [
        'text' => $message,
        'type' => $type
    ];
}

// Función para obtener mensaje y limpiarlo
function getMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
        return $message;
    }
    return null;
}
?> 