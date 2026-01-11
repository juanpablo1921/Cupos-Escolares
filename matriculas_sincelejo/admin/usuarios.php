<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin_secretaria', 'admin_colegio'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener usuarios según el rol (solo administradores, no visitantes)
if ($_SESSION['user_role'] === 'admin_secretaria') {
    // El super admin ve todos los usuarios excepto a sí mismo
    $sql = "SELECT u.id, u.nombre, u.username, u.rol, u.activo, u.colegio_id, c.nombre as colegio_nombre 
            FROM usuarios u 
            LEFT JOIN colegios c ON u.colegio_id = c.id 
            WHERE u.rol IN ('admin_colegio', 'admin_secretaria')
            AND u.id != ?
            ORDER BY u.nombre";
    $usuarios = getRows($sql, [$_SESSION['user_id']]);
} else {
    // admin_colegio solo ve usuarios administradores de su colegio
    $sql = "SELECT u.id, u.nombre, u.username, u.rol, u.activo, u.colegio_id, c.nombre as colegio_nombre 
            FROM usuarios u 
            LEFT JOIN colegios c ON u.colegio_id = c.id 
            WHERE u.colegio_id = ? AND u.rol IN ('admin_colegio', 'admin_secretaria')
            ORDER BY u.nombre";
    $usuarios = getRows($sql, [$_SESSION['colegio_id']]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #f8fafc;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        h1 {
            color: #f1f5f9;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .usuarios-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 2rem; 
            background: #ffffff; 
            border-radius: 1.2rem; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            overflow: hidden;
        }
        
        .usuarios-table th, .usuarios-table td { 
            padding: 1rem 1.2rem; 
            border-bottom: 1px solid #e2e8f0; 
            text-align: left; 
        }
        
        .usuarios-table th { 
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); 
            color: #ffffff; 
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .usuarios-table tr:last-child td { 
            border-bottom: none; 
        }
        
        .usuarios-table tr:hover {
            background: #f8fafc;
            transition: background 0.2s ease;
        }
        
        .usuarios-table td {
            color: #374151;
            font-weight: 500;
        }
        
        .actions { 
            display: flex; 
            gap: 0.75rem; 
        }
        
        .btn-action { 
            padding: 0.5rem 0.8rem; 
            border: none; 
            border-radius: 0.5rem; 
            cursor: pointer; 
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .btn-edit { 
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); 
            color: #ffffff; 
        }
        
        .btn-edit:hover { 
            background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(245,158,11,0.3);
        }
        
        .btn-delete { 
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); 
            color: #ffffff; 
        }
        
        .btn-delete:hover { 
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(239,68,68,0.3);
        }
        
        .estado-activo { 
            background: linear-gradient(135deg, #16a34a 0%, #059669 100%);
            color: #ffffff; 
            padding: 0.4rem 0.8rem;
            border-radius: 1rem;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(22,163,74,0.2);
        }
        
        .estado-inactivo { 
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: #ffffff; 
            padding: 0.4rem 0.8rem;
            border-radius: 1rem;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(239,68,68,0.2);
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
    <h1>Gestión de Usuarios Administradores</h1>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="dashboard.php" class="btn-action" style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;box-shadow:0 4px 12px rgba(37,99,235,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(37,99,235,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(37,99,235,0.25)'">Ir al Dashboard</a>
    </div>
    <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
    <div style="margin:1.5rem 0;">
        <a href="crear_usuario_debug.php" class="btn-action btn-add" style="background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;box-shadow:0 4px 12px rgba(245,158,11,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(245,158,11,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(245,158,11,0.25)'">🔧 Debug - Crear Usuario</a>
    </div>
    <?php endif; ?>
    <table class="usuarios-table">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Colegio asignado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['nombre']); ?></td>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo ucfirst($u['rol']); ?></td>
                <td><?php echo $u['activo'] ? '<span class="estado-activo">Activo</span>' : '<span class="estado-inactivo">Inactivo</span>'; ?></td>
                <td><?php echo $u['colegio_nombre'] ? htmlspecialchars($u['colegio_nombre']) : 'No asignado'; ?></td>
                <td class="actions">
                    <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
                        <a href="editar_usuario.php?id=<?php echo $u['id']; ?>" class="btn-action btn-edit" title="Editar">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button class="btn-action btn-delete" title="Eliminar" onclick="alert('Funcionalidad de eliminar próximamente')">
                            <i class="fas fa-trash"></i>
                        </button>
                    <?php else: ?>
                        <span style="color: #6b7280;">Solo vista</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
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