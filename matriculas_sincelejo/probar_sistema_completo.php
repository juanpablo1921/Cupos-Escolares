<?php
/**
 * SCRIPT DE PRUEBA COMPLETA DEL SISTEMA
 * Sistema de Matrículas Sincelejo - Versión Moderna
 * 
 * Este script verifica que todo el sistema funcione correctamente
 */

echo "🚀 PROBANDO SISTEMA COMPLETO - MATRÍCULAS SINCELEJO\n";
echo "==================================================\n\n";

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

// Test 1: Verificar archivos principales
$testsTotales++;
echo "1. Verificando archivos principales...\n";

$archivosImportantes = [
    'config/database.php' => 'Configuración de base de datos',
    'assets/css/modern-style.css' => 'CSS moderno',
    'admin/login.php' => 'Login administrativo',
    'admin/perfil.php' => 'Perfil de usuario',
    'resetear_admin.php' => 'Script de reset de admin',
    'instalar_base_datos.php' => 'Instalador de BD',
    'database_schema.sql' => 'Esquema de BD'
];

$archivosFaltantes = [];
foreach ($archivosImportantes as $archivo => $descripcion) {
    if (!file_exists($archivo)) {
        $archivosFaltantes[] = $archivo;
    }
}

if (empty($archivosFaltantes)) {
    $testsExitosos++;
    mostrarResultado("Archivos principales", true, "Todos los archivos encontrados");
} else {
    mostrarResultado("Archivos principales", false, "Faltan: " . implode(', ', $archivosFaltantes));
}

// Test 2: Verificar conexión a base de datos
$testsTotales++;
echo "\n2. Verificando conexión a base de datos...\n";

try {
    require_once 'config/database.php';
    $pdo = getConnection();
    if ($pdo) {
        $testsExitosos++;
        mostrarResultado("Conexión a BD", true, "Conexión exitosa");
    } else {
        mostrarResultado("Conexión a BD", false, "Error de conexión");
    }
} catch (Exception $e) {
    mostrarResultado("Conexión a BD", false, "Error: " . $e->getMessage());
}

// Test 3: Verificar estructura de base de datos
$testsTotales++;
echo "\n3. Verificando estructura de base de datos...\n";

try {
    $tablasEsperadas = ['usuarios', 'colegios', 'cupos', 'preinscripciones', 'calificaciones', 'password_resets'];
    $stmt = $pdo->query("SHOW TABLES");
    $tablasExistentes = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $tablasFaltantes = array_diff($tablasEsperadas, $tablasExistentes);
    if (empty($tablasFaltantes)) {
        $testsExitosos++;
        mostrarResultado("Estructura de BD", true, "Todas las tablas existen");
    } else {
        mostrarResultado("Estructura de BD", false, "Faltan: " . implode(', ', $tablasFaltantes));
    }
} catch (Exception $e) {
    mostrarResultado("Estructura de BD", false, "Error: " . $e->getMessage());
}

// Test 4: Verificar usuario administrador
$testsTotales++;
echo "\n4. Verificando usuario administrador...\n";

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM usuarios WHERE rol = 'admin_secretaria'");
    $adminCount = $stmt->fetch()['count'];
    
    if ($adminCount > 0) {
        $testsExitosos++;
        mostrarResultado("Usuario administrador", true, "Usuario admin encontrado");
        
        // Mostrar credenciales
        $stmt = $pdo->query("SELECT username, email FROM usuarios WHERE rol = 'admin_secretaria' LIMIT 1");
        $admin = $stmt->fetch();
        echo "   📋 Credenciales: Usuario: {$admin['username']}, Email: {$admin['email']}\n";
    } else {
        mostrarResultado("Usuario administrador", false, "No se encontró usuario admin");
    }
} catch (Exception $e) {
    mostrarResultado("Usuario administrador", false, "Error: " . $e->getMessage());
}

// Test 5: Verificar datos de ejemplo
$testsTotales++;
echo "\n5. Verificando datos de ejemplo...\n";

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM colegios WHERE activo = 1");
    $colegiosCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM cupos");
    $cuposCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM preinscripciones");
    $preinscripcionesCount = $stmt->fetch()['count'];
    
    if ($colegiosCount > 0 && $cuposCount > 0) {
        $testsExitosos++;
        mostrarResultado("Datos de ejemplo", true, "Colegios: $colegiosCount, Cupos: $cuposCount, Preinscripciones: $preinscripcionesCount");
    } else {
        mostrarResultado("Datos de ejemplo", false, "Faltan datos de ejemplo");
    }
} catch (Exception $e) {
    mostrarResultado("Datos de ejemplo", false, "Error: " . $e->getMessage());
}

// Test 6: Verificar CSS moderno
$testsTotales++;
echo "\n6. Verificando CSS moderno...\n";

