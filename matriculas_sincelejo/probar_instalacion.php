<?php
/**
 * SCRIPT DE PRUEBA DE INSTALACIÓN
 * Sistema de Matrículas Sincelejo
 * 
 * Este script verifica que la instalación se haya completado correctamente
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "🔍 VERIFICANDO INSTALACIÓN DEL SISTEMA\n";
echo "=====================================\n\n";

// Función para mostrar resultados
function mostrarResultado($test, $resultado, $detalles = '') {
    $icono = $resultado ? '✅' : '❌';
    echo "$icono $test";
    if ($detalles) {
        echo " - $detalles";
    }
    echo "\n";
    return $resultado;
}

$testsExitosos = 0;
$testsTotales = 0;

// Test 1: Conexión a la base de datos
$testsTotales++;
echo "1. Probando conexión a la base de datos...\n";
$pdo = getConnection();
if ($pdo) {
    $testsExitosos++;
    mostrarResultado("Conexión a BD", true, "Conexión exitosa");
} else {
    mostrarResultado("Conexión a BD", false, "Error de conexión");
    echo "\n❌ No se puede continuar sin conexión a la base de datos.\n";
    exit(1);
}

// Test 2: Verificar que todas las tablas existen
$testsTotales++;
echo "\n2. Verificando estructura de tablas...\n";
$tablasEsperadas = ['usuarios', 'colegios', 'cupos', 'preinscripciones', 'calificaciones', 'password_resets'];
$tablasExistentes = [];

try {
    $stmt = $pdo->query("SHOW TABLES");
    $tablasExistentes = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    mostrarResultado("Verificación de tablas", false, "Error: " . $e->getMessage());
}

$tablasFaltantes = array_diff($tablasEsperadas, $tablasExistentes);
if (empty($tablasFaltantes)) {
    $testsExitosos++;
    mostrarResultado("Estructura de tablas", true, "Todas las tablas existen");
} else {
    mostrarResultado("Estructura de tablas", false, "Faltan: " . implode(', ', $tablasFaltantes));
}

// Test 3: Verificar datos básicos
$testsTotales++;
echo "\n3. Verificando datos básicos...\n";

// Verificar usuario administrador
$stmt = $pdo->query("SELECT COUNT(*) as count FROM usuarios WHERE rol = 'admin_secretaria'");
$adminCount = $stmt->fetch()['count'];
if ($adminCount > 0) {
    mostrarResultado("Usuario administrador", true, "Usuario admin encontrado");
} else {
    mostrarResultado("Usuario administrador", false, "No se encontró usuario admin");
}

// Verificar colegios
$stmt = $pdo->query("SELECT COUNT(*) as count FROM colegios WHERE activo = 1");
$colegiosCount = $stmt->fetch()['count'];
if ($colegiosCount > 0) {
    mostrarResultado("Colegios", true, "$colegiosCount colegios encontrados");
} else {
    mostrarResultado("Colegios", false, "No se encontraron colegios");
}

// Test 4: Verificar relaciones entre tablas
$testsTotales++;
echo "\n4. Verificando integridad de datos...\n";

// Verificar que los cupos tienen colegios válidos
$stmt = $pdo->query("
    SELECT COUNT(*) as count 
    FROM cupos c 
    LEFT JOIN colegios co ON c.colegio_id = co.id 
    WHERE co.id IS NULL
");
$cuposInvalidos = $stmt->fetch()['count'];

if ($cuposInvalidos == 0) {
    mostrarResultado("Integridad de cupos", true, "Todos los cupos tienen colegios válidos");
} else {
    mostrarResultado("Integridad de cupos", false, "$cuposInvalidos cupos con colegios inválidos");
}

// Verificar que las preinscripciones tienen colegios válidos
$stmt = $pdo->query("
    SELECT COUNT(*) as count 
    FROM preinscripciones p 
    LEFT JOIN colegios co ON p.colegio_id = co.id 
    WHERE co.id IS NULL
");
$preinscripcionesInvalidas = $stmt->fetch()['count'];

if ($preinscripcionesInvalidas == 0) {
    mostrarResultado("Integridad de preinscripciones", true, "Todas las preinscripciones tienen colegios válidos");
} else {
    mostrarResultado("Integridad de preinscripciones", false, "$preinscripcionesInvalidas preinscripciones con colegios inválidos");
}

// Test 5: Verificar funcionalidades específicas
$testsTotales++;
echo "\n5. Verificando funcionalidades específicas...\n";

// Verificar que se pueden hacer consultas básicas
try {
    $stmt = $pdo->query("SELECT c.nombre, COUNT(cu.id) as total_cupos 
                         FROM colegios c 
                         LEFT JOIN cupos cu ON c.id = cu.colegio_id 
                         GROUP BY c.id, c.nombre 
                         LIMIT 3");
    $resultados = $stmt->fetchAll();
    
    if (!empty($resultados)) {
        mostrarResultado("Consultas básicas", true, "Consultas funcionando correctamente");
    } else {
        mostrarResultado("Consultas básicas", false, "No se obtuvieron resultados");
    }
} catch (PDOException $e) {
    mostrarResultado("Consultas básicas", false, "Error: " . $e->getMessage());
}

// Test 6: Verificar archivos importantes
$testsTotales++;
echo "\n6. Verificando archivos del sistema...\n";

$archivosImportantes = [
    'config/database.php' => 'Configuración de base de datos',
    'includes/functions.php' => 'Funciones del sistema',
    'admin/login.php' => 'Panel de administración',
    'dashboard_visitante.php' => 'Panel de visitantes'
];

foreach ($archivosImportantes as $archivo => $descripcion) {
    if (file_exists($archivo)) {
        mostrarResultado("Archivo: $descripcion", true, "Encontrado");
    } else {
        mostrarResultado("Archivo: $descripcion", false, "No encontrado: $archivo");
    }
}

// Test 7: Verificar permisos de directorios
$testsTotales++;
echo "\n7. Verificando permisos de directorios...\n";

$directorios = ['uploads', 'api/uploads'];
foreach ($directorios as $directorio) {
    if (is_dir($directorio)) {
        if (is_writable($directorio)) {
            mostrarResultado("Directorio: $directorio", true, "Escribible");
        } else {
            mostrarResultado("Directorio: $directorio", false, "No escribible");
        }
    } else {
        mostrarResultado("Directorio: $directorio", false, "No existe");
    }
}

// Resumen final
echo "\n";
echo "📊 RESUMEN DE VERIFICACIÓN\n";
echo "==========================\n";
echo "Tests exitosos: $testsExitosos/$testsTotales\n";

if ($testsExitosos == $testsTotales) {
    echo "\n🎉 ¡INSTALACIÓN COMPLETADA EXITOSAMENTE!\n";
    echo "========================================\n";
    echo "✅ Todos los tests pasaron correctamente\n";
    echo "✅ El sistema está listo para usar\n";
    echo "\n📋 PRÓXIMOS PASOS:\n";
    echo "1. Acceder al panel administrativo: http://localhost/matriculas_sincelejo/admin/login.php\n";
    echo "2. Usar las credenciales: admin_secretaria / admin123\n";
    echo "3. Configurar el servidor de correo en config/smtp.php\n";
    echo "4. Revisar y ajustar la configuración según necesidades\n";
} else {
    echo "\n⚠️  INSTALACIÓN CON PROBLEMAS\n";
    echo "============================\n";
    echo "❌ Algunos tests fallaron\n";
    echo "🔧 Revisa los errores mostrados arriba\n";
    echo "🔄 Ejecuta nuevamente el script de instalación si es necesario\n";
}

echo "\n📊 ESTADÍSTICAS DE LA BASE DE DATOS:\n";
echo "====================================\n";

$tablas = ['usuarios', 'colegios', 'cupos', 'preinscripciones', 'calificaciones'];
foreach ($tablas as $tabla) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $tabla");
        $count = $stmt->fetch()['count'];
        echo "📋 $tabla: $count registros\n";
    } catch (PDOException $e) {
        echo "❌ Error consultando $tabla: " . $e->getMessage() . "\n";
    }
}

echo "\n✅ Verificación completada\n";
?>

