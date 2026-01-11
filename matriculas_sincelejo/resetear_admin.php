<?php
/**
 * SCRIPT PARA RESETEAR CREDENCIALES DE ADMINISTRADOR
 * Sistema de Matrículas Sincelejo
 * 
 * Este script crea/actualiza las credenciales del administrador principal
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "🔐 RESETEANDO CREDENCIALES DE ADMINISTRADOR\n";
echo "==========================================\n\n";

// Nuevas credenciales por defecto
$nuevo_username = 'admin';
$nueva_password = '123456';
$nuevo_email = 'admin@sincelejo.edu.co';
$nuevo_nombre = 'Administrador Principal';

echo "📋 NUEVAS CREDENCIALES:\n";
echo "Usuario: $nuevo_username\n";
echo "Contraseña: $nueva_password\n";
echo "Email: $nuevo_email\n\n";

try {
    $pdo = getConnection();
    if (!$pdo) {
        echo "❌ Error: No se pudo conectar a la base de datos\n";
        exit(1);
    }

    // Verificar si existe el usuario admin_secretaria
    $stmt = $pdo->query("SELECT id FROM usuarios WHERE rol = 'admin_secretaria' LIMIT 1");
    $admin_existente = $stmt->fetch();

    if ($admin_existente) {
        // Actualizar usuario existente
        echo "🔄 Actualizando usuario administrador existente...\n";
        
        $sql = "UPDATE usuarios SET 
                username = ?, 
                password = ?, 
                email = ?, 
                nombre = ?,
                activo = 1,
                updated_at = CURRENT_TIMESTAMP
                WHERE rol = 'admin_secretaria'";
        
        $stmt = $pdo->prepare($sql);
        $resultado = $stmt->execute([
            $nuevo_username,
            hashPassword($nueva_password),
            $nuevo_email,
            $nuevo_nombre
        ]);
        
        if ($resultado) {
            echo "✅ Usuario administrador actualizado correctamente\n";
        } else {
            echo "❌ Error al actualizar el usuario\n";
        }
    } else {
        // Crear nuevo usuario administrador
        echo "➕ Creando nuevo usuario administrador...\n";
        
        $sql = "INSERT INTO usuarios (username, password, email, nombre, rol, activo) 
                VALUES (?, ?, ?, ?, 'admin_secretaria', 1)";
        
        $stmt = $pdo->prepare($sql);
        $resultado = $stmt->execute([
            $nuevo_username,
            hashPassword($nueva_password),
            $nuevo_email,
            $nuevo_nombre
        ]);
        
        if ($resultado) {
            echo "✅ Usuario administrador creado correctamente\n";
        } else {
            echo "❌ Error al crear el usuario\n";
        }
    }

    // Verificar que el usuario se creó/actualizó correctamente
    $stmt = $pdo->prepare("SELECT id, username, email, nombre FROM usuarios WHERE rol = 'admin_secretaria'");
    $stmt->execute();
    $admin = $stmt->fetch();

    if ($admin) {
        echo "\n🎉 ¡CREDENCIALES RESETEADAS EXITOSAMENTE!\n";
        echo "========================================\n";
        echo "ID: " . $admin['id'] . "\n";
        echo "Usuario: " . $admin['username'] . "\n";
        echo "Email: " . $admin['email'] . "\n";
        echo "Nombre: " . $admin['nombre'] . "\n";
        echo "\n🌐 ACCESO AL SISTEMA:\n";
        echo "URL: http://localhost/matriculas_sincelejo/admin/login.php\n";
        echo "Usuario: $nuevo_username\n";
        echo "Contraseña: $nueva_password\n";
        echo "\n⚠️  RECOMENDACIÓN: Cambia la contraseña después del primer login\n";
    } else {
        echo "❌ Error: No se pudo verificar el usuario creado\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n✅ Proceso completado\n";
?>

