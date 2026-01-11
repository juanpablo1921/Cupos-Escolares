<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Asegurar codificación UTF-8
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

// Verificar autenticación y rol
if (!isAuthenticated() || $_SESSION['user_role'] !== 'visitante') {
    redirect('login_visitante.php');
}

$user = [
    'id' => $_SESSION['user_id'],
    'nombre' => $_SESSION['user_nombre'],
    'email' => $_SESSION['user_email']
];

// Obtener preinscripciones del usuario
$sql = "SELECT p.*, c.nombre as colegio_nombre 
        FROM preinscripciones p 
        JOIN colegios c ON p.colegio_id = c.id 
        WHERE p.email_acudiente = ? 
        ORDER BY p.fecha_solicitud DESC";
$preinscripciones = getRows($sql, [$user['email']]);

// Obtener estadísticas del usuario
$sql = "SELECT 
            COUNT(*) as total_preinscripciones,
            SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado = 'aprobada' THEN 1 ELSE 0 END) as aprobadas,
            SUM(CASE WHEN estado = 'rechazada' THEN 1 ELSE 0 END) as rechazadas
        FROM preinscripciones 
        WHERE email_acudiente = ?";
$stats = getRow($sql, [$user['email']]);

// Obtener preinscripciones de las últimas 24 horas para el límite
$sql24h = "SELECT COUNT(*) as total_24h FROM preinscripciones WHERE email_acudiente = ? AND fecha_solicitud >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$stats24h = getRow($sql24h, [$user['email']]);

// Calcular cuándo se podrá hacer la próxima preinscripción
$puedeHacerPreinscripcion = $stats24h['total_24h'] < 2;
$preinscripcionesRestantes = 2 - $stats24h['total_24h'];

