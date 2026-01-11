<?php
// Página de prueba para verificar la funcionalidad de recuperación de contraseñas
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🧪 Test Recuperación de Contraseñas</h1>";

// Verificar que la tabla password_resets existe
$sql = "SHOW TABLES LIKE 'password_resets'";
$result = getRow($sql);

if ($result) {
    echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "✅ Tabla password_resets existe";
    echo "</div>";
} else {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ Tabla password_resets NO existe. Ejecuta el script crear_tabla_password_resets.sql";
    echo "</div>";
}

// Verificar estructura de la tabla
if ($result) {
    $sql = "DESCRIBE password_resets";
    $columns = getRows($sql);
    echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "<h3>Estructura de la tabla password_resets:</h3>";
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #e2e8f0;'><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Campo</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Tipo</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Null</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Key</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$col['Field']}</td>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$col['Type']}</td>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$col['Null']}</td>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$col['Key']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
}

// Verificar que las páginas de recuperación existen
$pages = [
    'recuperar_password.php' => 'Recuperación Visitantes',
    'reset_password.php' => 'Reset Visitantes',
    'admin/recuperar_password.php' => 'Recuperación Admin',
    'admin/reset_password.php' => 'Reset Admin'
];

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>Verificación de archivos:</h3>";
foreach ($pages as $file => $description) {
    if (file_exists($file)) {
        echo "<div style='background: #d1fae5; color: #065f46; padding: 0.5rem; border-radius: 0.5rem; margin: 0.5rem 0;'>";
        echo "✅ $description: $file";
        echo "</div>";
    } else {
        echo "<div style='background: #fee2e2; color: #991b1b; padding: 0.5rem; border-radius: 0.5rem; margin: 0.5rem 0;'>";
        echo "❌ $description: $file (NO EXISTE)";
        echo "</div>";
    }
}
echo "</div>";

// Verificar usuarios de prueba
$sql = "SELECT id, nombre, email, username, rol, activo FROM usuarios WHERE rol IN ('visitante', 'admin_colegio', 'admin_secretaria') LIMIT 5";
$usuarios = getRows($sql);

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>Usuarios disponibles para prueba:</h3>";
if (empty($usuarios)) {
    echo "<div style='background: #fef3c7; color: #92400e; padding: 1rem; border-radius: 0.5rem;'>";
    echo "⚠️ No hay usuarios para probar la recuperación de contraseñas";
    echo "</div>";
} else {
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #e2e8f0;'><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>ID</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Nombre</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Email</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Usuario</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Rol</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Estado</th></tr>";
    foreach ($usuarios as $user) {
        $estado = $user['activo'] ? 'Activo' : 'Inactivo';
        $estadoColor = $user['activo'] ? '#16a34a' : '#dc2626';
        echo "<tr>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$user['id']}</td>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>" . htmlspecialchars($user['nombre']) . "</td>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$user['rol']}</td>";
        echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1; color: $estadoColor; font-weight: bold;'>$estado</td>";
        echo "</tr>";
    }
    echo "</table>";
}
echo "</div>";

// Verificar tokens existentes
$sql = "SELECT COUNT(*) as total FROM password_resets";
$totalTokens = getRow($sql)['total'];

$sql = "SELECT COUNT(*) as total FROM password_resets WHERE used = 1";
$tokensUsados = getRow($sql)['total'];

$sql = "SELECT COUNT(*) as total FROM password_resets WHERE expires_at < NOW()";
$tokensExpirados = getRow($sql)['total'];

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>Estadísticas de tokens de recuperación:</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;'>";
echo "<div style='background: white; padding: 1rem; border-radius: 0.5rem; text-align: center;'>";
echo "<div style='font-size: 2rem; font-weight: bold; color: #3b82f6;'>$totalTokens</div>";
echo "<div style='color: #64748b;'>Total de Tokens</div>";
echo "</div>";
echo "<div style='background: white; padding: 1rem; border-radius: 0.5rem; text-align: center;'>";
echo "<div style='font-size: 2rem; font-weight: bold; color: #16a34a;'>$tokensUsados</div>";
echo "<div style='color: #64748b;'>Tokens Usados</div>";
echo "</div>";
echo "<div style='background: white; padding: 1rem; border-radius: 0.5rem; text-align: center;'>";
echo "<div style='font-size: 2rem; font-weight: bold; color: #dc2626;'>$tokensExpirados</div>";
echo "<div style='color: #64748b;'>Tokens Expirados</div>";
echo "</div>";
echo "</div>";
echo "</div>";

// Enlaces de navegación
echo "<div style='margin: 2rem 0; text-align: center;'>";
echo "<a href='recuperar_password.php' style='background: #3b82f6; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🔑 Recuperar (Visitantes)</a>";
echo "<a href='admin/recuperar_password.php' style='background: #64748b; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🔑 Recuperar (Admin)</a>";
echo "<a href='login_visitante.php' style='background: #059669; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>👤 Login Visitantes</a>";
echo "<a href='admin/login.php' style='background: #dc2626; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>⚙️ Login Admin</a>";
echo "</div>";

// Instrucciones de uso
echo "<div style='background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h3 style='color: #0c4a6e; margin-top: 0;'>📋 Instrucciones de Uso:</h3>";
echo "<ol style='color: #0c4a6e; line-height: 1.6;'>";
echo "<li><strong>Para Visitantes:</strong> Usa el email registrado en la cuenta</li>";
echo "<li><strong>Para Administradores:</strong> Usa el nombre de usuario (username)</li>";
echo "<li><strong>Seguridad:</strong> Los enlaces expiran en 1 hora</li>";
echo "<li><strong>Contraseñas:</strong> Mínimo 6 caracteres para visitantes, 8 para admin</li>";
echo "<li><strong>Email:</strong> Se envía un enlace seguro al email registrado</li>";
echo "</ol>";
echo "</div>";
?> 