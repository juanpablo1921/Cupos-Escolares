<?php
/**
 * SCRIPT PARA INSERTAR DATOS DE EJEMPLO
 * Sistema de Matrículas Sincelejo
 * 
 * Este script inserta datos de ejemplo para probar el sistema
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "📊 INSERTANDO DATOS DE EJEMPLO\n";
echo "==============================\n\n";

// Función para mostrar progreso
function mostrarProgreso($mensaje, $tipo = 'info') {
    $iconos = [
        'info' => 'ℹ️',
        'success' => '✅',
        'error' => '❌',
        'warning' => '⚠️'
    ];
    echo $iconos[$tipo] . " " . $mensaje . "\n";
}

try {
    // Verificar conexión
    $pdo = getConnection();
    if (!$pdo) {
        mostrarProgreso("Error: No se pudo conectar a la base de datos", 'error');
        exit(1);
    }

    // Verificar si ya existen datos
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM colegios");
    $colegiosExistentes = $stmt->fetch()['count'];

    if ($colegiosExistentes > 0) {
        mostrarProgreso("Ya existen datos en la base de datos. ¿Desea continuar? (y/n): ", 'warning');
        // En un entorno web, podrías usar $_GET o $_POST para esta confirmación
        // Por ahora, asumimos que queremos continuar
    }

    // 1. Insertar usuarios administradores adicionales
    mostrarProgreso("Insertando usuarios administradores...", 'info');
    
    $usuariosAdmin = [
        [
            'username' => 'admin_colegio1',
            'password' => hashPassword('admin123'),
            'email' => 'admin@colegio1.edu.co',
            'nombre' => 'Administrador Colegio 1',
            'rol' => 'admin_colegio',
            'colegio_id' => 1
        ],
        [
            'username' => 'admin_colegio2', 
            'password' => hashPassword('admin123'),
            'email' => 'admin@colegio2.edu.co',
            'nombre' => 'Administrador Colegio 2',
            'rol' => 'admin_colegio',
            'colegio_id' => 2
        ]
    ];

    foreach ($usuariosAdmin as $usuario) {
        $sql = "INSERT INTO usuarios (username, password, email, nombre, rol, colegio_id, activo) 
                VALUES (?, ?, ?, ?, ?, ?, 1)";
        executeQuery($sql, [
            $usuario['username'],
            $usuario['password'],
            $usuario['email'],
            $usuario['nombre'],
            $usuario['rol'],
            $usuario['colegio_id']
        ]);
    }
    mostrarProgreso("Usuarios administradores creados", 'success');

    // 2. Insertar más colegios de ejemplo
    mostrarProgreso("Insertando colegios adicionales...", 'info');
    
    $colegiosAdicionales = [
        [
            'nombre' => 'Colegio Técnico Industrial',
            'tipo' => 'publico',
            'direccion' => 'Calle 80 # 15-30, Zona Industrial',
            'telefono' => '(605) 678-9012',
            'email' => 'info@tecnico.edu.co',
            'zona' => 'industrial',
            'jornada' => 'tarde',
            'calendario' => 'A',
            'niveles_educativos' => json_encode(['secundaria', 'media']),
            'descripcion' => 'Institución técnica con especialidades industriales',
            'destacado' => 0
        ],
        [
            'nombre' => 'Colegio Montessori Sincelejo',
            'tipo' => 'privado',
            'direccion' => 'Carrera 15 # 25-40, Norte',
            'telefono' => '(605) 789-0123',
            'email' => 'info@montessori.edu.co',
            'zona' => 'norte',
            'jornada' => 'mañana',
            'calendario' => 'B',
            'niveles_educativos' => json_encode(['preescolar', 'primaria']),
            'descripcion' => 'Colegio con metodología Montessori',
            'destacado' => 1
        ],
        [
            'nombre' => 'Institución Educativa Rural El Progreso',
            'tipo' => 'publico',
            'direccion' => 'Vereda El Progreso, Corregimiento',
            'telefono' => '(605) 890-1234',
            'email' => 'contacto@progreso.edu.co',
            'zona' => 'rural',
            'jornada' => 'completa',
            'calendario' => 'A',
            'niveles_educativos' => json_encode(['preescolar', 'primaria', 'secundaria']),
            'descripcion' => 'Institución rural con enfoque agropecuario',
            'destacado' => 0
        ]
    ];

    foreach ($colegiosAdicionales as $colegio) {
        $sql = "INSERT INTO colegios (nombre, tipo, direccion, telefono, email, zona, jornada, calendario, niveles_educativos, descripcion, destacado, activo) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        executeQuery($sql, [
            $colegio['nombre'],
            $colegio['tipo'],
            $colegio['direccion'],
            $colegio['telefono'],
            $colegio['email'],
            $colegio['zona'],
            $colegio['jornada'],
            $colegio['calendario'],
            $colegio['niveles_educativos'],
            $colegio['descripcion'],
            $colegio['destacado']
        ]);
    }
    mostrarProgreso("Colegios adicionales creados", 'success');

    // 3. Insertar cupos para todos los colegios
    mostrarProgreso("Insertando cupos...", 'info');
    
    $colegios = getRows("SELECT id FROM colegios WHERE activo = 1");
    $grados = ['Transición', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11'];
    
    foreach ($colegios as $colegio) {
        foreach ($grados as $grado) {
            $cuposTotal = rand(15, 45);
            $cuposOcupados = rand(5, $cuposTotal - 5);
            $cuposDisponibles = $cuposTotal - $cuposOcupados;
            
            $sql = "INSERT INTO cupos (colegio_id, grado, cupos_disponibles, cupos_ocupados, cupos_total) 
                    VALUES (?, ?, ?, ?, ?)";
            
            executeQuery($sql, [
                $colegio['id'],
                $grado,
                $cuposDisponibles,
                $cuposOcupados,
                $cuposTotal
            ]);
        }
    }
    mostrarProgreso("Cupos creados para todos los colegios", 'success');

    // 4. Insertar calificaciones de ejemplo
    mostrarProgreso("Insertando calificaciones...", 'info');
    
    $nombres = ['María González', 'Juan Pérez', 'Ana Rodríguez', 'Carlos López', 'Laura Martínez', 'Pedro Silva', 'Carmen Ruiz', 'Diego Morales'];
    $comentarios = [
        'Excelente institución, muy recomendada',
        'Buen nivel académico y buenos profesores',
        'Instalaciones adecuadas y personal amable',
        'Muy satisfecho con la educación de mi hijo',
        'Recomiendo esta institución',
        'Buen ambiente educativo',
        'Profesores muy dedicados',
        'Instalaciones modernas y bien mantenidas'
    ];
    
    foreach ($colegios as $colegio) {
        $numCalificaciones = rand(5, 15);
        for ($i = 0; $i < $numCalificaciones; $i++) {
            $sql = "INSERT INTO calificaciones (colegio_id, nombre_usuario, calificacion, comentario) 
                    VALUES (?, ?, ?, ?)";
            
            executeQuery($sql, [
                $colegio['id'],
                $nombres[array_rand($nombres)],
                rand(3, 5),
                $comentarios[array_rand($comentarios)]
            ]);
        }
    }
    mostrarProgreso("Calificaciones insertadas", 'success');

    // 5. Insertar preinscripciones de ejemplo
    mostrarProgreso("Insertando preinscripciones...", 'info');
    
    $estudiantes = [
        ['nombre' => 'Sofía García', 'documento' => '12345678'],
        ['nombre' => 'Diego Morales', 'documento' => '23456789'],
        ['nombre' => 'Valentina Ruiz', 'documento' => '34567890'],
        ['nombre' => 'Andrés Silva', 'documento' => '45678901'],
        ['nombre' => 'Camila Vargas', 'documento' => '56789012'],
        ['nombre' => 'Sebastián López', 'documento' => '67890123'],
        ['nombre' => 'Isabella Torres', 'documento' => '78901234'],
        ['nombre' => 'Mateo Herrera', 'documento' => '89012345'],
        ['nombre' => 'Valeria Jiménez', 'documento' => '90123456'],
        ['nombre' => 'Nicolás Castro', 'documento' => '01234567']
    ];
    
    $acudientes = [
        ['nombre' => 'Carlos García', 'telefono' => '3001234567', 'email' => 'carlos@email.com'],
        ['nombre' => 'Ana Morales', 'telefono' => '3002345678', 'email' => 'ana@email.com'],
        ['nombre' => 'Luis Ruiz', 'telefono' => '3003456789', 'email' => 'luis@email.com'],
        ['nombre' => 'Patricia Silva', 'telefono' => '3004567890', 'email' => 'patricia@email.com'],
        ['nombre' => 'Roberto Vargas', 'telefono' => '3005678901', 'email' => 'roberto@email.com'],
        ['nombre' => 'María López', 'telefono' => '3006789012', 'email' => 'maria@email.com'],
        ['nombre' => 'Jorge Torres', 'telefono' => '3007890123', 'email' => 'jorge@email.com'],
        ['nombre' => 'Carmen Herrera', 'telefono' => '3008901234', 'email' => 'carmen@email.com']
    ];
    
    $estados = ['pendiente', 'aprobada', 'rechazada'];
    $observaciones = [
        'Preinscripción de ejemplo',
        'Estudiante con buen rendimiento académico',
        'Familia comprometida con la educación',
        'Estudiante con necesidades especiales',
        'Transferencia de otra institución'
    ];
    
    for ($i = 0; $i < 25; $i++) {
        $estudiante = $estudiantes[array_rand($estudiantes)];
        $acudiente = $acudientes[array_rand($acudientes)];
        $colegio = $colegios[array_rand($colegios)];
        $grado = $grados[array_rand($grados)];
        $estado = $estados[array_rand($estados)];
        $observacion = $observaciones[array_rand($observaciones)];
        
        $sql = "INSERT INTO preinscripciones (
                    nombre_estudiante, documento_estudiante, colegio_id, grado,
                    nombre_acudiente, telefono_acudiente, email_acudiente, direccion,
                    estado, observaciones
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        executeQuery($sql, [
            $estudiante['nombre'],
            $estudiante['documento'],
            $colegio['id'],
            $grado,
            $acudiente['nombre'],
            $acudiente['telefono'],
            $acudiente['email'],
            'Calle ' . rand(1, 100) . ' # ' . rand(1, 100) . '-' . rand(1, 100) . ', Sincelejo',
            $estado,
            $observacion
        ]);
    }
    mostrarProgreso("Preinscripciones creadas", 'success');

    // 6. Mostrar resumen final
    echo "\n";
    echo "📊 RESUMEN DE DATOS INSERTADOS\n";
    echo "==============================\n";
    
    $tablas = ['usuarios', 'colegios', 'cupos', 'preinscripciones', 'calificaciones'];
    foreach ($tablas as $tabla) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $tabla");
        $count = $stmt->fetch()['count'];
        echo "📋 $tabla: $count registros\n";
    }
    
    echo "\n🎉 ¡Datos de ejemplo insertados exitosamente!\n";
    echo "\n📋 CREDENCIALES DE ACCESO:\n";
    echo "Usuario: admin_secretaria\n";
    echo "Contraseña: admin123\n";
    echo "\nURL del panel: http://localhost/matriculas_sincelejo/admin/login.php\n";
    
} catch (Exception $e) {
    mostrarProgreso("Error: " . $e->getMessage(), 'error');
    exit(1);
}
?>

