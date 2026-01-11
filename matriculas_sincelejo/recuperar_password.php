<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Si ya estÃ¡ autenticado, redirigir
if (isAuthenticated()) {
    $role = $_SESSION['user_role'];
    if ($role === 'visitante') {
        redirect('dashboard_visitante.php');
    } else {
        redirect('admin/dashboard.php');
    }
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput($_POST['email']);
    
    if (empty($email)) {
        $error = 'Por favor ingresa tu email';
    } else {
        // Verificar que el email existe y es un visitante
        $sql = "SELECT id, nombre, email FROM usuarios WHERE email = ? AND rol = 'visitante' AND activo = 1";
        $user = getRow($sql, [$email]);
        
        if ($user) {
            // Generar token Ãºnico
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Guardar token en la base de datos
            $sql = "INSERT INTO password_resets (email, token, expires_at, created_at) VALUES (?, ?, ?, NOW())";
            $result = executeQuery($sql, [$email, $token, $expires]);
            
            if ($result) {
                // Enviar email con el enlace de recuperaciÃ³n
                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
                
                $subject = "RecuperaciÃ³n de ContraseÃ±a - Sistema de MatrÃ­culas Sincelejo";
                $message_html = "
                <html>
                <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                        <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; text-align: center;'>
                            <h1 style='margin: 0;'>ðŸ” RecuperaciÃ³n de ContraseÃ±a</h1>
                        </div>
                        
                        <div style='background: #f8f9fa; padding: 20px; border-radius: 10px; margin-top: 20px;'>
                            <h2 style='color: #2d3748;'>Hola " . htmlspecialchars($user['nombre']) . ",</h2>
                            
                            <p>Has solicitado recuperar tu contraseÃ±a en el Sistema de MatrÃ­culas Sincelejo.</p>
                            
                            <p><strong>Si no solicitaste este cambio, puedes ignorar este email.</strong></p>
                            
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='$resetLink' style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>
                                    ðŸ”‘ Restablecer ContraseÃ±a
                                </a>
                            </div>
                            
                            <p style='font-size: 14px; color: #666;'>
                                <strong>Importante:</strong> Este enlace expira en 1 hora por seguridad.
                            </p>
                            
                            <p style='font-size: 14px; color: #666;'>
                                Si el botÃ³n no funciona, copia y pega este enlace en tu navegador:<br>
                                <a href='$resetLink' style='color: #667eea;'>$resetLink</a>
                            </p>
                        </div>
                        
                        <div style='text-align: center; margin-top: 20px; color: #666; font-size: 14px;'>
                            <p>Este es un email automÃ¡tico, por favor no respondas a este mensaje.</p>
                            <p>Sistema de MatrÃ­culas Sincelejo</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                if (sendEmail($email, $subject, $message_html)) {
                    // Verificar si estamos en desarrollo local
                    if ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false) {
                        if (isset($_SESSION['password_reset_link'])) {
                            $resetData = $_SESSION['password_reset_link'];
                            $message = 'Enlace de recuperaciÃ³n generado (modo desarrollo):<br><br>';
                            $message .= '<div style="background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;">';
                            $message .= '<strong>Email:</strong> ' . htmlspecialchars($resetData['email']) . '<br>';
                            $message .= '<strong>Enlace:</strong> <a href="' . htmlspecialchars($resetData['link']) . '" target="_blank" style="color: #0ea5e9; word-break: break-all;">' . htmlspecialchars($resetData['link']) . '</a>';
                            $message .= '</div>';
                            unset($_SESSION['password_reset_link']);
                        } else {
                            $message = 'Se ha enviado un enlace de recuperaciÃ³n a tu email. Revisa tu bandeja de entrada y sigue las instrucciones.';
                        }
                    } else {
                        $message = 'Se ha enviado un enlace de recuperaciÃ³n a tu email. Revisa tu bandeja de entrada y sigue las instrucciones.';
                    }
                } else {
                    $error = 'Error al enviar el email. Por favor, intenta nuevamente o contacta al administrador.';
                }
            } else {
                $error = 'Error al procesar la solicitud. Por favor, intenta nuevamente.';
            }
        } else {
            // Por seguridad, no revelar si el email existe o no
            $message = 'Si el email existe en nuestro sistema, recibirÃ¡s un enlace de recuperaciÃ³n.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar ContraseÃ±a - Sistema de MatrÃ­culas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    <style>
        .recovery-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem;
        }
        
        .recovery-card {
            background: white;
            padding: 3rem;
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .recovery-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .recovery-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .recovery-header i {
            font-size: 4rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }
        
        .recovery-header h1 {
            color: #2d3748;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .recovery-header p {
            color: #718096;
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        .recovery-form {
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
            font-size: 0.95rem;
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
        
        .btn-recovery {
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
        
        .btn-recovery:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .message {
            background: #d1fae5;
            color: #065f46;
            padding: 1rem;
            border-radius: 0.75rem;
            border: 1px solid #10b981;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }
        
        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 1rem;
            border-radius: 0.75rem;
            border: 1px solid #feb2b2;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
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
            margin: 0 1rem;
        }
        
        .links-section a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .info-box {
            background: #f0f9ff;
            border: 1px solid #0ea5e9;
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            color: #0c4a6e;
        }
        
        .info-box i {
            margin-right: 0.5rem;
            color: #0ea5e9;
        }
    </style>
</head>
<body>
    <div class="recovery-container">
        <div class="recovery-card">
            <div class="recovery-header">
                <i class="fas fa-key"></i>
                <h1>Recuperar ContraseÃ±a</h1>
                <p>Ingresa tu email y te enviaremos un enlace para restablecer tu contraseÃ±a</p>
            </div>
            
            <?php if ($message): ?>
                <div class="message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $message; ?>
                </div>
                <script>
                    setTimeout(function() {
                        window.location.href = 'login_visitante.php';
                    }, 4000);
                </script>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <strong>Importante:</strong> Solo puedes recuperar la contraseÃ±a de cuentas de visitantes activas.
            </div>
            
            <form class="recovery-form" method="POST">
                <div class="form-group">
                    <label for="email">Email de tu cuenta:</label>
                    <input type="email" id="email" name="email" required placeholder="tu@email.com">
                </div>
                
                <button type="submit" class="btn-recovery">
                    <i class="fas fa-paper-plane"></i>
                    Enviar Enlace de RecuperaciÃ³n
                </button>
            </form>
            
            <div class="links-section">
                <a href="login_visitante.php">
                    <i class="fas fa-arrow-left"></i>
                    Volver al Login
                </a>
                <a href="registro_visitante.php">
                    <i class="fas fa-user-plus"></i>
                    Crear Cuenta
                </a>
            </div>
        </div>
    </div>
</body>
</html> 