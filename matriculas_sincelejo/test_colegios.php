<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "=== PRUEBA DE CARGA DE COLEGIOS ===\n\n";

// Probar la función getColegios directamente
echo "1. Usando función getColegios():\n";
$colegios = getColegios();
echo "Total de colegios encontrados: " . count($colegios) . "\n";
foreach ($colegios as $colegio) {
    echo "- " . $colegio['nombre'] . " (ID: " . $colegio['id'] . ")\n";
}
echo "\n";

// Probar consulta directa a la base de datos
echo "2. Consulta directa a la base de datos:\n";
$sql = "SELECT id, nombre, activo FROM colegios ORDER BY nombre";
$resultado = getRows($sql);
echo "Total de colegios en BD: " . count($resultado) . "\n";
foreach ($resultado as $colegio) {
    echo "- " . $colegio['nombre'] . " (ID: " . $colegio['id'] . ", Activo: " . ($colegio['activo'] ? 'Sí' : 'No') . ")\n";
}
echo "\n";

// Probar el endpoint de la API
echo "3. Probando endpoint API:\n";
$url = 'http://localhost/matriculas/api/colegios.php';
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'Content-Type: application/json'
    ]
]);

$response = file_get_contents($url, false, $context);
if ($response === false) {
    echo "Error al acceder al endpoint API\n";
} else {
    $data = json_decode($response, true);
    echo "Respuesta de la API: " . ($data['success'] ? 'Éxito' : 'Error') . "\n";
    if ($data['success'] && isset($data['colegios'])) {
        echo "Total de colegios en API: " . count($data['colegios']) . "\n";
        foreach ($data['colegios'] as $colegio) {
            echo "- " . $colegio['nombre'] . " (ID: " . $colegio['id'] . ")\n";
        }
    } else {
        echo "Error en API: " . ($data['message'] ?? 'Desconocido') . "\n";
    }
}
?> 