<?php
// Configuración SMTP para envío de emails reales
// Descomenta y configura según tu proveedor de email

return [
    // Configuración para Gmail
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'tu-email@gmail.com', // Cambia por tu email
    'password' => 'tu-contraseña-de-aplicacion', // Cambia por tu contraseña de aplicación
    'encryption' => 'tls',
    'from_email' => 'noreply@matriculas-sincelejo.com',
    'from_name' => 'Sistema de Matrículas Sincelejo',
    
    // Configuración para Outlook/Hotmail (descomenta si usas Outlook)
    /*
    'host' => 'smtp-mail.outlook.com',
    'port' => 587,
    'username' => 'tu-email@outlook.com',
    'password' => 'tu-contraseña',
    'encryption' => 'tls',
    */
    
    // Configuración para SendGrid (descomenta si usas SendGrid)
    /*
    'host' => 'smtp.sendgrid.net',
    'port' => 587,
    'username' => 'apikey',
    'password' => 'tu-api-key-de-sendgrid',
    'encryption' => 'tls',
    */
];
?> 