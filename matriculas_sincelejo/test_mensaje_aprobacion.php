<?php
// Página de prueba para verificar el mensaje de aprobación
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🧪 Test Mensaje de Aprobación</h1>";

// Verificar que el campo mensaje_aprobacion existe en la tabla
$sql = "SHOW COLUMNS FROM preinscripciones LIKE 'mensaje_aprobacion'";
$result = getRow($sql);

if ($result) {
    echo "<div style='background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "✅ Campo mensaje_aprobacion existe en la tabla preinscripciones";
    echo "</div>";
} else {
    echo "<div style='background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    echo "❌ Campo mensaje_aprobacion NO existe en la tabla preinscripciones";
    echo "</div>";
}

// Mostrar estructura completa de la tabla
$sql = "DESCRIBE preinscripciones";
$columns = getRows($sql);
echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>Estructura completa de la tabla preinscripciones:</h3>";
echo "<table style='width: 100%; border-collapse: collapse;'>";
echo "<tr style='background: #e2e8f0;'><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Campo</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Tipo</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Null</th><th style='padding: 0.5rem; border: 1px solid #cbd5e1;'>Key</th></tr>";
foreach ($columns as $col) {
    $highlight = ($col['Field'] === 'mensaje_aprobacion') ? 'background: #fef3c7;' : '';
    echo "<tr style='$highlight'>";
    echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$col['Field']}</td>";
    echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$col['Type']}</td>";
    echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$col['Null']}</td>";
    echo "<td style='padding: 0.5rem; border: 1px solid #cbd5e1;'>{$col['Key']}</td>";
    echo "</tr>";
}
echo "</table>";
echo "</div>";

// Buscar preinscripciones aprobadas con mensaje de aprobación
$sql = "SELECT p.*, c.nombre as colegio_nombre 
        FROM preinscripciones p 
        JOIN colegios c ON p.colegio_id = c.id 
        WHERE p.estado = 'aprobada' 
        AND p.mensaje_aprobacion IS NOT NULL 
        AND p.mensaje_aprobacion != ''
        ORDER BY p.fecha_revision DESC 
        LIMIT 5";
$preinscripcionesAprobadas = getRows($sql);

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>📋 Preinscripciones Aprobadas con Mensaje (Últimas 5):</h3>";

if (empty($preinscripcionesAprobadas)) {
    echo "<div style='background: #fef3c7; color: #92400e; padding: 1rem; border-radius: 0.5rem;'>";
    echo "⚠️ No hay preinscripciones aprobadas con mensaje de aprobación";
    echo "</div>";
} else {
    foreach ($preinscripcionesAprobadas as $pre) {
        echo "<div style='background: white; border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='margin: 0 0 0.5rem 0; color: #2d3748;'>{$pre['nombre_estudiante']} - {$pre['colegio_nombre']}</h4>";
        echo "<p style='margin: 0 0 0.5rem 0; color: #64748b;'>Grado: {$pre['grado']} | Email: {$pre['email_acudiente']}</p>";
        echo "<div style='background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 0.5rem; padding: 1rem;'>";
        echo "<strong style='color: #16a34a;'>Mensaje de Aprobación:</strong><br>";
        echo "<span style='color: #065f46;'>" . nl2br(htmlspecialchars($pre['mensaje_aprobacion'])) . "</span>";
        echo "</div>";
        echo "<p style='margin: 0.5rem 0 0 0; font-size: 0.8rem; color: #64748b;'>";
        echo "Aprobada el: " . date('d/m/Y H:i', strtotime($pre['fecha_revision']));
        echo "</p>";
        echo "</div>";
    }
}
echo "</div>";

// Buscar todas las preinscripciones aprobadas
$sql = "SELECT COUNT(*) as total FROM preinscripciones WHERE estado = 'aprobada'";
$totalAprobadas = getRow($sql)['total'];

$sql = "SELECT COUNT(*) as total FROM preinscripciones WHERE estado = 'aprobada' AND mensaje_aprobacion IS NOT NULL AND mensaje_aprobacion != ''";
$totalConMensaje = getRow($sql)['total'];

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>📊 Estadísticas de Mensajes de Aprobación:</h3>";
echo "<div style='display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;'>";
echo "<div style='background: white; padding: 1rem; border-radius: 0.5rem; text-align: center;'>";
echo "<div style='font-size: 2rem; font-weight: bold; color: #16a34a;'>$totalAprobadas</div>";
echo "<div style='color: #64748b;'>Total Aprobadas</div>";
echo "</div>";
echo "<div style='background: white; padding: 1rem; border-radius: 0.5rem; text-align: center;'>";
echo "<div style='font-size: 2rem; font-weight: bold; color: #059669;'>$totalConMensaje</div>";
echo "<div style='color: #64748b;'>Con Mensaje</div>";
echo "</div>";
echo "</div>";

if ($totalAprobadas > 0) {
    $porcentaje = round(($totalConMensaje / $totalAprobadas) * 100, 1);
    echo "<div style='margin-top: 1rem; text-align: center;'>";
    echo "<div style='font-size: 1.2rem; font-weight: bold; color: #2d3748;'>$porcentaje% de las preinscripciones aprobadas tienen mensaje</div>";
    echo "</div>";
}
echo "</div>";

// Enlaces de navegación
echo "<div style='margin: 2rem 0; text-align: center;'>";
echo "<a href='dashboard_visitante.php' style='background: #3b82f6; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>📊 Ir al Dashboard</a>";
echo "<a href='admin/preinscripciones.php' style='background: #64748b; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>⚙️ Panel Admin</a>";
echo "<a href='index.php' style='background: #059669; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🏠 Ir al Inicio</a>";
echo "</div>";
?> 