if (!$puedeHacerPreinscripcion) {
    $sqlNext = "SELECT fecha_solicitud FROM preinscripciones WHERE email_acudiente = ? ORDER BY fecha_solicitud DESC LIMIT 1";
    $lastPreinscripcion = getRow($sqlNext, [$user['email']]);
    
    if ($lastPreinscripcion) {
        $nextAvailable = date('Y-m-d H:i:s', strtotime($lastPreinscripcion['fecha_solicitud']) + 86400); // 24 horas
        $timeRemaining = strtotime($nextAvailable) - time();
        $hoursRemaining = floor($timeRemaining / 3600);
        $minutesRemaining = floor(($timeRemaining % 3600) / 60);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - Sistema de Matrículas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    <style>
        .dashboard-container { min-height: 100vh; background: #f7fafc; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 0; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 1rem; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 1.5rem; margin: 0; }
        .user-info { display: flex; align-items: center; gap: 1rem; }
        .user-avatar { width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; text-decoration: none; transition: background 0.3s ease; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }
        .main-content { max-width: 1200px; margin: 0 auto; padding: 2rem 1rem; }
        .actions-section { background: white; padding: 2rem; border-radius: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .actions-section h3 { color: #2d3748; margin-bottom: 1.5rem; }
        .actions-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .action-btn { display: flex; align-items: center; gap: 0.75rem; padding: 1rem; background: #f7fafc; border: 2px solid #e2e8f0; border-radius: 0.75rem; text-decoration: none; color: #2d3748; transition: all 0.3s ease; cursor:pointer; }
        .action-btn:hover { background: #667eea; color: white; border-color: #667eea; transform: translateY(-2px); }
        .action-btn i { font-size: 1.2rem; }
        .section-panel { display: none; background: white; padding: 2rem; border-radius: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .section-panel.active { display: block; }
        .volver-btn { background: #718096; color: white; border: none; border-radius: 0.5rem; padding: 0.5rem 1.2rem; margin-bottom: 1rem; cursor: pointer; }
        .volver-btn i { margin-right: 0.5rem; }
        /* ...otros estilos existentes... */
        .btn-perfil-header:hover {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }
    </style>
</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>
    <!-- Fin Loader -->

    <div class="dashboard-container">
        <header class="header">
            <div class="header-content">
                <h1>
                    <i class="fas fa-user-graduate"></i>
                    Bienvenido usuario 
                </h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <div><?php echo htmlspecialchars($user['nombre']); ?></div>
                        <small><?php echo htmlspecialchars($user['email']); ?></small>
                    </div>
                    <button id="btn-ir-perfil" class="btn-action btn-perfil-header" title="Editar perfil" style="background:transparent;color:#2563eb;padding:0.4rem 0.7rem;border-radius:50%;margin-left:0.7rem;display:flex;align-items:center;justify-content:center;border:2px solid #2563eb;transition:background 0.2s, color 0.2s, border 0.2s;font-size:1.2rem;box-shadow:none;">
                        <i class="fas fa-user-edit"></i>
                    </button>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Cerrar Sesión
                    </a>
                </div>
            </div>
        </header>

        <main class="main-content">
            <section class="actions-section">
                <h3>Acciones Rápidas</h3>
                <div class="actions-grid">
                    <button class="action-btn" data-section="inicio">
                        <i class="fas fa-home"></i>
                        <span>Inicio</span>
                    </button>
                    <button class="action-btn" data-section="colegios">
                        <i class="fas fa-school"></i>
                        <span>Ver Colegios</span>
                    </button>
                    <!-- Botón de cupos eliminado - los usuarios logueados no necesitan consultar cupos -->
                    <button class="action-btn" data-section="preinscripcion">
                        <i class="fas fa-plus-circle"></i>
                        <span>Nueva Preinscripción</span>
                    </button>
                    <button class="action-btn" data-section="chatbot">
                        <i class="fas fa-comments"></i>
                        <span>Chat de Ayuda</span>
                    </button>
                    <button class="action-btn" data-section="perfil">
                        <i class="fas fa-user"></i>
                        <span>Mi Perfil</span>
                    </button>
                </div>
            </section>

            <!-- Sección de bienvenida/estadísticas -->
            <section id="section-inicio" class="section-panel active">
                <?php include 'dashboard_visitante_inicio.php'; ?>
            </section>

            <!-- Sección de colegios -->
            <section id="section-colegios" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <?php include 'dashboard_visitante_colegios.php'; ?>
            </section>

            <!-- Sección de cupos eliminada - los usuarios logueados no necesitan consultar cupos -->

            <!-- Sección de preinscripción -->
            <section id="section-preinscripcion" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <?php include 'dashboard_visitante_preinscripcion.php'; ?>
            </section>

            <!-- Sección de chatbot -->
            <section id="section-chatbot" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <?php include 'dashboard_visitante_chatbot.php'; ?>
            </section>

            <!-- Sección de perfil de usuario -->
            <section id="section-perfil" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <?php include 'dashboard_visitante_perfil.php'; ?>
            </section>
        </main>
    </div>

    <script>
    // Navegación interna de secciones
    document.querySelectorAll('.action-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const section = this.getAttribute('data-section');
            document.querySelectorAll('.section-panel').forEach(sec => sec.classList.remove('active'));
            document.getElementById('section-' + section).classList.add('active');
            // Si es la sección de preinscripción, actualizar grados
            if (section === 'preinscripcion' && typeof actualizarGradosPreinscripcion === 'function') {
                actualizarGradosPreinscripcion();
            }
        });
    });
    document.querySelectorAll('.volver-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const section = this.getAttribute('data-section');
            document.querySelectorAll('.section-panel').forEach(sec => sec.classList.remove('active'));
            document.getElementById('section-' + section).classList.add('active');
        });
    });

    // Ocultar loader global cuando la página termine de cargar
    window.addEventListener('load', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hide');
            }, 500);
        }
    });

    // También ocultar el loader si el DOM ya está listo
    document.addEventListener('DOMContentLoaded', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hide');
            }, 500);
        }
    });

    document.getElementById('btn-ir-perfil').addEventListener('click', function() {
        document.querySelectorAll('.section-panel').forEach(sec => sec.classList.remove('active'));
        document.getElementById('section-perfil').classList.add('active');
    });
    </script>
</body>
</html> 