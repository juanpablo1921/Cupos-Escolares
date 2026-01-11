<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Si ya está autenticado, redirigir según su rol
if (isAuthenticated()) {
    $role = $_SESSION['user_role'];
    if ($role === 'visitante') {
        redirect('dashboard_visitante.php');
    } else {
        redirect('admin/dashboard.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Por favor completa todos los campos';
    } else {
        // Buscar usuario por email (solo visitantes)
        $sql = "SELECT * FROM usuarios WHERE email = ? AND rol = 'visitante'";
        $user = getRow($sql, [$email]);
        
        if ($user) {
            if (!$user['activo']) {
                $error = 'Tu cuenta ha sido desactivada. Si crees que se trata de un error, por favor contacta al administrador del sistema.';
            } elseif (verifyPassword($password, $user['password'])) {
                // Crear sesión
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['rol'];
                $_SESSION['user_nombre'] = $user['nombre'];
                $_SESSION['user_email'] = $user['email'];
                redirect('dashboard_visitante.php');
            } else {
                $error = 'Email o contraseña incorrectos';
            }
        } else {
            $error = 'Email o contraseña incorrectos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Sistema de Matrículas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem;
        }
        
        .login-card {
            background: white;
            padding: 3rem;
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
            position: relative;
            overflow: hidden;
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .login-header i {
            font-size: 3.5rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }
        
        .login-header h1 {
            color: #2d3748;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        .login-header p {
            color: #718096;
            font-size: 1rem;
        }
        
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-group label {
            font-weight: 600;
            color: #2d3748;
            font-size: 0.9rem;
        }
        
        .form-group input {
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 1rem;
            border: none;
            border-radius: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 1rem;
            border-radius: 0.75rem;
            border: 1px solid #feb2b2;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        
        .links-section {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .links-section a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .links-section a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .register-link {
            margin-top: 1rem;
        }
        
        .admin-link {
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }
        
        .forgot-password {
            text-align: center;
            margin-top: 1rem;
        }
        
        .forgot-password a {
            color: #667eea;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }
        
        .forgot-password a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .admin-link a {
            color: #718096;
        }
        
        .admin-link a:hover {
            color: #4a5568;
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

    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-user-graduate"></i>
                <h1>Acceso de Visitantes</h1>
                <p>Sistema de Matrículas Sincelejo</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form class="login-form" method="POST">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required placeholder="tu@email.com">
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required placeholder="Tu contraseña">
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
            
            <div class="links-section">
                <div class="register-link">
                    <a href="registro_visitante.php">
                        <i class="fas fa-user-plus"></i>
                        ¿No tienes cuenta? Regístrate aquí
                    </a>
                </div>
                
                <div class="admin-link">
                    <a href="admin/login.php">
                        <i class="fas fa-cog"></i>
                        Acceso Administrativo
                    </a>
                </div>
                
                <div class="admin-link">
                    <a href="index.php">
                        <i class="fas fa-home"></i>
                        Volver al inicio
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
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
    
    // Loader para botones de iniciar sesión
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) {
            loader.classList.remove('hide');
        }
        setTimeout(function() {
            if (loader) loader.classList.add('hide');
        }, 4000);
    }
    
    // Iniciar sesión
    Array.from(document.querySelectorAll('.btn-login')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    </script>
</body>
</html> 