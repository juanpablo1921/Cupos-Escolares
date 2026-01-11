<?php
session_start();
require_once 'config/database.php';

echo "<h1>🔍 Diagnóstico Rápido</h1>";

// Verificar sesión
if (!isset($_SESSION['user_id'])) {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ No hay sesión activa";
    echo "</div>";
    exit;
}

// Obtener información del usuario
$sql = "SELECT * FROM usuarios WHERE id = ?";
$usuario = getRow($sql, [$_SESSION['user_id']]);

if (!$usuario) {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ Usuario no encontrado en BD";
    echo "</div>";
    exit;
}

echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "✅ <strong>Usuario actual:</strong><br>";
echo "ID: {$usuario['id']}<br>";
echo "Nombre: {$usuario['nombre']}<br>";
echo "Usuario: {$usuario['username']}<br>";
echo "Rol: {$usuario['rol']}<br>";
echo "Estado: " . ($usuario['activo'] ? 'Activo' : 'Inactivo');
echo "</div>";

// Verificar permisos
$puede_crear = ($usuario['rol'] === 'admin_secretaria');
echo "<div style='background: " . ($puede_crear ? '#d1fae5' : '#fee2e2') . "; color: " . ($puede_crear ? '#065f46' : '#991b1b') . "; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo ($puede_crear ? "✅" : "❌") . " <strong>Puede crear usuarios:</strong> " . ($puede_crear ? 'SÍ' : 'NO');
echo "</div>";

// Probar enlaces
if ($puede_crear) {
    echo "<h2>🔗 Probar Enlaces</h2>";
    echo "<div style='margin: 1rem 0;'>";
    echo "<a href='admin/crear_usuario.php' style='background: #16a34a; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;' target='_blank'>🔗 Probar Crear Usuario</a>";
    echo "<a href='admin/usuarios.php' style='background: #2563eb; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;' target='_blank'>🔗 Probar Ver Usuarios</a>";
    echo "</div>";
}

echo "<div style='margin: 2rem 0; text-align: center;'>";
echo "<a href='admin/dashboard.php' style='background: #2563eb; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🏠 Ir al Dashboard</a>";
echo "</div>";
?> 