<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Asegurar codificación UTF-8
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $tipo = $_POST['tipo'] ?? '';
    $jornada = $_POST['jornada'] ?? '';
    $zona = $_POST['zona'] ?? '';
    $calendario = $_POST['calendario'] ?? '';
    $activo = isset($_POST['activo']) ? 1 : 0;
    $destacado = isset($_POST['destacado']) ? 1 : 0;
    $inscripciones_activas = isset($_POST['inscripciones_activas']) ? 1 : 0;
    $fecha_inicio_inscripcion = !empty($_POST['fecha_inicio_inscripcion']) ? $_POST['fecha_inicio_inscripcion'] : null;
    $fecha_fin_inscripcion = !empty($_POST['fecha_fin_inscripcion']) ? $_POST['fecha_fin_inscripcion'] : null;
    $calificacion_inicial = isset($_POST['calificacion_inicial']) ? intval($_POST['calificacion_inicial']) : 0;
    $valor_matricula = isset($_POST['valor_matricula']) && $_POST['valor_matricula'] !== '' ? floatval($_POST['valor_matricula']) : null;
    $costo_mensual = isset($_POST['costo_mensual']) && $_POST['costo_mensual'] !== '' ? floatval($_POST['costo_mensual']) : null;
    // Procesar imagen
    $imagenPath = null;
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $nombreArchivo = uniqid() . '_' . basename($_FILES['imagen']['name']);
        $rutaDestino = '../api/uploads/' . $nombreArchivo;
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino)) {
            $imagenPath = 'api/uploads/' . $nombreArchivo;
        }
    }
    if ($nombre === '') {
        $mensaje = '<div class="error">El nombre es obligatorio.</div>';
    } else {
        $sql = "INSERT INTO colegios (nombre, direccion, telefono, tipo, jornada, zona, calendario, activo, destacado, inscripciones_activas, fecha_inicio_inscripcion, fecha_fin_inscripcion, imagen, valor_matricula, costo_mensual) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $ok = executeQuery($sql, [$nombre, $direccion, $telefono, $tipo, $jornada, $zona, $calendario, $activo, $destacado, $inscripciones_activas, $fecha_inicio_inscripcion, $fecha_fin_inscripcion, $imagenPath, $valor_matricula, $costo_mensual]);
        if ($ok) {
            // Obtener el ID del colegio reciÃ©n insertado
            $colegio_id = getRow("SELECT id FROM colegios ORDER BY id DESC LIMIT 1")['id'];
            // Si se seleccionÃ³ calificaciÃ³n, insertar reseÃ±a inicial
            if ($calificacion_inicial > 0) {
                executeQuery("INSERT INTO calificaciones (colegio_id, nombre_usuario, calificacion, comentario) VALUES (?, ?, ?, ?)", [$colegio_id, 'Administrador', $calificacion_inicial, 'CalificaciÃ³n inicial']);
            }
            // Insertar cupos base para todos los grados estÃ¡ndar
            $grados = ['transiciÃ³n','primero','segundo','tercero','cuarto','quinto','sexto','sÃ©ptimo','octavo','noveno','dÃ©cimo','undÃ©cimo'];
            foreach ($grados as $grado) {
                executeQuery("INSERT INTO cupos (colegio_id, grado, cupos_disponibles, cupos_ocupados, cupos_total, fecha_actualizacion) VALUES (?, ?, 0, 0, 0, NOW())", [$colegio_id, $grado]);
            }
            $mensaje = '<div class="success">Colegio agregado correctamente. </div>';
            echo "<script>
                window.location.href = 'colegios.php';
            </script>";
        } else {
            $mensaje = '<div class="error">Error al agregar el colegio.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Agregar Colegio</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
body {
    background: #f3f6fa;
}
.form-crear-colegio {
    max-width: 600px;
    margin: 2.5rem auto 0 auto;
    background: #fff;
    border-radius: 1.2rem;
    box-shadow: 0 4px 24px rgba(37,99,235,0.10);
    padding: 2.5rem 2.2rem 2rem 2.2rem;
    display: flex;
    flex-direction: column;
    gap: 1.2rem;
}
.form-crear-colegio label {
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.3rem;
    font-size: 1rem;
}
.form-crear-colegio input[type="text"],
.form-crear-colegio input[type="number"],
.form-crear-colegio input[type="file"],
.form-crear-colegio select {
    width: 100%;
    padding: 0.7rem 1rem;
    border-radius: 0.5rem;
    border: 1.5px solid #cbd5e1;
    font-size: 1rem;
    background: #f9fafb;
    margin-bottom: 0.5rem;
    outline: none;
    transition: border 0.15s;
}
.form-crear-colegio input[type="text"]:focus,
.form-crear-colegio input[type="number"]:focus,
.form-crear-colegio select:focus {
    border: 1.5px solid #2563eb;
}
.form-crear-colegio .form-group {
    margin-bottom: 0.7rem;
}
.form-crear-colegio .form-row {
    display: flex;
    gap: 1.2rem;
}
.form-crear-colegio .form-row > div {
    flex: 1;
}
.form-crear-colegio .star-rating {
    font-size: 1.5rem;
    color: #fbbf24;
    margin-bottom: 0.5rem;
}
.form-crear-colegio .checkbox-group {
    display: flex;
    gap: 1.5rem;
    margin-top: 0.5rem;
}
.form-crear-colegio .checkbox-group label {
    font-weight: 500;
    color: #374151;
    font-size: 1rem;
    margin-bottom: 0;
}
.form-crear-colegio button[type="submit"] {
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 0.5rem;
    padding: 0.9rem 2.2rem;
    font-weight: 700;
    font-size: 1.1rem;
    margin-top: 1.2rem;
    box-shadow: 0 2px 8px rgba(37,99,235,0.10);
    cursor: pointer;
    transition: background 0.15s;
}
        .form-crear-colegio button[type="submit"]:hover {
            background: #1d4ed8;
        }
        
        /* Estilos para campos de fecha */
        .form-crear-colegio input[type="date"]:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            transform: translateY(-1px);
        }
        
        .form-crear-colegio input[type="date"]:hover {
            border-color: #1d4ed8;
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.15);
        }
        
        /* Animación para el checkbox */
        .form-crear-colegio input[type="checkbox"]:checked {
            animation: pulse 0.3s ease-in-out;
        }
        
        /* Estilos para campos de costos */
        .form-crear-colegio input[type="number"]:focus {
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
            transform: translateY(-1px);
        }
        
        .form-crear-colegio input[type="number"]:hover {
            border-color: #059669;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.15);
        }
        
        /* Estilos para el botón de envío */
        .form-crear-colegio button[type="submit"]:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37,99,235,0.35);
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        /* Mejorar responsividad */
        @media (max-width: 768px) {
            .form-crear-colegio {
                max-width: 95%;
                padding: 1.5rem 1rem;
            }
            
            .form-crear-colegio .form-row {
                flex-direction: column;
                gap: 1rem;
            }
            
            .form-crear-colegio .form-row > div {
                flex: none;
            }
        }
