<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin_secretaria', 'admin_colegio'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener colegios para el filtro (solo para admin_secretaria)
$colegios = [];
if ($_SESSION['user_role'] === 'admin_secretaria') {
    $colegios = getColegios();
}

// Obtener cupos según el rol y filtros
$filtro_colegio = $_GET['colegio'] ?? '';
$filtro_etapa = $_GET['etapa'] ?? '';
$filtro_grado = $_GET['grado'] ?? '';

if ($_SESSION['user_role'] === 'admin_secretaria') {
    $sql = "SELECT c.id, c.colegio_id, c.etapa, c.grado, c.cupos_disponibles, c.cupos_ocupados, c.cupos_total, c.fecha_actualizacion, co.nombre as colegio_nombre
            FROM cupos c
            JOIN colegios co ON c.colegio_id = co.id
            WHERE co.activo = 1";
    $params = [];
    
    if ($filtro_colegio) {
        $sql .= " AND c.colegio_id = ?";
        $params[] = $filtro_colegio;
    }
    if ($filtro_etapa) {
        $sql .= " AND c.etapa = ?";
        $params[] = $filtro_etapa;
    }
    if ($filtro_grado) {
        $sql .= " AND c.grado = ?";
        $params[] = $filtro_grado;
    }
    
    $sql .= " ORDER BY co.nombre, c.etapa, c.grado";
    $cupos = getRows($sql, $params);
} else {
    // admin_colegio solo ve cupos de su colegio
    $sql = "SELECT c.id, c.colegio_id, c.etapa, c.grado, c.cupos_disponibles, c.cupos_ocupados, c.cupos_total, c.fecha_actualizacion, co.nombre as colegio_nombre
            FROM cupos c
            JOIN colegios co ON c.colegio_id = co.id
            WHERE co.activo = 1 AND c.colegio_id = ?";
    $params = [$_SESSION['colegio_id']];
    
    if ($filtro_etapa) {
        $sql .= " AND c.etapa = ?";
        $params[] = $filtro_etapa;
    }
    if ($filtro_grado) {
        $sql .= " AND c.grado = ?";
        $params[] = $filtro_grado;
    }
    
    $sql .= " ORDER BY c.etapa, c.grado";
    $cupos = getRows($sql, $params);
}

// Definir grados estándar (mover esto antes del guardado masivo)
$grados_estandar = [
    'Preescolar' => ['Transición', '1'],
    'Primaria' => ['2', '3', '4', '5', '6'],
    'Secundaria' => ['7', '8', '9', '10', '11']
];
// Procesar actualización masiva de cupos por colegio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cupos_masivo']) && isset($_POST['colegio_id_masivo'])) {
    $colegio_id_masivo = intval($_POST['colegio_id_masivo']);
    $cupos = $_POST['cupos'] ?? [];
    $errores = 0;
    // Mapear grado a etapa para asegurar que siempre se guarde la etapa correcta
    $grado_a_etapa = [];
    foreach ($grados_estandar as $etapa => $grados) {
        foreach ($grados as $grado) {
            $grado_a_etapa[$grado] = $etapa;
        }
    }
    foreach ($cupos as $grado => $data) {
        // Usar la etapa correcta según el grado
        $etapa = $grado_a_etapa[$grado] ?? ($data['etapa'] ?? '');
        $total = intval($data['cupos_total'] ?? 0);
        
        if ($total < 0) {
            $errores++;
            continue;
        }
        
        // Contar preinscripciones aprobadas para este grado
        $sql_aprobadas = "SELECT COUNT(*) as aprobadas FROM preinscripciones WHERE colegio_id = ? AND grado = ? AND estado = 'aprobada'";
        $resultado = getRow($sql_aprobadas, [$colegio_id_masivo, $grado]);
        $ocupados = intval($resultado['aprobadas']);
        
        // Calcular disponibles automáticamente
        $disponibles = max(0, $total - $ocupados);
        
        $cupoExistente = getRow("SELECT id FROM cupos WHERE colegio_id = ? AND grado = ?", [$colegio_id_masivo, $grado]);
        if ($cupoExistente) {
            executeQuery("UPDATE cupos SET etapa=?, cupos_disponibles=?, cupos_ocupados=?, cupos_total=?, fecha_actualizacion=NOW() WHERE colegio_id=? AND grado= ?", [$etapa, $disponibles, $ocupados, $total, $colegio_id_masivo, $grado]);
        } else {
            executeQuery("INSERT INTO cupos (colegio_id, etapa, grado, cupos_disponibles, cupos_ocupados, cupos_total, fecha_actualizacion) VALUES (?, ?, ?, ?, ?, ?, NOW())", [$colegio_id_masivo, $etapa, $grado, $disponibles, $ocupados, $total]);
        }
    }
    if ($errores === 0) {
        echo '<div class="success-message">✓ Cupos actualizados correctamente</div>';
    } else {
        echo '<div class="error-message">✗ Algunos cupos no se actualizaron por datos inválidos</div>';
    }
}