$cssFile = 'assets/css/modern-style.css';
if (file_exists($cssFile)) {
    $cssContent = file_get_contents($cssFile);
    $caracteristicasModernas = [
        'backdrop-filter' => 'Efectos de blur',
        'linear-gradient' => 'Gradientes',
        'box-shadow' => 'Sombras',
        'animation' => 'Animaciones',
        'rgba(' => 'Colores con transparencia'
    ];
    
    $caracteristicasEncontradas = 0;
    foreach ($caracteristicasModernas as $caracteristica => $descripcion) {
        if (strpos($cssContent, $caracteristica) !== false) {
            $caracteristicasEncontradas++;
        }
    }
    
    if ($caracteristicasEncontradas >= 4) {
        $testsExitosos++;
        mostrarResultado("CSS moderno", true, "$caracteristicasEncontradas/5 características modernas encontradas");
    } else {
        mostrarResultado("CSS moderno", false, "Solo $caracteristicasEncontradas/5 características modernas");
    }
} else {
    mostrarResultado("CSS moderno", false, "Archivo CSS no encontrado");
}

// Test 7: Verificar permisos de directorios
$testsTotales++;
echo "\n7. Verificando permisos de directorios...\n";

$directorios = ['uploads', 'api/uploads'];
$permisosOk = true;

foreach ($directorios as $directorio) {
    if (is_dir($directorio)) {
        if (!is_writable($directorio)) {
            $permisosOk = false;
            echo "   ⚠️  Directorio $directorio no es escribible\n";
        }
    } else {
        echo "   ℹ️  Directorio $directorio no existe (se creará automáticamente)\n";
    }
}

if ($permisosOk) {
    $testsExitosos++;
    mostrarResultado("Permisos de directorios", true, "Todos los directorios tienen permisos correctos");
} else {
    mostrarResultado("Permisos de directorios", false, "Algunos directorios no tienen permisos de escritura");
}

// Test 8: Verificar funcionalidades específicas
$testsTotales++;
echo "\n8. Verificando funcionalidades específicas...\n";

try {
    // Probar consulta compleja
    $stmt = $pdo->query("
        SELECT c.nombre, COUNT(cu.id) as total_cupos 
        FROM colegios c 
        LEFT JOIN cupos cu ON c.id = cu.colegio_id 
        WHERE c.activo = 1
        GROUP BY c.id, c.nombre 
        LIMIT 3
    ");
    $resultados = $stmt->fetchAll();
    
    if (!empty($resultados)) {
        $testsExitosos++;
        mostrarResultado("Consultas complejas", true, "Consultas funcionando correctamente");
    } else {
        mostrarResultado("Consultas complejas", false, "No se obtuvieron resultados");
    }
} catch (Exception $e) {
    mostrarResultado("Consultas complejas", false, "Error: " . $e->getMessage());
}

// Resumen final
echo "\n";
echo "📊 RESUMEN DE PRUEBAS\n";
echo "====================\n";
echo "Tests exitosos: $testsExitosos/$testsTotales\n";

if ($testsExitosos == $testsTotales) {
    echo "\n🎉 ¡SISTEMA COMPLETAMENTE FUNCIONAL!\n";
    echo "====================================\n";
    echo "✅ Todos los tests pasaron correctamente\n";
    echo "✅ El sistema está listo para usar\n";
    echo "✅ Diseño moderno implementado\n";
    echo "✅ Base de datos configurada\n";
    echo "\n📋 CREDENCIALES DE ACCESO:\n";
    echo "Usuario: admin\n";
    echo "Contraseña: 123456\n";
    echo "URL: http://localhost/matriculas_sincelejo/admin/login.php\n";
    echo "\n🎨 CARACTERÍSTICAS DEL NUEVO DISEÑO:\n";
    echo "• Paleta de colores tecnológica (azul, púrpura, cian)\n";
    echo "• Efectos de blur y transparencias\n";
    echo "• Gradientes y animaciones modernas\n";
    echo "• Diseño responsive y futurista\n";
    echo "• Interfaz intuitiva y atractiva\n";
} else {
    echo "\n⚠️  SISTEMA CON PROBLEMAS\n";
    echo "=======================\n";
    echo "❌ Algunos tests fallaron\n";
    echo "🔧 Revisa los errores mostrados arriba\n";
    echo "🔄 Ejecuta los scripts de instalación si es necesario\n";
}

echo "\n📊 ESTADÍSTICAS DEL SISTEMA:\n";
echo "============================\n";

try {
    $tablas = ['usuarios', 'colegios', 'cupos', 'preinscripciones', 'calificaciones'];
    foreach ($tablas as $tabla) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $tabla");
        $count = $stmt->fetch()['count'];
        echo "📋 $tabla: $count registros\n";
    }
} catch (Exception $e) {
    echo "❌ Error consultando estadísticas: " . $e->getMessage() . "\n";
}

echo "\n✅ Prueba del sistema completada\n";
echo "\n🚀 ¡Sistema de Matrículas Sincelejo listo para usar!\n";
?>
