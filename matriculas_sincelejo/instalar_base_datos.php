<?php
/**
 * SCRIPT DE INSTALACIÓN AUTOMÁTICA
 * Sistema de Matrículas Sincelejo
 * 
 * Este script instala automáticamente la base de datos
 * y configura el sistema completo.
 */

// Configuración
$config = [
    'db_host' => 'localhost',
    'db_user' => 'root',
    'db_pass' => '',
    'db_name' => 'matriculas_sincelejo',
    'admin_username' => 'admin_secretaria',
    'admin_password' => 'admin123',
    'admin_email' => 'admin@sincelejo.edu.co'
];

echo "🚀 INICIANDO INSTALACIÓN DEL SISTEMA DE MATRÍCULAS SINCELEJO\n";
echo "============================================================\n\n";

// Función para mostrar mensajes
function mostrarMensaje($mensaje, $tipo = 'info') {
    $iconos = [
        'info' => 'ℹ️',
        'success' => '✅',
        'error' => '❌',
        'warning' => '⚠️'
    ];
    echo $iconos[$tipo] . " " . $mensaje . "\n";
}

// Función para conectar a MySQL sin base de datos específica
function conectarMySQL($host, $user, $pass) {
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        return $pdo;
    } catch (PDOException $e) {
        mostrarMensaje("Error conectando a MySQL: " . $e->getMessage(), 'error');
        return false;
    }
}

// Función para conectar a la base de datos específica
function conectarBaseDatos($host, $user, $pass, $dbname) {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        return $pdo;
    } catch (PDOException $e) {
        mostrarMensaje("Error conectando a la base de datos: " . $e->getMessage(), 'error');
        return false;
    }
}

// Paso 1: Verificar conexión a MySQL
mostrarMensaje("Verificando conexión a MySQL...", 'info');
$pdo = conectarMySQL($config['db_host'], $config['db_user'], $config['db_pass']);

if (!$pdo) {
    mostrarMensaje("No se pudo conectar a MySQL. Verifica la configuración.", 'error');
    exit(1);
}

mostrarMensaje("Conexión a MySQL exitosa", 'success');

