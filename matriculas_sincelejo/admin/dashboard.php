<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('login.php');
}

// Obtener estadísticas
$stats = getDashboardStats();
$userRole = $_SESSION['user_role'];
$userNombre = $_SESSION['user_nombre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Panel Administrativo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <style>
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: var(--dark-color);
            color: white;
            padding: 1rem;
        }
        
        .sidebar-header {
            text-align: center;
            padding: 1rem 0;
            border-bottom: 1px solid #374151;
            margin-bottom: 1rem;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem;
            color: #cbd5e1;
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: var(--primary-color);
            color: white;
        }
        
        .main-content {
            flex: 1;
            padding: 2rem;
            background: var(--light-color);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: var(--shadow);
        }
        
        .stat-card h3 {
            color: var(--secondary-color);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
        }
        
        .stat-card .value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        .stat-card .icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .content-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .section-card {
            background: white;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: var(--shadow);
        }
        
        .section-card h3 {
            margin-bottom: 1rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #475569;
        }
        
        .logout-btn {
            background: #ef4444;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
        }
        
        .logout-btn:hover {
            background: #dc2626;
        }
        
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
            }
            
            .content-sections {
                grid-template-columns: 1fr;
            }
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
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-graduation-cap" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h3>Panel Admin</h3>
                <p>Sistema de Matrículas</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a></li>
                <li><a href="colegios.php">
                    <i class="fas fa-school"></i>
                    Colegios
                </a></li>
                <?php if ($userRole === 'admin_colegio'): ?>
                <li><a href="cupos.php">
                    <i class="fas fa-users"></i>
                    Cupos
                </a></li>
                <?php endif; ?>
                <li><a href="preinscripciones.php">
                    <i class="fas fa-file-alt"></i>
                    Preinscripciones
                </a></li>
                <?php if ($userRole === 'admin_secretaria'): ?>
                <li><a href="usuarios.php">
                    <i class="fas fa-user-cog"></i>
                    Usuarios
                </a></li>
                <li><a href="reportes.php">
                    <i class="fas fa-chart-bar"></i>
                    Reportes
                </a></li>
                <?php endif; ?>
                <li><a href="perfil.php">
                    <i class="fas fa-user"></i>
                    Mi Perfil
                </a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div>
                    <h1>Dashboard</h1>
                    <p>Bienvenido, <?php echo $userNombre; ?></p>
                </div>
                <div class="user-info">
                    <span><?php echo ucfirst($userRole); ?></span>
                    <a href="../logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Cerrar Sesión
                    </a>
                </div>
            </div>
            
            <!-- Estadísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-school"></i>
                    </div>
                    <h3>Total Colegios</h3>
                    <div class="value"><?php echo $stats['total_colegios']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h3>Preinscripciones</h3>
                    <div class="value"><?php echo $stats['total_preinscripciones']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Pendientes</h3>
                    <div class="value"><?php echo $stats['preinscripciones_pendientes']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Cupos Disponibles</h3>
                    <div class="value"><?php echo $stats['cupos_disponibles']; ?></div>
                </div>
            </div>
            
            <!-- Secciones de Acción -->
            <div class="content-sections">
                <div class="section-card">
                    <h3>
                        <i class="fas fa-school"></i>
                        Gestión de Colegios
                    </h3>
                    <p>Administra la información de las instituciones educativas.</p>
                    <div style="margin-top: 1rem;">
                        <a href="colegios.php" class="btn btn-primary">
                            <i class="fas fa-edit"></i>
                            Gestionar Colegios
                        </a>
                    </div>
                </div>
                <?php if ($userRole === 'admin_colegio'): ?>
                <div class="section-card">
                    <h3>
                        <i class="fas fa-users"></i>
                        Gestión de Cupos
                    </h3>
                    <p>Actualiza la disponibilidad de cupos por colegio y grado.</p>
                    <div style="margin-top: 1rem;">
                        <a href="cupos.php" class="btn btn-primary">
                            <i class="fas fa-edit"></i>
                            Gestionar Cupos
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="section-card">
                    <h3>
                        <i class="fas fa-file-alt"></i>
                        Preinscripciones
                    </h3>
                    <p>Revisa y gestiona las solicitudes de preinscripción.</p>
                    <div style="margin-top: 1rem;">
                        <a href="preinscripciones.php" class="btn btn-primary">
                            <i class="fas fa-eye"></i>
                            Ver Preinscripciones
                        </a>
                    </div>
                </div>
                
                <?php if ($userRole === 'admin_secretaria'): ?>
                <div class="section-card">
                    <h3>
                        <i class="fas fa-chart-bar"></i>
                        Reportes
                    </h3>
                    <p>Genera reportes y estadísticas del sistema.</p>
                    <div style="margin-top: 1rem;">
                        <a href="reportes.php" class="btn btn-primary">
                            <i class="fas fa-download"></i>
                            Generar Reportes
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <div class="section-card">
                    <h3>
                        <i class="fas fa-user"></i>
                        Mi Perfil
                    </h3>
                    <p>Actualiza tu información personal y contraseña.</p>
                    <div style="margin-top: 1rem;">
                        <a href="perfil.php" class="btn btn-secondary">
                            <i class="fas fa-edit"></i>
                            Editar Perfil
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Actualizar estadísticas en tiempo real
        function updateStats() {
            fetch('../api/dashboard.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Actualizar valores en las tarjetas
                        document.querySelectorAll('.stat-card .value').forEach((el, index) => {
                            const values = [
                                data.stats.total_colegios,
                                data.stats.total_preinscripciones,
                                data.stats.preinscripciones_pendientes,
                                data.stats.cupos_disponibles
                            ];
                            if (values[index] !== undefined) {
                                el.textContent = values[index];
                            }
                        });
                    }
                })
                .catch(error => console.error('Error actualizando estadísticas:', error));
        }
        
        // Actualizar cada 30 segundos
        setInterval(updateStats, 30000);
    </script>
    <script>
    // Ocultar loader al cargar la página
    window.addEventListener('DOMContentLoaded', function() {
        var loader = document.getElementById('global-loader');
        if (loader) loader.classList.add('hide');
    });
    // Loader para botones de editar, eliminar, cerrar sesión e iniciar sesión
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) {
            loader.classList.remove('hide');
        }
        setTimeout(function() {
            if (loader) loader.classList.add('hide');
        }, 4000);
    }
    // Editar
    Array.from(document.querySelectorAll('.btn-edit')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    // Eliminar
    Array.from(document.querySelectorAll('.btn-delete')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    // Cerrar sesión
    Array.from(document.querySelectorAll('a.logout-btn')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    // Iniciar sesión (si hay botón en esta página)
    Array.from(document.querySelectorAll('.btn-login')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    </script>
</body>
</html> 