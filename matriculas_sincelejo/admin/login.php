<?php
session_start();
require_once '../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Si ya está autenticado, redirigir según el rol
if (isAuthenticated()) {
    $role = $_SESSION['user_role'];
    if ($role === 'visitante') {
        redirect('../dashboard_visitante.php');
    } else {
    redirect('dashboard.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Por favor completa todos los campos';
    } else {
        // Buscar usuario administrador (sin importar si está activo)
        $sql = "SELECT * FROM usuarios WHERE username = ? AND rol IN ('admin_colegio', 'admin_secretaria')";
        $user = getRow($sql, [$username]);
        if ($user) {
            if (!$user['activo']) {
                $error = 'Tu cuenta ha sido desactivada. Si crees que se trata de un error, por favor contacta al administrador del sistema.';
            } elseif (verifyPassword($password, $user['password'])) {
            // Crear sesión
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['rol'];
            $_SESSION['user_nombre'] = $user['nombre'];
            $_SESSION['colegio_id'] = $user['colegio_id'];
            redirect('dashboard.php');
            } else {
                $error = 'Usuario o contraseña incorrectos';
            }
        } else {
            $error = 'Usuario o contraseña incorrectos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Panel Administrativo</title>
    <link rel="stylesheet" href="../assets/css/modern-style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            background-attachment: fixed;
            min-height: 100vh;
            overflow: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(59, 130, 246, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(168, 85, 247, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(6, 182, 212, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }
        
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            position: relative;
            z-index: 1;
        }
        
        .login-card {
            background: rgba(30, 41, 59, 0.9);
            backdrop-filter: blur(20px);
            padding: 3rem;
            border-radius: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), 0 0 30px rgba(59, 130, 246, 0.3);
            width: 100%;
            max-width: 450px;
            border: 1px solid rgba(59, 130, 246, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #3b82f6, #a855f7, #06b6d4);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .login-header i {
            font-size: 4rem;
            background: linear-gradient(135deg, #3b82f6, #a855f7, #06b6d4);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1.5rem;
            display: block;
            animation: pulse 2s infinite;
        }
        
        .login-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #3b82f6, #a855f7);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }
        
        .login-header p {
            color: #cbd5e1;
            font-size: 1.1rem;
            font-weight: 500;
        }
        
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .form-group label {
            font-weight: 600;
            color: #f8fafc;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input {
            padding: 1rem 1.25rem;
            border: 2px solid rgba(59, 130, 246, 0.3);
            border-radius: 1rem;
            font-size: 1rem;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(10px);
            color: #f8fafc;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .form-group input::placeholder {
            color: #94a3b8;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2), 0 0 20px rgba(59, 130, 246, 0.3);
            background: rgba(15, 23, 42, 0.9);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: #ffffff;
            padding: 1rem 2rem;
            border: none;
            border-radius: 1rem;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
        }
        
        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .btn-login:hover::before {
            left: 100%;
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(59, 130, 246, 0.4), 0 0 30px rgba(59, 130, 246, 0.3);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .error-message {
            background: rgba(239, 68, 68, 0.1);
            color: #fca5a5;
            padding: 1rem 1.25rem;
            border-radius: 1rem;
            border: 1px solid rgba(239, 68, 68, 0.3);
            margin-bottom: 1.5rem;
            font-weight: 500;
            backdrop-filter: blur(10px);
        }
        
        .back-link {
            text-align: center;
            margin-top: 2rem;
        }
        
        .back-link a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .back-link a:hover {
            color: #60a5fa;
            transform: translateX(-3px);
        }
        
        .forgot-password {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .forgot-password a {
            color: #a855f7;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .forgot-password a:hover {
            color: #c084fc;
            transform: translateY(-2px);
        }
        
        /* Estilos mejorados para el loader */
        .global-loader {
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(20px);
        }
        
        .loader-text {
            color: #f8fafc;
            font-size: 1.2rem;
            font-weight: 700;
            margin-top: 1.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .loader-animation span {
            background: linear-gradient(135deg, #3b82f6, #a855f7);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }
        
        /* Animaciones */
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-card {
            animation: fadeInUp 0.8s ease-out;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .login-container {
                padding: 1rem;
            }
            
            .login-card {
                padding: 2rem;
                max-width: 100%;
            }
            
            .login-header h1 {
                font-size: 2rem;
            }
            
            .login-header i {
                font-size: 3rem;
            }
        }
    </style>
</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader" style="display: none;">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
        <div class="loader-text">Iniciando sesión...</div>
    </div>
    <!-- Fin Loader -->

    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-graduation-cap"></i>
                <h1>Panel Administrativo</h1>
                <p>Sistema de Matrículas Sincelejo</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form class="login-form" method="POST">
                <div class="form-group">
                    <label for="username">Usuario:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    Iniciar Sesión
                </button>
            </form>
            
            <div class="forgot-password">
                <a href="recuperar_password.php">
                    <i class="fas fa-key"></i>
                    ¿Olvidaste tu contraseña?
                </a>
            </div>
            
            <div class="back-link">
                <a href="../index.php">
                    <i class="fas fa-arrow-left"></i>
                    Volver al sitio principal
                </a>
            </div>
        </div>
    </div>
    <script>
    // Ocultar loader al cargar la página
    window.addEventListener('DOMContentLoaded', function() {
        var loader = document.getElementById('global-loader');
        if (loader) {
            loader.classList.add('hide');
            loader.style.display = 'none';
        }
    });
    
    // Función para mostrar el loader
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) {
            loader.classList.remove('hide');
            loader.style.display = 'flex';
            
            // Ocultar el loader después de 6 segundos
            setTimeout(function() {
                if (loader) {
                    loader.classList.add('hide');
                    setTimeout(function() {
                        loader.style.display = 'none';
                    }, 600);
                }
            }, 6000);
        }
    }
    
    // Mostrar loader inmediatamente al hacer clic en el botón de iniciar sesión
    document.querySelector('.btn-login').addEventListener('click', function(e) {
        showLoader();
    });
    
    // Mostrar loader también al enviar el formulario (por si acaso)
    document.querySelector('.login-form').addEventListener('submit', function(e) {
        showLoader();
    });
    
    // Cerrar sesión (si hay botones de logout en esta página)
    Array.from(document.querySelectorAll('a.logout-btn')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    </script>
</body>
</html> 