<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Obtener todos los colegios activos
$colegios = getColegios(['todos' => true]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba - Colegios Públicos</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .colegio {
            border: 1px solid #ddd;
            margin: 10px 0;
            padding: 15px;
            border-radius: 8px;
        }
        .colegio h3 {
            color: #2563eb;
            margin: 0 0 10px 0;
        }
        .info {
            margin: 5px 0;
        }
        .tipo {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .tipo.publico {
            background: #dcfce7;
            color: #166534;
        }
        .tipo.privado {
            background: #dbeafe;
            color: #1e40af;
        }
        .destacado {
            border-color: #fbbf24;
            background: #fef3c7;
        }
    </style>
</head>
<body>
    <h1>Colegios Disponibles en Sincelejo</h1>
    <p>Lista completa de todas las instituciones educativas activas en el sistema.</p>
    
    <h2>Total de colegios: <?php echo count($colegios); ?></h2>
    
    <?php if (empty($colegios)): ?>
        <p>No hay colegios disponibles.</p>
    <?php else: ?>
        <?php foreach ($colegios as $colegio): ?>
            <div class="colegio <?php echo $colegio['destacado'] ? 'destacado' : ''; ?>">
                <h3>
                    <?php echo htmlspecialchars($colegio['nombre']); ?>
                    <?php if ($colegio['destacado']): ?>
                        ⭐
                    <?php endif; ?>
                </h3>
                <div class="info">
                    <span class="tipo <?php echo $colegio['tipo']; ?>">
                        <?php echo ucfirst($colegio['tipo']); ?>
                    </span>
                </div>
                <div class="info"><strong>Dirección:</strong> <?php echo htmlspecialchars($colegio['direccion']); ?></div>
                <div class="info"><strong>Jornada:</strong> <?php echo ucfirst($colegio['jornada']); ?></div>
                <div class="info"><strong>Zona:</strong> <?php echo htmlspecialchars($colegio['zona']); ?></div>
                <?php if ($colegio['telefono']): ?>
                    <div class="info"><strong>Teléfono:</strong> <?php echo htmlspecialchars($colegio['telefono']); ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <hr>
    <p><a href="index.php">Volver a la página principal</a></p>
</body>
</html> 