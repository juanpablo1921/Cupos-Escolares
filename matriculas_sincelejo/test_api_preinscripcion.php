<?php
// Página de prueba para verificar la API de preinscripciones
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🧪 Test API Preinscripciones</h1>";

// Verificar conexión a base de datos
try {
    $pdo = getConnection();
    echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "✅ Conexión a base de datos exitosa";
    echo "</div>";
} catch (Exception $e) {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ Error de conexión: " . $e->getMessage();
    echo "</div>";
    exit;
}

// Verificar que la tabla preinscripciones existe
$sql = "SHOW TABLES LIKE 'preinscripciones'";
$result = getRow($sql);
if ($result) {
    echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "✅ Tabla preinscripciones existe";
    echo "</div>";
} else {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ Tabla preinscripciones no existe";
    echo "</div>";
}

// Verificar estructura de la tabla
$sql = "DESCRIBE preinscripciones";
$columns = getRows($sql);
echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>Estructura de la tabla preinscripciones:</h3>";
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

// Verificar que el archivo API existe
if (file_exists('api/preinscripciones.php')) {
    echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "✅ Archivo api/preinscripciones.php existe";
    echo "</div>";
} else {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ Archivo api/preinscripciones.php no existe";
    echo "</div>";
}

// Verificar permisos de escritura en uploads
if (is_writable('uploads/')) {
    echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "✅ Directorio uploads/ tiene permisos de escritura";
    echo "</div>";
} else {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ Directorio uploads/ no tiene permisos de escritura";
    echo "</div>";
}

// Probar función crearPreinscripcion con datos de prueba
echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>🧪 Prueba de función crearPreinscripcion:</h3>";

$datosPrueba = [
    'nombre_estudiante' => 'Estudiante Prueba',
    'documento_estudiante' => '123456789',
    'colegio_id' => 1,
    'grado' => '1',
    'nombre_acudiente' => 'Acudiente Prueba',
    'telefono_acudiente' => '3001234567',
    'email_acudiente' => 'test@example.com',
    'direccion' => 'Dirección de prueba',
    'documentos' => [],
    'observaciones' => 'Prueba del sistema'
];

try {
    $resultado = crearPreinscripcion($datosPrueba);
    if ($resultado && $resultado > 0) {
        echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
        echo "✅ Función crearPreinscripcion funciona correctamente. ID creado: $resultado";
        echo "</div>";
        
        // Eliminar la preinscripción de prueba
        $sql = "DELETE FROM preinscripciones WHERE id = ?";
        executeQuery($sql, [$resultado]);
        echo "<div style='background: #fef3c7; color: #92400e; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
        echo "🧹 Preinscripción de prueba eliminada";
        echo "</div>";
    } else {
        echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
        echo "❌ Función crearPreinscripcion falló. Resultado: " . var_export($resultado, true);
        echo "</div>";
    }
} catch (Exception $e) {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ Error en crearPreinscripcion: " . $e->getMessage();
    echo "</div>";
}

echo "</div>";

// Enlaces de navegación
echo "<div style='margin: 2rem 0; text-align: center;'>";
echo "<a href='dashboard_visitante_preinscripcion.php' style='background: #3b82f6; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>📝 Ir a Preinscripción</a>";
echo "<a href='index.php' style='background: #64748b; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🏠 Ir al Inicio</a>";
echo "</div>";
?> 