// Si hay colegio seleccionado, obtener sus cupos existentes y calcular automáticamente
$cupos_por_grado = [];
if ($filtro_colegio) {
    $cupos_existentes = getCuposColegio($filtro_colegio, null, $filtro_etapa);
    foreach ($cupos_existentes as $cupo) {
        // Contar preinscripciones aprobadas para este grado
        $sql_aprobadas = "SELECT COUNT(*) as aprobadas FROM preinscripciones WHERE colegio_id = ? AND grado = ? AND estado = 'aprobada'";
        $resultado = getRow($sql_aprobadas, [$filtro_colegio, $cupo['grado']]);
        $ocupados = intval($resultado['aprobadas']);
        
        // Calcular disponibles automáticamente
        $disponibles = max(0, $cupo['cupos_total'] - $ocupados);
        
        $cupos_por_grado[$cupo['grado']] = [
            'cupos_disponibles' => $disponibles,
            'cupos_ocupados' => $ocupados,
            'cupos_total' => $cupo['cupos_total']
        ];
    }
}

// Después de guardar, actualizar los cupos_por_grado con los valores guardados
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cupos_masivo']) && isset($_POST['colegio_id_masivo'])) {
    $colegio_id_masivo = intval($_POST['colegio_id_masivo']);
    $cupos_post = $_POST['cupos'] ?? [];
    
    // Actualizar cupos_por_grado con los valores del POST para mantenerlos en el formulario
    foreach ($cupos_post as $grado => $data) {
        $cupos_por_grado[$grado] = [
            'cupos_disponibles' => intval($data['cupos_disponibles'] ?? 0),
            'cupos_ocupados' => intval($data['cupos_ocupados'] ?? 0),
            'cupos_total' => intval($data['cupos_total'] ?? 0)
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Cupos</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="../copilot.png" type="image/png">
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
        
        h2 {
            color: #374151;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        
        .filtros-container {
            background: #ffffff;
            padding: 1.5rem;
            border-radius: 1.2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            margin-bottom: 2rem;
        }
        
        .filtros-form {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }
        
        .filtro-grupo {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filtro-grupo label {
            font-weight: 600;
            color: #374151;
            font-size: 0.9rem;
        }
        
        .filtro-grupo select {
            padding: 0.75rem 1rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 0.5rem;
            min-width: 150px;
            background: #ffffff;
            color: #374151;
            transition: all 0.2s ease;
        }
        
        .filtro-grupo select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        
        .btn-filtrar {
            background: linear-gradient(135deg, #16a34a 0%, #059669 100%);
            color: #ffffff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.6rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(22,163,74,0.25);
        }
        
        .btn-filtrar:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(22,163,74,0.35);
        }
        
        .btn-limpiar {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: #ffffff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.6rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(107,114,128,0.25);
        }
        
        .btn-limpiar:hover {
            background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(107,114,128,0.35);
        }
        
        .cupos-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
            background: #ffffff;
            border-radius: 1.2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            overflow: hidden;
        }
        
        .cupos-table th, .cupos-table td {
            padding: 1rem 1.2rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        
        .cupos-table th {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .cupos-table tr:last-child td {
            border-bottom: none;
        }
        
        .cupos-table tr:hover {
            background: #f8fafc;
            transition: background 0.2s ease;
        }
        
        .cupos-table td {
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
        
        .cupo-disponible {
            color: #16a34a;
            font-weight: 600;
        }
        
        .cupo-no-disponible {
            color: #dc2626;
            font-weight: 600;
        }
        
        /* Estilos para formularios de edición */
        .form-edit {
            background: #ffffff;
            padding: 2rem;
            border-radius: 1.2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            margin: 2rem auto;
        }
        
        .form-edit table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e2e8f0;
            border-radius: 0.8rem;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
        }
        
        .form-edit th {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: #ffffff;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-edit td {
            padding: 1rem;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #374151;
        }
        
        .form-edit tr:nth-child(even) td {
            background: #f8fafc;
        }
        
        .form-edit input[type="number"] {
            width: 80px;
            padding: 0.5rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 0.4rem;
            background: #ffffff;
            color: #374151;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .form-edit input[type="number"]:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        
        .form-edit button[type="submit"] {
            background: linear-gradient(135deg, #16a34a 0%, #059669 100%);
            color: #ffffff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.6rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(22,163,74,0.25);
            margin-top: 1.5rem;
        }
        
        .form-edit button[type="submit"]:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(22,163,74,0.35);
        }
        
        /* Mensaje de información */
        .info-message {
            max-width: 700px;
            margin: 2rem auto;
            padding: 2rem;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 1.5px solid #f59e0b;
            border-radius: 1.2rem;
            color: #92400e;
            text-align: center;
            font-size: 1.2rem;
            font-weight: 600;
            box-shadow: 0 4px 16px rgba(245,158,11,0.2);
        }
        
        /* Mensajes de éxito y error */
        .success-message {
            max-width: 900px;
            margin: 1rem auto 2rem;
            padding: 1rem 2rem;
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border: 1.5px solid #16a34a;
            border-radius: 1rem;
            color: #065f46;
            text-align: center;
            font-size: 1.1rem;
            font-weight: 600;
            box-shadow: 0 4px 16px rgba(22,163,74,0.2);
        }
        
        .error-message {
            max-width: 900px;
            margin: 1rem auto 2rem;
            padding: 1rem 2rem;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 1.5px solid #ef4444;
            border-radius: 1rem;
            color: #991b1b;
            text-align: center;
            font-size: 1.1rem;
            font-weight: 600;
            box-shadow: 0 4px 16px rgba(239,68,68,0.2);
        }
    </style>
</head>
<body>
    <h1>Gestión de Cupos</h1>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="dashboard.php" class="btn-action" style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;box-shadow:0 4px 12px rgba(37,99,235,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(37,99,235,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(37,99,235,0.25)'">Ir al Dashboard</a>
    </div>
<?php
if ($_SESSION['user_role'] === 'admin_secretaria') {
    echo '<div class="info-message">La gestión de cupos y grados solo está permitida para los administradores asignados a cada colegio.<br>Si necesitas consultar información, por favor contacta al responsable del colegio correspondiente.</div>';
    exit;
}
// Mostrar la tabla editable de cupos por grado para el colegio asignado al usuario
$colegio_id = $_SESSION['user_role'] === 'admin_secretaria' ? ($filtro_colegio ?: ($colegios[0]['id'] ?? null)) : $_SESSION['colegio_id'];
if ($colegio_id) {
    $colegio_nombre = '';
    foreach ($colegios as $colegio) {
        if ($colegio['id'] == $colegio_id) {
            $colegio_nombre = $colegio['nombre'];
            break;
        }
    }
    $cupos_existentes = getCuposColegio($colegio_id, null, $filtro_etapa);
    $cupos_por_grado = [];
    foreach ($cupos_existentes as $cupo) {
        // Contar preinscripciones aprobadas para este grado
        $sql_aprobadas = "SELECT COUNT(*) as aprobadas FROM preinscripciones WHERE colegio_id = ? AND grado = ? AND estado = 'aprobada'";
        $resultado = getRow($sql_aprobadas, [$colegio_id, $cupo['grado']]);
        $ocupados = intval($resultado['aprobadas']);
        
        // Calcular disponibles automáticamente
        $disponibles = max(0, $cupo['cupos_total'] - $ocupados);
        
        $cupos_por_grado[$cupo['grado']] = [
            'cupos_disponibles' => $disponibles,
            'cupos_ocupados' => $ocupados,
            'cupos_total' => $cupo['cupos_total']
        ];
    }
    ?>
    <div class="form-edit" style="max-width:900px;">
        <h2>Cupos por grado para <span style="color:#3b82f6;font-weight:700;"><?php echo htmlspecialchars($colegio_nombre); ?></span></h2>
        <div style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border: 1px solid #3b82f6; border-radius: 0.5rem; padding: 1rem; margin-bottom: 1.5rem; color: #1e40af; font-weight: 600;">
            <i class="fas fa-info-circle"></i> 
            <strong>Sistema automático de cupos:</strong> Los cupos disponibles y ocupados se calculan automáticamente según las preinscripciones aprobadas. Solo puedes modificar los cupos totales.
        </div>
        <form method="post">
            <input type="hidden" name="actualizar_cupos_masivo" value="1">
            <input type="hidden" name="colegio_id_masivo" value="<?php echo intval($colegio_id); ?>">
        <table>
            <thead>
                <tr>
                    <th>Etapa</th>
                    <th>Grado</th>
                    <th>Cupos Disponibles</th>
                    <th>Cupos Ocupados</th>
                    <th>Cupos Totales</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grados_estandar as $etapa => $grados): ?>
                    <?php foreach ($grados as $grado): ?>
                        <?php 
                        $cupo_actual = $cupos_por_grado[$grado] ?? [
                            'cupos_disponibles' => 0,
                            'cupos_ocupados' => 0,
                            'cupos_total' => 0
                        ];
                        ?>
                        <tr>
                            <td>
                                <input type="hidden" name="cupos[<?php echo htmlspecialchars($grado); ?>][etapa]" value="<?php echo htmlspecialchars($etapa); ?>">
                                <?php echo htmlspecialchars($etapa); ?>
                            </td>
                            <td style="font-weight:600;">
                                <?php echo htmlspecialchars($grado); ?>
                            </td>
                            <td>
                                <input type="number" name="cupos[<?php echo htmlspecialchars($grado); ?>][cupos_disponibles]" min="0" value="<?php echo $cupo_actual['cupos_disponibles']; ?>" readonly style="background-color: #f3f4f6; color: #6b7280;">
                            </td>
                            <td>
                                <input type="number" name="cupos[<?php echo htmlspecialchars($grado); ?>][cupos_ocupados]" min="0" value="<?php echo $cupo_actual['cupos_ocupados']; ?>" readonly style="background-color: #f3f4f6; color: #6b7280;">
                            </td>
                            <td>
                                <input type="number" name="cupos[<?php echo htmlspecialchars($grado); ?>][cupos_total]" min="0" value="<?php echo $cupo_actual['cupos_total']; ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
        <button type="submit">
            <i class="fas fa-save"></i> Guardar todos los cupos
        </button>
        </form>
    </div>
<?php }
?>

</body>
</html> 