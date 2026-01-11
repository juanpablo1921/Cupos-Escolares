<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener datos de sesión
$user_id = $_SESSION['user_id'];
$nombre = $_SESSION['user_nombre'] ?? '';
$username = $_SESSION['username'] ?? '';
$email = $_SESSION['user_email'] ?? '';
$rol = $_SESSION['user_role'] ?? '';
$colegio_id = $_SESSION['colegio_id'] ?? null;
$colegio_nombre = '';
$mensaje = '';

// Si es admin de colegio, obtener el nombre del colegio
if ($rol === 'admin_colegio' && $colegio_id) {
    $row = getRow("SELECT nombre FROM colegios WHERE id = ?", [$colegio_id]);
    $colegio_nombre = $row ? $row['nombre'] : 'No asignado';
}

function rolLabel($rol) {
    switch ($rol) {
        case 'admin_secretaria': return 'Admin Secretaría';
        case 'admin_colegio': return 'Admin Colegio';
        default: return ucfirst($rol);
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_nombre = trim($_POST['nombre'] ?? $nombre);
    $nuevo_username = trim($_POST['username'] ?? $username);
    $nuevo_email = trim($_POST['email'] ?? $email);
    $nueva_contrasena = trim($_POST['nueva_contrasena'] ?? '');
    $errores = [];

    if ($rol === 'admin_secretaria') {
        if ($nuevo_nombre === '' || $nuevo_username === '' || $nuevo_email === '') {
            $errores[] = 'Todos los campos son obligatorios.';
        }
    } else {
        if ($nuevo_email === '') {
            $errores[] = 'El correo es obligatorio.';
        }
    }
    if ($nuevo_email && !isValidEmail($nuevo_email)) {
        $errores[] = 'El correo no es válido.';
    }
    if ($nueva_contrasena && strlen($nueva_contrasena) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }
    if (empty($errores)) {
        // Actualizar datos
        $params = [];
        $set = [];
        if ($rol === 'admin_secretaria') {
            $set[] = 'nombre = ?'; $params[] = $nuevo_nombre;
            $set[] = 'username = ?'; $params[] = $nuevo_username;
        }
        $set[] = 'email = ?'; $params[] = $nuevo_email;
        if ($nueva_contrasena) {
            $set[] = 'password = ?'; $params[] = hashPassword($nueva_contrasena);
        }
        $params[] = $user_id;
        $sql = "UPDATE usuarios SET ".implode(', ', $set)." WHERE id = ?";
        $ok = executeQuery($sql, $params);
        if ($ok) {
            $mensaje = '<div class="success">Datos actualizados correctamente. </div>';
            echo "<script>
                setTimeout(function() {
                    window.location.reload();
                }, 2000);
            </script>";
            // Actualizar sesión
            if ($rol === 'admin_secretaria') {
                $_SESSION['user_nombre'] = $nuevo_nombre;
                $_SESSION['username'] = $nuevo_username;
            }
            $_SESSION['user_email'] = $nuevo_email;
        } else {
            $mensaje = '<div class="error">Error al actualizar los datos.</div>';
        }
    } else {
        $mensaje = '<div class="error">' . implode('<br>', $errores) . '</div>';
    }
    // Refrescar datos para mostrar en el formulario
    $nombre = $_SESSION['user_nombre'];
    $username = $_SESSION['username'];
    $email = $_SESSION['user_email'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi Perfil</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/modern-style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            background-attachment: fixed;
            color: #f8fafc;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            margin: 0;
            min-height: 100vh;
            padding: 2rem;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(59, 130, 246, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(168, 85, 247, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(6, 182, 212, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }
        
        h1 {
            text-align: center;
            background: linear-gradient(135deg, #3b82f6, #a855f7, #06b6d4);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 3rem;
            text-shadow: 0 0 30px rgba(59, 130, 246, 0.3);
            animation: titleGlow 3s ease-in-out infinite alternate;
        }
        
        @keyframes titleGlow {
            0% {
                filter: drop-shadow(0 0 20px rgba(59, 130, 246, 0.3));
            }
            100% {
                filter: drop-shadow(0 0 30px rgba(168, 85, 247, 0.4));
            }
        }
        
        .perfil-box {
            max-width: 700px;
            margin: 2rem auto;
            background: rgba(30, 41, 59, 0.9);
            backdrop-filter: blur(20px);
            padding: 3rem;
            border-radius: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), 0 0 30px rgba(59, 130, 246, 0.3);
            border: 1px solid rgba(59, 130, 246, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .perfil-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #3b82f6, #a855f7, #06b6d4);
        }
        
        .perfil-box h2 {
            margin-bottom: 2.5rem;
            color: #f8fafc;
            font-size: 1.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 1rem;
            background: linear-gradient(135deg, #3b82f6, #a855f7);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .perfil-info label {
            font-weight: 600;
            margin-top: 1.5rem;
            color: #f8fafc;
            display: block;
            font-size: 0.95rem;
            margin-bottom: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .perfil-info input {
            width: 100%;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            border: 2px solid rgba(59, 130, 246, 0.3);
            border-radius: 1rem;
            font-size: 1rem;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(10px);
            color: #f8fafc;
            transition: all 0.3s ease;
            box-sizing: border-box;
            font-weight: 500;
        }
        
        .perfil-info input::placeholder {
            color: #94a3b8;
        }
        
        .perfil-info input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2), 0 0 20px rgba(59, 130, 246, 0.3);
            background: rgba(15, 23, 42, 0.9);
        }
        
        .perfil-info .readonly {
            background: rgba(51, 65, 85, 0.6);
            color: #94a3b8;
            border-color: rgba(59, 130, 246, 0.2);
            cursor: not-allowed;
        }
        
        .btn-save {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            border: none;
            padding: 1rem 2rem;
            border-radius: 1rem;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
        }
        
        .btn-save::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .btn-save:hover::before {
            left: 100%;
        }
        
        .btn-save:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(16, 185, 129, 0.4), 0 0 30px rgba(16, 185, 129, 0.3);
        }
        
        .btn-action {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: #fff;
            padding: 1rem 2rem;
            border-radius: 1rem;
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
            min-width: 180px;
            justify-content: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
        }
        
        .btn-action::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .btn-action:hover::before {
            left: 100%;
        }
        
        .btn-action:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(59, 130, 246, 0.4), 0 0 30px rgba(59, 130, 246, 0.3);
        }
        
        .success { 
            background: rgba(16, 185, 129, 0.1);
            color: #6ee7b7; 
            margin-bottom: 1.5rem; 
            padding: 1.25rem; 
            border-radius: 1rem; 
            border: 1px solid rgba(16, 185, 129, 0.3);
            font-weight: 600;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .error { 
            background: rgba(239, 68, 68, 0.1);
            color: #fca5a5; 
            margin-bottom: 1.5rem; 
            padding: 1.25rem; 
            border-radius: 1rem; 
            border: 1px solid rgba(239, 68, 68, 0.3);
            font-weight: 600;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .user-info-section {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(20px);
            padding: 2rem;
            border-radius: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(59, 130, 246, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .user-info-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #3b82f6, #a855f7);
        }
        
        .user-info-section h3 {
            color: #f8fafc;
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: linear-gradient(135deg, #3b82f6, #a855f7);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .info-item {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 1rem;
            border: 1px solid rgba(59, 130, 246, 0.2);
            transition: all 0.3s ease;
        }
        
        .info-item:hover {
            transform: translateY(-2px);
            border-color: rgba(59, 130, 246, 0.4);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.2);
        }
        
        .info-item strong {
            color: #94a3b8;
            font-size: 0.875rem;
            display: block;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        
        .info-item span {
            color: #f8fafc;
            font-weight: 600;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <h1>👤 Mi Perfil de Administrador</h1>
    <div class="perfil-box">
        <h2><i class="fas fa-user-circle"></i> Información de Usuario</h2>
        <?php echo $mensaje; ?>
        
        <!-- Sección de información actual -->
        <div class="user-info-section">
            <h3><i class="fas fa-info-circle"></i> Datos Actuales</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Rol de Usuario</strong>
                    <span><?php echo rolLabel($rol); ?></span>
                </div>
                <?php if ($rol === 'admin_colegio' && $colegio_nombre): ?>
                <div class="info-item">
                    <strong>Colegio Asignado</strong>
                    <span><?php echo htmlspecialchars($colegio_nombre); ?></span>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <strong>Estado</strong>
                    <span style="color: #16a34a; font-weight: 600;">✓ Activo</span>
                </div>
            </div>
        </div>
        
        <form method="post" class="perfil-info" autocomplete="off">
            <?php if ($rol === 'admin_secretaria'): ?>
                <label for="nombre">Nombre Completo</label>
                <input type="text" name="nombre" id="nombre" maxlength="100" required value="<?php echo htmlspecialchars($nombre); ?>" placeholder="Ingrese su nombre completo">
                
                <label for="username">Nombre de Usuario</label>
                <input type="text" name="username" id="username" maxlength="50" required value="<?php echo htmlspecialchars($username); ?>" placeholder="Ingrese el nombre de usuario">
            <?php else: ?>
                <label>Nombre Completo</label>
                <input type="text" value="<?php echo htmlspecialchars($nombre); ?>" class="readonly" readonly>
                
                <label>Nombre de Usuario</label>
                <input type="text" value="<?php echo htmlspecialchars($username); ?>" class="readonly" readonly>
            <?php endif; ?>
            
            <label for="email">Correo Electrónico</label>
            <input type="email" name="email" id="email" maxlength="100" required value="<?php echo htmlspecialchars($email); ?>" placeholder="ejemplo@correo.com">
            
            <label for="nueva_contrasena">Nueva Contraseña</label>
            <input type="password" name="nueva_contrasena" id="nueva_contrasena" maxlength="100" placeholder="Dejar en blanco para mantener la contraseña actual">
            
            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
                <a href="dashboard.php" class="btn-action">
                    <i class="fas fa-tachometer-alt"></i> Ir al Dashboard
                </a>
            </div>
        </form>
    </div>
</body>
</html> 