// Paso 2: Crear base de datos si no existe
mostrarMensaje("Creando base de datos...", 'info');
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['db_name']}` 
                DEFAULT CHARACTER SET utf8mb4 
                COLLATE utf8mb4_unicode_ci");
    mostrarMensaje("Base de datos '{$config['db_name']}' creada/verificada", 'success');
} catch (PDOException $e) {
    mostrarMensaje("Error creando base de datos: " . $e->getMessage(), 'error');
    exit(1);
}

// Paso 3: Conectar a la base de datos específica
$pdo = conectarBaseDatos($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
if (!$pdo) {
    exit(1);
}

// Paso 4: Leer y ejecutar el script SQL
mostrarMensaje("Ejecutando script de instalación...", 'info');

$sqlFile = 'database_schema.sql';
if (!file_exists($sqlFile)) {
    mostrarMensaje("No se encontró el archivo $sqlFile", 'error');
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false) {
    mostrarMensaje("Error leyendo el archivo SQL", 'error');
    exit(1);
}

// Dividir el script en consultas individuales
$queries = array_filter(array_map('trim', explode(';', $sql)));

$ejecutadas = 0;
$errores = 0;

foreach ($queries as $query) {
    if (empty($query) || strpos($query, '--') === 0) {
        continue;
    }
    
    try {
        $pdo->exec($query);
        $ejecutadas++;
    } catch (PDOException $e) {
        $errores++;
        mostrarMensaje("Error en consulta: " . $e->getMessage(), 'warning');
    }
}

mostrarMensaje("Consultas ejecutadas: $ejecutadas, Errores: $errores", 'info');

// Paso 5: Verificar que las tablas se crearon correctamente
mostrarMensaje("Verificando estructura de la base de datos...", 'info');

$tablasEsperadas = ['usuarios', 'colegios', 'cupos', 'preinscripciones', 'calificaciones', 'password_resets'];
$tablasExistentes = [];

try {
    $stmt = $pdo->query("SHOW TABLES");
    $tablasExistentes = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    mostrarMensaje("Error verificando tablas: " . $e->getMessage(), 'error');
}

$tablasFaltantes = array_diff($tablasEsperadas, $tablasExistentes);

if (empty($tablasFaltantes)) {
    mostrarMensaje("Todas las tablas se crearon correctamente", 'success');
} else {
    mostrarMensaje("Faltan las siguientes tablas: " . implode(', ', $tablasFaltantes), 'warning');
}

// Paso 6: Insertar datos de ejemplo
mostrarMensaje("Insertando datos de ejemplo...", 'info');

// Verificar si ya existen datos
$stmt = $pdo->query("SELECT COUNT(*) as count FROM usuarios");
$usuariosExistentes = $stmt->fetch()['count'];

if ($usuariosExistentes > 0) {
    mostrarMensaje("Ya existen datos en la base de datos. Saltando inserción de datos de ejemplo.", 'warning');
} else {
    // Insertar usuario administrador
    $adminPassword = password_hash($config['admin_password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, email, nombre, rol, activo) VALUES (?, ?, ?, ?, 'admin_secretaria', 1)");
        $stmt->execute([$config['admin_username'], $adminPassword, $config['admin_email'], 'Administrador Secretaría']);
        mostrarMensaje("Usuario administrador creado", 'success');
    } catch (PDOException $e) {
        mostrarMensaje("Error creando usuario administrador: " . $e->getMessage(), 'error');
    }
}

// Paso 7: Verificar instalación
mostrarMensaje("Verificando instalación...", 'info');

$verificaciones = [
    'usuarios' => "SELECT COUNT(*) as count FROM usuarios",
    'colegios' => "SELECT COUNT(*) as count FROM colegios",
    'cupos' => "SELECT COUNT(*) as count FROM cupos"
];

foreach ($verificaciones as $tabla => $query) {
    try {
        $stmt = $pdo->query($query);
        $count = $stmt->fetch()['count'];
        mostrarMensaje("$tabla: $count registros", 'info');
    } catch (PDOException $e) {
        mostrarMensaje("Error verificando $tabla: " . $e->getMessage(), 'error');
    }
}

// Paso 8: Mostrar información de acceso
echo "\n";
echo "🎉 ¡INSTALACIÓN COMPLETADA EXITOSAMENTE!\n";
echo "========================================\n\n";
echo "📋 INFORMACIÓN DE ACCESO:\n";
echo "-------------------------\n";
echo "Usuario: " . $config['admin_username'] . "\n";
echo "Contraseña: " . $config['admin_password'] . "\n";
echo "Email: " . $config['admin_email'] . "\n\n";

echo "🌐 URLS DEL SISTEMA:\n";
echo "-------------------\n";
echo "Panel Administrativo: http://localhost/matriculas_sincelejo/admin/login.php\n";
echo "Panel Visitante: http://localhost/matriculas_sincelejo/dashboard_visitante.php\n";
echo "API: http://localhost/matriculas_sincelejo/api/\n\n";

echo "📁 ARCHIVOS IMPORTANTES:\n";
echo "------------------------\n";
echo "Configuración BD: config/database.php\n";
echo "Script SQL: database_schema.sql\n";
echo "Logs de error: Revisar logs de PHP/MySQL\n\n";

echo "⚠️  RECOMENDACIONES:\n";
echo "-------------------\n";
echo "1. Cambiar la contraseña del administrador después del primer login\n";
echo "2. Configurar el servidor de correo en config/smtp.php\n";
echo "3. Revisar los permisos de los archivos de uploads/\n";
echo "4. Hacer backup regular de la base de datos\n\n";

echo "✅ ¡Sistema listo para usar!\n";
?>

