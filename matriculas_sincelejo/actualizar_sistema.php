<?php
require_once 'config/database.php';

echo "<h1>🔧 Configuración del Sistema de Matrículas</h1>";

try {
    $pdo = getConnection();
    
    // Verificar si existe el super admin
    $sql = "SELECT id, username, email, nombre, rol, activo FROM usuarios WHERE rol = 'admin_secretaria'";
    $stmt = $pdo->query($sql);
    $super_admin = $stmt->fetch();
    
    if ($super_admin) {
        echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
        echo "✅ <strong>Super Admin ya existe:</strong><br>";
        echo "ID: {$super_admin['id']}<br>";
        echo "Usuario: {$super_admin['username']}<br>";
        echo "Email: {$super_admin['email']}<br>";
        echo "Nombre: {$super_admin['nombre']}<br>";
        echo "Estado: " . ($super_admin['activo'] ? 'Activo' : 'Inactivo');
        echo "</div>";
    } else {
        echo "<div style='background: #fef3c7; color: #92400e; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
        echo "⚠️ <strong>No hay Super Admin en el sistema</strong><br>";
        echo "Creando Super Admin...";
        echo "</div>";
        
        // Crear super admin
        $sql = "INSERT INTO usuarios (username, password, email, nombre, rol, activo, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $password_hash = '$2y$10$CFTLj8TZH1kfOeXblFzhOOoNCxh6mjX.8BFS0sKyVS6F85OkYCj5W'; // admin123
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            'admin_secretaria',
            $password_hash,
            'admin@sincelejo.edu.co',
            'Administrador Secretaría',
            'admin_secretaria',
            1
        ]);
        
        if ($result) {
            echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
            echo "✅ <strong>Super Admin creado exitosamente!</strong><br>";
            echo "Usuario: admin_secretaria<br>";
            echo "Contraseña: admin123<br>";
            echo "Email: admin@sincelejo.edu.co<br>";
            echo "<strong>⚠️ IMPORTANTE: Cambia la contraseña después del primer login</strong>";
            echo "</div>";
        } else {
            echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
            echo "❌ <strong>Error al crear Super Admin</strong>";
            echo "</div>";
        }
    }
    
    echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 2rem 0;'>";
    echo "🎉 <strong>Sistema configurado correctamente!</strong><br>";
    echo "Ahora puedes acceder al panel de administración con las credenciales del Super Admin.";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ <strong>Error durante la configuración:</strong><br>";
    echo $e->getMessage();
    echo "</div>";
}

echo "<div style='margin: 2rem 0; text-align: center;'>";
echo "<a href='admin/login.php' style='background: #2563eb; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🔐 Ir al Login de Administradores</a>";
echo "<a href='index.php' style='background: #64748b; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🏠 Ir al Inicio</a>";
echo "</div>";
?> 