@media (max-width: 600px) {
    .form-crear-colegio {
        padding: 1.2rem 0.7rem;
    }
}
</style>
</head>
<body>
    <h1 style="margin-top:1.5rem;margin-bottom:2.5rem;font-size:2.2rem;font-weight:800;color:#222;text-align:center;">Agregar Colegio</h1>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
            <a href="crear_colegio.php" class="btn-action btn-add" style="background:#16a34a;color:#fff;padding:0.5rem 1.2rem;border-radius:0.4rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;">+ Agregar colegio</a>
        <?php endif; ?>
        <a href="dashboard.php" class="btn-action" style="background:#2563eb;color:#fff;padding:0.5rem 1.2rem;border-radius:0.4rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;">Ir al Dashboard</a>
    </div>
    <div class="form-crear-colegio">
        <?php echo $mensaje; ?>
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="nombre">Nombre del colegio *</label>
                <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion" value="<?php echo htmlspecialchars($direccion ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" value="<?php echo htmlspecialchars($telefono ?? ''); ?>">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="tipo">Tipo</label>
                    <select id="tipo" name="tipo" required>
                        <option value="">Seleccione...</option>
                        <option value="publico" <?php if(($tipo ?? '')==='publico') echo 'selected'; ?>>Público</option>
                        <option value="privado" <?php if(($tipo ?? '')==='privado') echo 'selected'; ?>>Privado</option>
                        <option value="oficial" <?php if(($tipo ?? '')==='oficial') echo 'selected'; ?>>Oficial</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="calendario">Calendario</label>
                    <select id="calendario" name="calendario">
                        <option value="">Seleccione...</option>
                        <option value="A" <?php if(($calendario ?? '')==='A') echo 'selected'; ?>>A</option>
                        <option value="B" <?php if(($calendario ?? '')==='B') echo 'selected'; ?>>B</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="imagen">Imagen del colegio</label>
                <input type="file" id="imagen" name="imagen" accept="image/*">
            </div>
            
            <!-- Campos de fechas de inscripción -->
            <div class="form-group" style="margin-top: 1.5rem;">
                <label style="font-size: 1.1rem; color: #1e293b; margin-bottom: 1rem; display: block;">
                    <i class="fas fa-calendar-alt" style="color: #2563eb; margin-right: 0.5rem;"></i>
                    Configuración de Inscripciones
                </label>
                
                <div class="checkbox-group" style="background: #f8fafc; padding: 1rem; border-radius: 0.7rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: #374151;">
                        <input type="checkbox" name="inscripciones_activas" value="1" <?php if(($inscripciones_activas ?? 1)==1) echo 'checked'; ?> style="width: 18px; height: 18px; accent-color: #2563eb;">
                        <i class="fas fa-toggle-on" style="color: #16a34a;"></i>
                        Inscripciones activas
                    </label>
                </div>
            </div>
            
            <div style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); padding: 1.5rem; border-radius: 1rem; border: 1px solid #0ea5e9; margin-bottom: 1.5rem;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="fecha_inicio_inscripcion" style="color: #0c4a6e; font-weight: 700; margin-bottom: 0.8rem;">
                            <i class="fas fa-play-circle" style="color: #16a34a; margin-right: 0.5rem;"></i>
                            Fecha de inicio de inscripciones
                        </label>
                        <div style="position: relative;">
                            <input type="date" id="fecha_inicio_inscripcion" name="fecha_inicio_inscripcion" 
                                   value="<?php echo htmlspecialchars($fecha_inicio_inscripcion ?? ''); ?>"
                                   style="width: 100%; padding: 0.8rem 1rem; border: 2px solid #0ea5e9; border-radius: 0.7rem; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(14, 165, 233, 0.1);">
                            <div style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); color: #0ea5e9; pointer-events: none;">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin_inscripcion" style="color: #0c4a6e; font-weight: 700; margin-bottom: 0.8rem;">
                            <i class="fas fa-stop-circle" style="color: #dc2626; margin-right: 0.5rem;"></i>
                            Fecha de fin de inscripciones
                        </label>
                        <div style="position: relative;">
                            <input type="date" id="fecha_fin_inscripcion" name="fecha_fin_inscripcion" 
                                   value="<?php echo htmlspecialchars($fecha_fin_inscripcion ?? ''); ?>"
                                   style="width: 100%; padding: 0.8rem 1rem; border: 2px solid #0ea5e9; border-radius: 0.7rem; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(14, 165, 233, 0.1);">
                            <div style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); color: #0ea5e9; pointer-events: none;">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Campos de costos para colegios privados -->
            <div id="campos-costos" style="display: none; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); padding: 1.5rem; border-radius: 1rem; border: 1px solid #16a34a; margin-bottom: 1.5rem;">
                <div style="margin-bottom: 1rem;">
                    <label style="font-size: 1.1rem; color: #166534; margin-bottom: 1rem; display: block;">
                        <i class="fas fa-dollar-sign" style="color: #16a34a; margin-right: 0.5rem;"></i>
                        Información de Costos
                    </label>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="valor_matricula" style="color: #166534; font-weight: 700; margin-bottom: 0.8rem;">
                            <i class="fas fa-file-invoice-dollar" style="color: #16a34a; margin-right: 0.5rem;"></i>
                            Valor de la Matrícula ($)
                        </label>
                        <div style="position: relative;">
                            <input type="number" id="valor_matricula" name="valor_matricula" min="0" step="0.01" placeholder="0.00" value="<?php echo htmlspecialchars($valor_matricula ?? ''); ?>"
                                   style="width: 100%; padding: 0.8rem 1rem; border: 2px solid #16a34a; border-radius: 0.7rem; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(22, 163, 74, 0.1);">
                            <div style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); color: #16a34a; pointer-events: none;">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="costo_mensual" style="color: #166534; font-weight: 700; margin-bottom: 0.8rem;">
                            <i class="fas fa-calendar-check" style="color: #16a34a; margin-right: 0.5rem;"></i>
                            Costo Mensual ($)
                        </label>
                        <div style="position: relative;">
                            <input type="number" id="costo_mensual" name="costo_mensual" min="0" step="0.01" placeholder="0.00" value="<?php echo htmlspecialchars($costo_mensual ?? ''); ?>"
                                   style="width: 100%; padding: 0.8rem 1rem; border: 2px solid #16a34a; border-radius: 0.7rem; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(22, 163, 74, 0.1);">
                            <div style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); color: #16a34a; pointer-events: none;">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="form-group" style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); padding: 1.5rem; border-radius: 1rem; border: 1px solid #f59e0b; margin-bottom: 1.5rem;">
                <label style="font-size: 1.1rem; color: #92400e; margin-bottom: 1rem; display: block;">
                    <i class="fas fa-star" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                    Calificación inicial (opcional)
                </label>
                <div class="star-rating" style="text-align: center;">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="star<?php if (($calificacion_inicial ?? 0) >= $i) echo ' selected'; ?>" 
                              style="font-size: 2rem; color: #d1d5db; cursor: pointer; margin: 0 0.2rem; transition: color 0.3s ease; <?php if (($calificacion_inicial ?? 0) >= $i) echo 'color: #fbbf24;'; ?>">&#9733;</span>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="checkbox-group" style="background: #f8fafc; padding: 1.5rem; border-radius: 1rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem;">
                <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: #374151; margin-bottom: 0.8rem;">
                    <input type="checkbox" name="activo" value="1" <?php if(($activo ?? 1)==1) echo 'checked'; ?> style="width: 18px; height: 18px; accent-color: #2563eb;">
                    <i class="fas fa-check-circle" style="color: #16a34a;"></i>
                    Activo
                </label>
                <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: #374151;">
                    <input type="checkbox" name="destacado" value="1" <?php if(($destacado ?? 0)==1) echo 'checked'; ?> style="width: 18px; height: 18px; accent-color: #2563eb;">
                    <i class="fas fa-star" style="color: #fbbf24;"></i>
                    Destacado (aparece en página principal)
                </label>
            </div>
            <button type="submit" style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #fff; border: none; border-radius: 0.7rem; padding: 1rem 2rem; font-weight: 700; font-size: 1.1rem; margin-top: 1.5rem; box-shadow: 0 4px 12px rgba(37,99,235,0.25); cursor: pointer; transition: all 0.3s ease; width: 100%;">
                <i class="fas fa-save" style="margin-right: 0.5rem;"></i>
                Guardar Colegio
            </button>
        </form>
        <a class="volver" href="colegios.php">&larr; Volver a la lista de colegios</a>
    </div>
    
    <script>
        // Mostrar/ocultar campos de costos según el tipo de colegio
        document.getElementById('tipo').addEventListener('change', function() {
            const camposCostos = document.getElementById('campos-costos');
            if (this.value === 'privado') {
                camposCostos.style.display = 'block';
            } else {
                camposCostos.style.display = 'none';
                // Limpiar campos cuando no es privado
                document.getElementById('valor_matricula').value = '';
                document.getElementById('costo_mensual').value = '';
            }
        });
        
        // Ejecutar al cargar la página para mantener el estado
        window.addEventListener('load', function() {
            const tipoSelect = document.getElementById('tipo');
            const camposCostos = document.getElementById('campos-costos');
            if (tipoSelect.value === 'privado') {
                camposCostos.style.display = 'block';
            }
            
            // Validación de fechas de inscripción
            const fechaInicio = document.getElementById('fecha_inicio_inscripcion');
            const fechaFin = document.getElementById('fecha_fin_inscripcion');
            
            if (fechaInicio && fechaFin) {
                // Validar que la fecha de fin sea posterior a la de inicio
                fechaInicio.addEventListener('change', function() {
                    if (fechaFin.value && this.value > fechaFin.value) {
                        alert('La fecha de inicio no puede ser posterior a la fecha de fin');
                        this.value = '';
                    }
                });
                
                fechaFin.addEventListener('change', function() {
                    if (fechaInicio.value && this.value < fechaInicio.value) {
                        alert('La fecha de fin no puede ser anterior a la fecha de inicio');
                        this.value = '';
                    }
                });
                
                // Establecer fecha mínima como hoy
                const hoy = new Date().toISOString().split('T')[0];
                fechaInicio.min = hoy;
                fechaFin.min = hoy;
            }
        });
    </script>
</body>
</html> 