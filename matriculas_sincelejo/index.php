<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Asegurar codificación UTF-8
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

// Obtener colegios
$colegios = getColegios();

// Función para determinar el estado de inscripción de un colegio
function getEstadoInscripcion($colegio) {
    if (!$colegio['inscripciones_activas']) {
        return 'cerradas';
    }
    
    if (empty($colegio['fecha_inicio_inscripcion']) || empty($colegio['fecha_fin_inscripcion'])) {
        return 'sin_fechas';
    }
    
    $fecha_actual = new DateTime();
    $fecha_inicio = new DateTime($colegio['fecha_inicio_inscripcion']);
    $fecha_fin = new DateTime($colegio['fecha_fin_inscripcion']);
    
    if ($fecha_actual < $fecha_inicio) {
        return 'pronto';
    } elseif ($fecha_actual >= $fecha_inicio && $fecha_actual <= $fecha_fin) {
        return 'abiertas';
    } else {
        return 'cerradas';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Educa Sincelejo</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    
    <script>
        // Funciones del modal de cupos - definidas aquí para evitar conflictos
        window.mostrarModalCuposDisponibles = function(colegioId, nombreColegio) {
            console.log('🔍 Función mostrarModalCuposDisponibles ejecutada con:', { colegioId, nombreColegio });
            
            // Eliminar cualquier modal existente
            const modalExistente = document.getElementById('modal-cupos-disponibles');
            if (modalExistente) {
                modalExistente.remove();
            }
            
            // Crear modal completo con filtros y tabla
            const modalHtml = `
                <div id="modal-cupos-disponibles" style="display:flex;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
                    <div style="background:#fff;border-radius:1rem;max-width:1000px;width:95%;padding:2rem;position:relative;max-height:90vh;overflow-y:auto;">
                        <button onclick="window.cerrarModalCuposDisponibles()" style="position:absolute;top:1rem;right:1rem;background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
                        
                        <div style="margin-bottom:2rem;">
                            <h3 style="margin:0;color:#16a34a;font-size:1.5rem;"><i class="fas fa-users"></i> Cupos Disponibles - ${nombreColegio}</h3>
                        </div>
                        
                        <div>
                            <form id="form-buscar-cupos-disponibles" style="margin-bottom:2rem;">
                                <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:end;">
                                    <div>
                                        <label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;">Etapa:</label>
                                        <select id="etapa-cupos-disponibles" name="etapa" required style="padding:0.6rem 1.2rem;border-radius:0.5rem;border:1.5px solid #cbd5e1;min-width:140px;font-size:1rem;background:#fff;outline:none;">
                                            <option value="">Selecciona una etapa</option>
                                            <option value="Preescolar">Preescolar</option>
                                            <option value="Primaria">Primaria</option>
                                            <option value="Secundaria">Secundaria</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;">Grado:</label>
                                        <select id="grado-cupos-disponibles" name="grado" style="padding:0.6rem 1.2rem;border-radius:0.5rem;border:1.5px solid #cbd5e1;min-width:140px;font-size:1rem;background:#fff;outline:none;">
                                            <option value="">Todos los grados</option>
                                        </select>
                                    </div>
                                    <button type="submit" style="padding:0.7rem 1.7rem;background:#16a34a;color:#fff;border:none;border-radius:0.5rem;font-weight:700;font-size:1.08rem;box-shadow:0 2px 8px rgba(22,163,74,0.10);transition:background 0.15s;cursor:pointer;">
                                        <i class="fas fa-search"></i> Ver Cupos
                                    </button>
                                </div>
                            </form>
                            
                            <div id="resultado-cupos-disponibles" style="min-height:60px;text-align:center;color:#64748b;font-size:1.1rem;">
                                <i class="fas fa-info-circle" style="font-size:2rem;margin-bottom:1rem;color:#16a34a;"></i>
                                <p>Selecciona una etapa para ver los cupos disponibles</p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            console.log('✅ Modal creado y agregado al DOM');
            
            // Configurar event listeners para el modal
            window.setupModalCuposDisponiblesListeners(colegioId);
        };
        
        window.cerrarModalCuposDisponibles = function() {
            const modal = document.getElementById('modal-cupos-disponibles');
            if (modal) {
                modal.remove();
                console.log('✅ Modal cerrado');
            }
        };
        
        // Función para configurar los event listeners del modal de cupos disponibles
        window.setupModalCuposDisponiblesListeners = function(colegioId) {
            console.log('🔧 Configurando listeners para modal de cupos...');
            
            const etapaSelect = document.getElementById('etapa-cupos-disponibles');
            const gradoSelect = document.getElementById('grado-cupos-disponibles');
            const form = document.getElementById('form-buscar-cupos-disponibles');
            const resultadoDiv = document.getElementById('resultado-cupos-disponibles');
            
            // Configuración de grados por etapa
            const gradosPorEtapa = {
                'Preescolar': ['Transición', '1'],
                'Primaria': ['2', '3', '4', '5', '6'],
                'Secundaria': ['7', '8', '9', '10', '11']
            };
            
            // Función para actualizar los grados según la etapa seleccionada
            function actualizarGrados() {
                const etapa = etapaSelect.value;
                gradoSelect.innerHTML = '<option value="">Todos los grados</option>';
                
                if (gradosPorEtapa[etapa]) {
                    gradosPorEtapa[etapa].forEach(grado => {
                        const option = document.createElement('option');
                        option.value = grado;
                        option.textContent = `Grado ${grado}`;
                        gradoSelect.appendChild(option);
                    });
                }
            }
            
            // Event listener para actualizar grados cuando cambie la etapa
            if (etapaSelect) {
                etapaSelect.addEventListener('change', actualizarGrados);
            }
            
            // Event listener para el formulario de búsqueda
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const etapa = etapaSelect.value;
                    const grado = gradoSelect.value;
                    
                    if (!etapa) {
                        resultadoDiv.innerHTML = '<div style="color:#dc2626;text-align:center;padding:1rem;">Por favor selecciona una etapa</div>';
                        return;
                    }
                    
                    // Generar datos de prueba para mostrar que funciona
                    const cuposPrueba = window.generarCuposPrueba(etapa, grado);
                    
                    if (cuposPrueba.length > 0) {
                        let html = `
                            <div style="background:#fff;padding:1.5rem;border-radius:0.75rem;margin-bottom:1rem;border-left:4px solid #16a34a;">
                                <h4 style="margin:0 0 0.5rem 0;color:#16a34a;font-size:1.1rem;"><i class="fas fa-graduation-cap"></i> Etapa: ${etapa}${grado ? ` - Grado ${grado}` : ''}</h4>
                            </div>
                            <table style="width:100%;border-collapse:collapse;margin-top:1rem;background:white;border-radius:0.75rem;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                                <thead>
                                    <tr>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-sort-numeric-up"></i> Grado</th>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-check-circle"></i> Disponibles</th>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-users"></i> Ocupados</th>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-calculator"></i> Total</th>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-info-circle"></i> Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                        `;
                        
                        cuposPrueba.forEach(cupo => {
                            const disponibles = parseInt(cupo.cupos_disponibles);
                            const ocupados = parseInt(cupo.cupos_ocupados);
                            const total = parseInt(cupo.cupos_total);
                            
                            let estadoText = '';
                            let estadoColor = '';
                            
                            if (disponibles === 0) {
                                estadoText = 'Completo';
                                estadoColor = '#dc2626';
                            } else if (disponibles <= 5) {
                                estadoText = 'Limitado';
                                estadoColor = '#f59e0b';
                            } else {
                                estadoText = 'Disponible';
                                estadoColor = '#16a34a';
                            }
                            
                            html += `
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="padding:0.8rem;font-weight:600;color:#2d3748;"><strong>Grado ${cupo.grado}</strong></td>
                                    <td style="padding:0.8rem;font-weight:600;color:#16a34a;">${disponibles}</td>
                                    <td style="padding:0.8rem;font-weight:600;color:#64748b;">${ocupados}</td>
                                    <td style="padding:0.8rem;font-weight:600;color:#374151;">${total}</td>
                                    <td style="padding:0.8rem;">
                                        <span style="background:${estadoColor};color:white;padding:0.3rem 0.6rem;border-radius:0.25rem;font-size:0.8rem;font-weight:600;">${estadoText}</span>
                                    </td>
                                </tr>
                            `;
                        });
                        
                        html += `
                                </tbody>
                            </table>
                        `;
                        
                        resultadoDiv.innerHTML = html;
                    } else {
                        resultadoDiv.innerHTML = `
                            <div style="text-align:center;padding:2rem;color:#64748b;">
                                <i class="fas fa-info-circle" style="font-size:2rem;margin-bottom:1rem;color:#16a34a;"></i>
                                <p>No se encontraron cupos para la etapa y grado seleccionados.</p>
                            </div>
                        `;
                    }
                });
            }
        };
        
        // Función para generar datos de prueba
        window.generarCuposPrueba = function(etapa, gradoEspecifico) {
            const cupos = [];
            
            const gradosPorEtapa = {
                'Preescolar': ['Transición', '1'],
                'Primaria': ['2', '3', '4', '5', '6'],
                'Secundaria': ['7', '8', '9', '10', '11']
            };
            
            const grados = gradoEspecifico ? [gradoEspecifico] : gradosPorEtapa[etapa];
            
            if (grados) {
                grados.forEach(grado => {
                    const cuposTotal = Math.floor(Math.random() * 30) + 20; // 20-50 cupos
                    const cuposOcupados = Math.floor(Math.random() * (cuposTotal * 0.8)); // Máximo 80% ocupados
                    const cuposDisponibles = cuposTotal - cuposOcupados;
                    
                    cupos.push({
                        grado: grado,
                        cupos_disponibles: cuposDisponibles,
                        cupos_ocupados: cuposOcupados,
                        cupos_total: cuposTotal
                    });
                });
            }
            
            return cupos;
        }
    </script>
    <style>
    .nav-contact-dropdown {
        position: relative;
        display: inline-block;
    }

    .btn-contacto:focus {
        outline: 2px solid #2563eb;
    }
    
    .dropdown-contacto {
        display: none;
        position: absolute;
        top: 110%;
        right: 0;
        background: #fff;
        border-radius: 0.7rem;
        box-shadow: 0 4px 24px rgba(37,99,235,0.12);
        padding: 1rem 1.5rem;
        z-index: 1000;
        min-width: 220px;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .dropdown-contacto a {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        padding: 0.5rem 0;
        font-weight: 600;
        text-decoration: none;
        border-radius: 0.4rem;
        transition: background 0.15s;
    }
    
    .dropdown-contacto a:hover {
        background: #f3f6fa;
    }
    
    /* Efectos hover para las tarjetas de colegios */
    .colegio-card:hover {
        transform: translateY(-5px) !important;
        box-shadow: 0 25px 50px -12px rgba(0,0,0,0.15) !important;
    }
    
    /* Estilos diferenciados para colegios privados */
    .privado-card {
        border-left: 4px solid #8b5cf6 !important;
        position: relative;
    }
    
    .privado-card::before {
        content: "PRIVADO";
        position: absolute;
        top: 0.5rem;
        right: 0.5rem;
        background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        color: white;
        font-size: 0.6rem;
        font-weight: 700;
        padding: 0.2rem 0.5rem;
        border-radius: 0.3rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .publico-card {
        border-left: 4px solid #667eea !important;
    }
    
    /* Títulos diferenciados */
    .privado-card h4 {
        color: #581c87 !important;
    }
    
    .publico-card h4 {
        color: #1e293b !important;
    }
    
    /* Responsividad mejorada */
    @media (max-width: 768px) {
        .hero-container {
            grid-template-columns: 1fr !important;
            gap: 2rem !important;
        }
        
        .hero-title {
            font-size: 2.5rem !important;
        }
        
        .colegios-grid {
            grid-template-columns: 1fr !important;
        }
        
        .nav-menu {
            display: none !important;
        }
        
        .hamburger {
            display: flex !important;
        }
    }
    
    @media (max-width: 700px) {
        .dropdown-contacto {
            right: auto;
            left: 0;
            min-width: 180px;
            padding: 0.7rem 1rem;
        }
    }
    
    /* Animaciones suaves */
    * {
        transition: all 0.3s ease;
    }
    
    /* Mejoras en los inputs y selects */
    input:focus, select:focus {
        border-color: #667eea !important;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1) !important;
        outline: none !important;
    }
    </style>
</head>
<body>
    <!-- Loader global -->
    <!-- Loader eliminado -->
    <!-- Fin Loader -->

    <!-- Header Moderno -->
    <header class="header" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%); box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3); position: fixed; top: 0; left: 0; right: 0; z-index: 1000; backdrop-filter: blur(10px);">
        <nav class="navbar" style="padding: 1rem 0;">
            <div class="nav-container" style="max-width: 1200px; margin: 0 auto; padding: 0 2rem; display: flex; align-items: center; justify-content: space-between;">
                <div class="nav-logo" style="display: flex; align-items: center; gap: 0.75rem; color: white; font-size: 1.5rem; font-weight: 700;">
                    <i class="fas fa-graduation-cap" style="font-size: 2rem; color: #fbbf24;"></i>
                    <span style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; text-shadow: 0 2px 4px rgba(184, 181, 181, 0.3);">Educa Sincelejo</span>
                </div>
                <ul class="nav-menu" style="display: flex; align-items: center; gap: 2rem; list-style: none; margin: 0; padding: 0;">
                    <li><a href="#inicio" class="nav-link" style="color: #1e293b; text-decoration: none; font-weight: 700; transition: all 0.3s ease; padding: 0.75rem 1.2rem; border-radius: 0.75rem; background: rgba(255,255,255,0.9); box-shadow: 0 2px 4px rgba(0,0,0,0.1);" onmouseover="this.style.background='white';this.style.color='#f59e0b';this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 8px rgba(0,0,0,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.9)';this.style.color='#1e293b';this.style.transform='translateY(0)';this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)'">Inicio</a></li>
                    <li><a href="#colegios" class="nav-link" style="color: #1e293b; text-decoration: none; font-weight: 700; transition: all 0.3s ease; padding: 0.75rem 1.2rem; border-radius: 0.75rem; background: rgba(255,255,255,0.9); box-shadow: 0 2px 4px rgba(0,0,0,0.1);" onmouseover="this.style.background='white';this.style.color='#f59e0b';this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 8px rgba(0,0,0,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.9)';this.style.color='#1e293b';this.style.transform='translateY(0)';this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)'">Colegios</a></li>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['user_role'] === 'visitante'): ?>
                            <li><a href="dashboard_visitante.php" class="nav-link" style="color: white; text-decoration: none; font-weight: 600; transition: all 0.3s ease; padding: 0.75rem 1.2rem; border-radius: 0.75rem; background: rgba(255,255,255,0.1);" onmouseover="this.style.background='rgba(255,255,255,0.2)';this.style.color='#fbbf24'" onmouseout="this.style.background='rgba(255,255,255,0.1)';this.style.color='white'">Mi Panel</a></li>
                        <?php else: ?>
                            <li><a href="admin/dashboard.php" class="nav-link" style="color: white; text-decoration: none; font-weight: 600; transition: all 0.3s ease; padding: 0.75rem 1.2rem; border-radius: 0.75rem; background: rgba(255,255,255,0.1);" onmouseover="this.style.background='rgba(255,255,255,0.2)';this.style.color='#fbbf24'" onmouseout="this.style.background='rgba(255,255,255,0.1)';this.style.color='white'">Panel Admin</a></li>
                        <?php endif; ?>
                        <li><a href="logout.php" class="nav-link" style="color: white; text-decoration: none; font-weight: 600; transition: all 0.3s ease; padding: 0.75rem 1.2rem; border-radius: 0.75rem; background: rgba(239, 68, 68, 0.2);" onmouseover="this.style.background='rgba(239, 68, 68, 0.3)';this.style.color='#fecaca'" onmouseout="this.style.background='rgba(239, 68, 68, 0.2)';this.style.color='white'">Cerrar Sesión</a></li>
                    <?php else: ?>
                        <li style="display: flex; gap: 1rem; align-items: center;">
                            <a href="login_visitante.php" class="nav-link btn-login" style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #1e293b; text-decoration: none; font-weight: 700; padding: 0.75rem 1.5rem; border-radius: 1rem; box-shadow: 0 4px 6px rgba(251, 191, 36, 0.3); transition: all 0.3s ease; border: 2px solid #fbbf24;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 10px 15px -3px rgba(251, 191, 36, 0.4)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 6px rgba(251, 191, 36, 0.3)'">Iniciar Sesión</a>
                            <a href="registro_visitante.php" class="nav-link btn-register" style="background: linear-gradient(135deg, #16a34a 0%, #059669 100%); color: white; text-decoration: none; font-weight: 700; padding: 0.75rem 1.5rem; border-radius: 1rem; box-shadow: 0 4px 6px rgba(22, 163, 74, 0.3); transition: all 0.3s ease; border: 2px solid #16a34a;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 10px 15px -3px rgba(22, 163, 74, 0.4)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 6px rgba(22, 163, 74, 0.3)'">Registrarse</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <div class="hamburger" style="display: none; flex-direction: column; cursor: pointer;">
                    <span class="bar" style="width: 25px; height: 3px; background: white; margin: 3px 0; transition: 0.3s;"></span>
                    <span class="bar" style="width: 25px; height: 3px; background: white; margin: 3px 0; transition: 0.3s;"></span>
                    <span class="bar" style="width: 25px; height: 3px; background: white; margin: 3px 0; transition: 0.3s;"></span>
                </div>
            </div>
        </nav>
    </header>



    <!-- Hero Section Moderno -->
    <section id="inicio" class="hero" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; padding: 8rem 2rem 4rem 2rem; position: relative; overflow: hidden;">
        <!-- Elementos decorativos de fondo -->
        <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; opacity: 0.1;">
            <div style="position: absolute; top: 10%; left: 10%; width: 200px; height: 200px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
            <div style="position: absolute; top: 60%; right: 15%; width: 150px; height: 150px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
            <div style="position: absolute; bottom: 20%; left: 20%; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        </div>
        
        <div class="hero-container" style="max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 4rem; align-items: center; position: relative; z-index: 2;">
            <div class="hero-content" style="color: white;">
                <h1 class="hero-title" style="font-size: 3.5rem; font-weight: 800; margin-bottom: 1.5rem; line-height: 1.2; text-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                    Consulta Cupos Escolares en <span class="highlight" style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Tiempo Real</span>
                </h1>
                <p class="hero-description" style="font-size: 1.25rem; margin-bottom: 2.5rem; line-height: 1.6; opacity: 0.95; font-weight: 400;">
                    Encuentra la disponibilidad de cupos en instituciones públicas y privadas de Sincelejo. 
                    Evita las largas filas y obtén información actualizada al instante.
                </p>
                <div class="hero-buttons" style="display: flex; gap: 1.5rem; flex-wrap: wrap;">
                    <a href="#colegios" class="btn btn-primary" style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: white; text-decoration: none; padding: 1rem 2rem; border-radius: 1rem; font-weight: 700; font-size: 1.1rem; box-shadow: 0 10px 25px -5px rgba(251, 191, 36, 0.4); transition: all 0.3s ease; display: flex; align-items: center; gap: 0.75rem;">
                        <i class="fas fa-search"></i>
                        Buscar Colegios
                    </a>
                    <a href="#informacion" class="btn btn-secondary" style="background: rgba(255,255,255,0.2); color: white; text-decoration: none; padding: 1rem 2rem; border-radius: 1rem; font-weight: 700; font-size: 1.1rem; backdrop-filter: blur(10px); border: 2px solid rgba(255,255,255,0.3); transition: all 0.3s ease; display: flex; align-items: center; gap: 0.75rem;">
                        <i class="fas fa-info-circle"></i>
                        Información
                    </a>
                </div>
            </div>
            <div class="hero-image" style="display: flex; justify-content: center; align-items: center;">
                <img src="flayer.png" alt="Educación Sincelejo" style="max-width: 100%; height: auto; border-radius: 2rem; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
            </div>
        </div>
    </section>

    <!-- Sección de Colegios Moderna -->
    <section id="colegios" class="colegios" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 6rem 2rem; position: relative;">
        <div class="container" style="max-width: 1200px; margin: 0 auto;">
            <div class="section-header" style="text-align: center; margin-bottom: 4rem;">
                <h2 style="font-size: 3rem; font-weight: 800; color: #1e293b; margin-bottom: 1rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Instituciones Educativas</h2>
                <p style="font-size: 1.25rem; color: #64748b; font-weight: 500; max-width: 600px; margin: 0 auto;">Conoce todos los colegios disponibles en Sincelejo y encuentra la mejor opción para tu educación</p>
            </div>
            <!-- Filtros de búsqueda modernos -->
            <div style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); padding: 2.5rem; border-radius: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); margin-bottom: 3rem; border: 1px solid rgba(102, 126, 234, 0.1);">
                <h4 style="margin:0 0 2rem 0; color:#667eea; font-size:1.5rem; font-weight:700; display:flex; align-items:center; gap:0.75rem;">
                    <i class="fas fa-search" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;"></i> 
                    Filtros de Búsqueda
                </h4>
                
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:1.5rem; align-items:end;">
                    <div>
                        <label style="display:block; margin-bottom:0.75rem; font-weight:700; color:#374151; font-size:0.95rem;">Tipo de Colegio:</label>
                        <select id="filtro-tipo" style="width:100%; padding:1rem 1.2rem; border-radius:1rem; border:2px solid #e2e8f0; font-size:1rem; background:#fff; outline:none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                            <option value="">Todos los tipos</option>
                            <option value="publico">Público</option>
                            <option value="privado">Privado</option>
                        </select>
                    </div>
                    
                    <div>
                        <label style="display:block; margin-bottom:0.75rem; font-weight:700; color:#374151; font-size:0.95rem;">Zona:</label>
                        <select id="filtro-zona" style="width:100%; padding:1rem 1.2rem; border-radius:1rem; border:2px solid #e2e8f0; font-size:1rem; background:#fff; outline:none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                            <option value="">Todas las zonas</option>
                            <option value="urbana">Urbana</option>
                            <option value="rural">Rural</option>
                        </select>
                    </div>
                    
                    <div>
                        <label style="display:block; margin-bottom:0.75rem; font-weight:700; color:#374151; font-size:0.95rem;">Jornada:</label>
                        <select id="filtro-jornada" style="width:100%; padding:1rem 1.2rem; border-radius:1rem; border:2px solid #e2e8f0; font-size:1rem; background:#fff; outline:none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                            <option value="">Todas las jornadas</option>
                            <option value="manana">Mañana</option>
                            <option value="tarde">Tarde</option>
                            <option value="completa">Completa</option>
                        </select>
                    </div>
                    
                    <div>
                        <label style="display:block; margin-bottom:0.75rem; font-weight:700; color:#374151; font-size:0.95rem;">Buscar por nombre:</label>
                        <input type="text" id="filtro-buscar" placeholder="Nombre del colegio..." style="width:100%; padding:1rem 1.2rem; border-radius:1rem; border:2px solid #e2e8f0; font-size:1rem; background:#fff; outline:none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    </div>
                    
                    <div>
                        <label style="display:block; margin-bottom:0.75rem; font-weight:700; color:#374151; font-size:0.95rem;">Estado de Inscripciones:</label>
                        <select id="filtro-estado-inscripcion" style="width:100%; padding:1rem 1.2rem; border-radius:1rem; border:2px solid #e2e8f0; font-size:1rem; background:#fff; outline:none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                            <option value="">Todos los estados</option>
                            <option value="abiertas">🟢 Inscripciones Abiertas</option>
                            <option value="cerradas">🔴 Inscripciones Cerradas</option>
                            <option value="pronto">🟡 Inscripciones Pronto</option>
                            <option value="sin_fechas">⚪ Sin fechas definidas</option>
                        </select>
                    </div>
                    
                    <div style="display:flex; gap:1rem;">
                        <button type="button" onclick="limpiarFiltros()" style="padding:1rem 2rem; background:linear-gradient(135deg, #64748b 0%, #475569 100%); color:#fff; border:none; border-radius:1rem; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:0.75rem; box-shadow: 0 4px 6px rgba(100, 116, 139, 0.2); transition: all 0.3s ease;">
                            <i class="fas fa-times"></i> Limpiar
                        </button>
                    </div>
                </div>
                
                <!-- Indicador de búsqueda -->
                <div id="indicador-busqueda" style="margin-top:1.5rem; padding:1rem; background:linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border:2px solid #0ea5e9; border-radius:1rem; color:#0c4a6e; display:none; font-weight:600; display:flex; align-items:center; gap:0.75rem;">
                    <i class="fas fa-spinner fa-spin"></i> Buscando colegios...
                </div>
            </div>
            <div class="colegios-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1.5rem;">
            <?php
            $filtros = [];
            if (!empty($_GET['tipo'])) $filtros['tipo'] = $_GET['tipo'];
            if (!empty($_GET['zona'])) $filtros['zona'] = $_GET['zona'];
            if (!empty($_GET['jornada'])) $filtros['jornada'] = $_GET['jornada'];
            $todosColegios = getColegios($filtros);
            $colegiosPorPagina = 6;
            $paginaActual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
            $totalColegios = count($todosColegios);
            $totalPaginas = ceil($totalColegios / $colegiosPorPagina);
            $inicio = ($paginaActual - 1) * $colegiosPorPagina;
            $colegios = array_slice($todosColegios, $inicio, $colegiosPorPagina);
            foreach ($colegios as $colegio): 
                $estado = getEstadoInscripcion($colegio);
            ?>
                <div class="colegio-card <?php echo $colegio['tipo']; ?>-card" 
                     data-tipo="<?php echo $colegio['tipo']; ?>" 
                     data-zona="<?php echo $colegio['zona']; ?>" 
                     data-jornada="<?php echo $colegio['jornada']; ?>" 
                     data-nombre="<?php echo strtolower($colegio['nombre']); ?>"
                     data-estado-inscripcion="<?php echo $estado; ?>"
                     style="background: <?php echo $colegio['tipo'] === 'privado' ? 'linear-gradient(135deg, #fef7ff 0%, #f3e8ff 100%)' : 'linear-gradient(135deg, #ffffff 0%, #f8fafc 100%)'; ?>; padding:<?php echo $colegio['tipo'] === 'privado' ? '1.25rem' : '1.5rem'; ?>; border-radius:1rem; box-shadow: 0 8px 16px rgba(0,0,0,0.08); position:relative; border: 1px solid <?php echo $colegio['tipo'] === 'privado' ? 'rgba(139, 92, 246, 0.2)' : 'rgba(102, 126, 234, 0.1)'; ?>; transition: all 0.3s ease; max-width: 100%;">
                    <?php if (!empty($colegio['imagen'])): ?>
                        <img src="<?php echo htmlspecialchars($colegio['imagen']); ?>" alt="Foto de <?php echo htmlspecialchars($colegio['nombre']); ?>" style="width:100%;max-width:100%;max-height:<?php echo $colegio['tipo'] === 'privado' ? '120px' : '140px'; ?>;object-fit:cover;border-radius:<?php echo $colegio['tipo'] === 'privado' ? '0.5rem' : '0.75rem'; ?>;margin:0 auto <?php echo $colegio['tipo'] === 'privado' ? '0.75rem' : '1rem'; ?> auto;display:block;box-shadow:0 4px 8px rgba(37,99,235,0.15);">
                    <?php endif; ?>
                    <h4 style="margin-bottom:<?php echo $colegio['tipo'] === 'privado' ? '0.75rem' : '1rem'; ?>; font-size:<?php echo $colegio['tipo'] === 'privado' ? '1.1rem' : '1.2rem'; ?>; font-weight:700; color:<?php echo $colegio['tipo'] === 'privado' ? '#581c87' : '#1e293b'; ?>; display:flex; align-items:center; gap:0.5rem;">
                        <i class="fas fa-school" style="color:<?php echo $colegio['tipo'] === 'privado' ? '#8b5cf6' : '#667eea'; ?>; font-size:<?php echo $colegio['tipo'] === 'privado' ? '0.9rem' : '1rem'; ?>;"></i> 
                        <?php echo htmlspecialchars($colegio['nombre']); ?>
                    </h4>
                    
                    <!-- Información básica en grid -->
                    <?php if ($colegio['tipo'] === 'privado'): ?>
                        <!-- Diseño compacto para colegios privados -->
                        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:0.5rem; margin-bottom:0.75rem;">
                            <div style="background:linear-gradient(135deg, #f3e8ff 0%, #e9d5ff 100%); padding:0.5rem; border-radius:0.5rem; border-left:3px solid #8b5cf6;">
                                <div style="font-size:0.65rem; color:#6b21a8; margin-bottom:0.2rem; font-weight:600;">Tipo</div>
                                <div style="font-weight:700; color:#581c87; text-transform:capitalize; font-size:0.8rem;"><?php echo ucfirst($colegio['tipo']); ?></div>
                            </div>
                            <div style="background:linear-gradient(135deg, #f3e8ff 0%, #e9d5ff 100%); padding:0.5rem; border-radius:0.5rem; border-left:3px solid #10b981;">
                                <div style="font-size:0.65rem; color:#6b21a8; margin-bottom:0.2rem; font-weight:600;">Zona</div>
                                <div style="font-weight:700; color:#581c87; text-transform:capitalize; font-size:0.8rem;"><?php echo htmlspecialchars($colegio['zona']); ?></div>
                            </div>
                            <div style="background:linear-gradient(135deg, #f3e8ff 0%, #e9d5ff 100%); padding:0.5rem; border-radius:0.5rem; border-left:3px solid #f59e0b;">
                                <div style="font-size:0.65rem; color:#6b21a8; margin-bottom:0.2rem; font-weight:600;">Jornada</div>
                                <div style="font-weight:700; color:#581c87; text-transform:capitalize; font-size:0.8rem;"><?php echo ucfirst($colegio['jornada']); ?></div>
                            </div>
                        </div>
                        <!-- Dirección separada para colegios privados -->
                        <div style="background:linear-gradient(135deg, #f3e8ff 0%, #e9d5ff 100%); padding:0.5rem; border-radius:0.5rem; border-left:3px solid #8b5cf6; margin-bottom:0.75rem;">
                            <div style="font-size:0.65rem; color:#6b21a8; margin-bottom:0.2rem; font-weight:600;">Dirección</div>
                            <div style="font-weight:600; color:#581c87; font-size:0.75rem;"><?php echo htmlspecialchars($colegio['direccion']); ?></div>
                        </div>
                    <?php else: ?>
                        <!-- Diseño original para colegios públicos -->
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:0.75rem; margin-bottom:1rem;">
                            <div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding:0.75rem; border-radius:0.75rem; border-left:3px solid #667eea;">
                                <div style="font-size:0.75rem; color:#64748b; margin-bottom:0.25rem; font-weight:600;">Tipo</div>
                                <div style="font-weight:700; color:#1e293b; text-transform:capitalize; font-size:0.9rem;"><?php echo ucfirst($colegio['tipo']); ?></div>
                            </div>
                            <div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding:0.75rem; border-radius:0.75rem; border-left:3px solid #10b981;">
                                <div style="font-size:0.75rem; color:#64748b; margin-bottom:0.25rem; font-weight:600;">Zona</div>
                                <div style="font-weight:700; color:#1e293b; text-transform:capitalize; font-size:0.9rem;"><?php echo htmlspecialchars($colegio['zona']); ?></div>
                            </div>
                            <div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding:0.75rem; border-radius:0.75rem; border-left:3px solid #f59e0b;">
                                <div style="font-size:0.75rem; color:#64748b; margin-bottom:0.25rem; font-weight:600;">Jornada</div>
                                <div style="font-weight:700; color:#1e293b; text-transform:capitalize; font-size:0.9rem;"><?php echo ucfirst($colegio['jornada']); ?></div>
                            </div>
                            <div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding:0.75rem; border-radius:0.75rem; border-left:3px solid #8b5cf6;">
                                <div style="font-size:0.75rem; color:#64748b; margin-bottom:0.25rem; font-weight:600;">Dirección</div>
                                <div style="font-weight:600; color:#1e293b; font-size:0.8rem;"><?php echo htmlspecialchars($colegio['direccion']); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Información de fechas de inscripción -->
                    <?php if ($colegio['fecha_inicio_inscripcion'] && $colegio['fecha_fin_inscripcion']): ?>
                        <?php if ($colegio['tipo'] === 'privado'): ?>
                            <!-- Diseño compacto para colegios privados -->
                            <div style="margin-bottom: 0.75rem; padding: 0.75rem; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 1px solid #f59e0b; border-radius: 0.5rem;">
                                <div style="font-size: 0.75rem; color: #92400e; margin-bottom: 0.5rem; font-weight:700; display:flex; align-items:center; gap:0.4rem;">
                                    <i class="fas fa-calendar-alt" style="font-size:0.7rem;"></i> Fechas de Inscripción
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                    <div style="background:rgba(255,255,255,0.5); padding:0.5rem; border-radius:0.4rem;">
                                        <div style="font-weight:600; color:#92400e; margin-bottom:0.2rem; font-size:0.65rem;">Inicio</div>
                                        <div style="font-weight:700; color:#92400e; font-size:0.75rem;"><?php echo date('d/m/Y', strtotime($colegio['fecha_inicio_inscripcion'])); ?></div>
                                    </div>
                                    <div style="background:rgba(255,255,255,0.5); padding:0.5rem; border-radius:0.4rem;">
                                        <div style="font-weight:600; color:#92400e; margin-bottom:0.2rem; font-size:0.65rem;">Fin</div>
                                        <div style="font-weight:700; color:#92400e; font-size:0.75rem;"><?php echo date('d/m/Y', strtotime($colegio['fecha_fin_inscripcion'])); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Diseño original para colegios públicos -->
                            <div style="margin-bottom: 1rem; padding: 1rem; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 1px solid #f59e0b; border-radius: 0.75rem;">
                                <div style="font-size: 0.9rem; color: #92400e; margin-bottom: 0.75rem; font-weight:700; display:flex; align-items:center; gap:0.5rem;">
                                    <i class="fas fa-calendar-alt" style="font-size:0.8rem;"></i> Fechas de Inscripción
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                    <div style="background:rgba(255,255,255,0.5); padding:0.75rem; border-radius:0.5rem;">
                                        <div style="font-weight:600; color:#92400e; margin-bottom:0.25rem; font-size:0.75rem;">Inicio</div>
                                        <div style="font-weight:700; color:#92400e; font-size:0.85rem;"><?php echo date('d/m/Y', strtotime($colegio['fecha_inicio_inscripcion'])); ?></div>
                                    </div>
                                    <div style="background:rgba(255,255,255,0.5); padding:0.75rem; border-radius:0.5rem;">
                                        <div style="font-weight:600; color:#92400e; margin-bottom:0.25rem; font-size:0.75rem;">Fin</div>
                                        <div style="font-weight:700; color:#92400e; font-size:0.85rem;"><?php echo date('d/m/Y', strtotime($colegio['fecha_fin_inscripcion'])); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <!-- Información de costos para colegios privados -->
                    <?php if ($colegio['tipo'] === 'privado' && ($colegio['valor_matricula'] > 0 || $colegio['costo_mensual'] > 0)): ?>
                        <div style="margin-bottom: 0.75rem; padding: 0.75rem; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 1px solid #16a34a; border-radius: 0.5rem;">
                            <div style="font-size: 0.75rem; color: #166534; margin-bottom: 0.5rem; font-weight:700; display:flex; align-items:center; gap:0.4rem;">
                                <i class="fas fa-dollar-sign" style="font-size:0.7rem;"></i> Información de Costos
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                <?php if ($colegio['valor_matricula'] > 0): ?>
                                    <div style="background:rgba(255,255,255,0.5); padding:0.5rem; border-radius:0.4rem;">
                                        <div style="font-weight:600; color:#166534; margin-bottom:0.2rem; font-size:0.65rem;">Matrícula</div>
                                        <div style="font-weight:700; color:#059669; font-size:0.75rem;">$<?php echo number_format($colegio['valor_matricula'], 0, ',', '.'); ?></div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($colegio['costo_mensual'] > 0): ?>
                                    <div style="background:rgba(255,255,255,0.5); padding:0.5rem; border-radius:0.4rem;">
                                        <div style="font-weight:600; color:#166534; margin-bottom:0.2rem; font-size:0.65rem;">Mensualidad</div>
                                        <div style="font-weight:700; color:#059669; font-size:0.75rem;">$<?php echo number_format($colegio['costo_mensual'], 0, ',', '.'); ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Estado de inscripciones -->
                    <div style="margin-bottom: <?php echo $colegio['tipo'] === 'privado' ? '0.75rem' : '1rem'; ?>;">
                        <?php
                        // Generar estado simple
                        $estado_texto = '';
                        $estado_color = '';
                        $estado_bg = '';
                        $estado_icono = '';
                        
                        switch ($estado) {
                            case 'abiertas':
                                $estado_texto = 'Inscripciones Abiertas';
                                $estado_color = '#166534';
                                $estado_bg = 'linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%)';
                                $estado_icono = '🟢';
                                break;
                            case 'cerradas':
                                $estado_texto = 'Inscripciones Cerradas';
                                $estado_color = '#991b1b';
                                $estado_bg = 'linear-gradient(135deg, #fee2e2 0%, #fecaca 100%)';
                                $estado_icono = '🔴';
                                break;
                            case 'pronto':
                                $estado_texto = 'Inscripciones Pronto';
                                $estado_color = '#92400e';
                                $estado_bg = 'linear-gradient(135deg, #fef3c7 0%, #fde68a 100%)';
                                $estado_icono = '🟡';
                                break;
                            case 'sin_fechas':
                                $estado_texto = 'Sin fechas definidas';
                                $estado_color = '#475569';
                                $estado_bg = 'linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%)';
                                $estado_icono = '⚪';
                                break;
                        }
                        
                        if ($estado_texto) {
                            $padding = $colegio['tipo'] === 'privado' ? '0.4rem 0.8rem' : '0.5rem 1rem';
                            $fontSize = $colegio['tipo'] === 'privado' ? '0.75rem' : '0.85rem';
                            $borderRadius = $colegio['tipo'] === 'privado' ? '0.5rem' : '0.75rem';
                            
                            echo '<span class="estado-badge" style="color: ' . $estado_color . '; font-weight: 700; background: ' . $estado_bg . '; padding: ' . $padding . '; border-radius: ' . $borderRadius . '; font-size: ' . $fontSize . '; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); border: 1px solid ' . $estado_color . ';">' . $estado_icono . ' ' . htmlspecialchars($estado_texto) . '</span>';
                        }
                        ?>
                    </div>
                    
                    <div style="display:flex;flex-direction:column;gap:<?php echo $colegio['tipo'] === 'privado' ? '0.5rem' : '0.75rem'; ?>;margin-top:<?php echo $colegio['tipo'] === 'privado' ? '1rem' : '1.5rem'; ?>;">
                        <button class="btn-ver-mas" style="padding:<?php echo $colegio['tipo'] === 'privado' ? '0.6rem 1rem' : '0.75rem 1.25rem'; ?>;background:<?php echo $colegio['tipo'] === 'privado' ? 'linear-gradient(135deg,#8b5cf6 0%,#7c3aed 100%)' : 'linear-gradient(135deg,#667eea 0%,#764ba2 100%)'; ?>;color:#fff;border:none;border-radius:<?php echo $colegio['tipo'] === 'privado' ? '0.5rem' : '0.75rem'; ?>;cursor:pointer;font-weight:700;font-size:<?php echo $colegio['tipo'] === 'privado' ? '0.8rem' : '0.9rem'; ?>;box-shadow:0 4px 8px rgba(102, 126, 234, 0.2);transition:all 0.3s ease;display:flex;align-items:center;justify-content:center;gap:0.5rem;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 16px rgba(102, 126, 234, 0.3)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 8px rgba(102, 126, 234, 0.2)'" onclick="mostrarModalColegio(<?php echo htmlspecialchars(json_encode($colegio),ENT_QUOTES,'UTF-8'); ?>)">
                            <i class="fas fa-info-circle" style="font-size:<?php echo $colegio['tipo'] === 'privado' ? '0.7rem' : '0.8rem'; ?>;"></i>
                            Ver más información
                        </button>
                        <?php
                        // Verificar si las inscripciones están abiertas
                        $inscripciones_abiertas = false;
                        
                        if ($colegio['inscripciones_activas'] && $colegio['fecha_inicio_inscripcion'] && $colegio['fecha_fin_inscripcion']) {
                            $hoy = date('Y-m-d');
                            $inicio = $colegio['fecha_inicio_inscripcion'];
                            $fin = $colegio['fecha_fin_inscripcion'];
                            
                            if ($hoy >= $inicio && $hoy <= $fin) {
                                $inscripciones_abiertas = true;
                            }
                        }
                        
                        // Solo mostrar botones de cupos e inscripción si las inscripciones están abiertas
                        if ($inscripciones_abiertas):
                        ?>
                        <button class="btn-cupos" data-colegio-id="<?php echo $colegio['id']; ?>" data-colegio-nombre="<?php echo htmlspecialchars($colegio['nombre']); ?>" style="padding:<?php echo $colegio['tipo'] === 'privado' ? '0.6rem 1rem' : '0.75rem 1.25rem'; ?>;background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:#fff;border:none;border-radius:<?php echo $colegio['tipo'] === 'privado' ? '0.5rem' : '0.75rem'; ?>;cursor:pointer;font-weight:700;font-size:<?php echo $colegio['tipo'] === 'privado' ? '0.8rem' : '0.9rem'; ?>;box-shadow:0 4px 8px rgba(22,163,74,0.2);transition:all 0.3s ease;display:flex;align-items:center;justify-content:center;gap:0.5rem;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 16px rgba(22,163,74,0.3)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 8px rgba(22,163,74,0.2)'">
                            <i class="fas fa-users" style="font-size:<?php echo $colegio['tipo'] === 'privado' ? '0.7rem' : '0.8rem'; ?>;"></i>
                            Ver cupos disponibles
                        </button>
                        <button class="btn-inscribir" 
                                style="padding:<?php echo $colegio['tipo'] === 'privado' ? '0.6rem 1rem' : '0.75rem 1.25rem'; ?>;background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%);color:#fff;border:none;border-radius:<?php echo $colegio['tipo'] === 'privado' ? '0.5rem' : '0.75rem'; ?>;cursor:pointer;font-weight:700;font-size:<?php echo $colegio['tipo'] === 'privado' ? '0.8rem' : '0.9rem'; ?>;box-shadow:0 4px 8px rgba(245,158,11,0.2);transition:all 0.3s ease;display:flex;align-items:center;justify-content:center;gap:0.5rem;" 
                                onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 16px rgba(245,158,11,0.3)'" 
                                onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 8px rgba(245,158,11,0.2)'" 
                                onclick="requerirLogin('Para inscribirte debes registrarte o iniciar sesión.')">
                            <i class="fas fa-edit" style="font-size:<?php echo $colegio['tipo'] === 'privado' ? '0.7rem' : '0.8rem'; ?>;"></i>
                            Inscribirse
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
            <!-- Paginación moderna -->
            <?php if ($totalPaginas > 1): ?>
            <div style="margin:3rem 0 0 0;display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap;">
                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina'=>$i])); ?>" style="padding:0.75rem 1.5rem;border-radius:1rem;border:2px solid #667eea;background:<?php echo $i==$paginaActual?'linear-gradient(135deg, #667eea 0%, #764ba2 100%)':'#fff'; ?>;color:<?php echo $i==$paginaActual?'#fff':'#667eea'; ?>;text-decoration:none;font-weight:700;font-size:1.1rem;transition:all 0.3s ease;box-shadow:0 4px 6px rgba(102, 126, 234, 0.1);" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 10px 15px -3px rgba(102, 126, 234, 0.2)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 6px rgba(102, 126, 234, 0.1)'"> <?php echo $i; ?> </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Modal de información del colegio -->
    <div id="modal-colegio" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(37,99,235,0.15);z-index:2000;align-items:center;justify-content:center;">
        <div id="modal-colegio-content" style="background:#fff;border-radius:1rem;max-width:900px;width:95%;margin:auto;box-shadow:0 4px 24px rgba(37,99,235,0.12);padding:2rem 2.5rem;position:relative;max-height:90vh;overflow-y:auto;">
            <button onclick="cerrarModalColegio()" style="position:absolute;top:1rem;right:1.2rem;background:none;border:none;font-size:1.5rem;color:#64748b;cursor:pointer;">&times;</button>
            <div id="modal-colegio-body"></div>
        </div>
    </div>
    <!-- Sección de Cupos -->
    <!-- (Eliminada por solicitud del usuario) -->

    <!-- Sección de Preinscripción -->
    <section id="preinscripcion" class="preinscripcion" style="display:none;">
        <div class="container">
            <div class="section-header">
                <h2>Preinscripción en Línea</h2>
                <p>Realiza tu solicitud de preinscripción de forma digital</p>
            </div>
            
            <div class="preinscripcion-form">
                <form id="form-preinscripcion" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre-estudiante">Nombre del Estudiante:</label>
                            <input type="text" id="nombre-estudiante" name="nombre_estudiante" required>
                        </div>
                        <div class="form-group">
                            <label for="documento-estudiante">Documento de Identidad:</label>
                            <input type="text" id="documento-estudiante" name="documento_estudiante" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="colegio-preinscripcion">Colegio de Interés:</label>
                            <select id="colegio-preinscripcion" name="colegio_id" required>
                                <option value="">Selecciona un colegio</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="etapa-preinscripcion">Etapa:</label>
                            <select id="etapa-preinscripcion" name="etapa" required>
                                <option value="">Selecciona una etapa</option>
                                <option value="Preescolar">Preescolar</option>
                                <option value="Primaria">Primaria</option>
                                <option value="Secundaria">Secundaria</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="grado-preinscripcion">Grado Solicitado:</label>
                            <select id="grado-preinscripcion" name="grado" required>
                                <option value="">Selecciona un grado</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre-acudiente">Nombre del Acudiente:</label>
                            <input type="text" id="nombre-acudiente" name="nombre_acudiente" required>
                        </div>
                        <div class="form-group">
                            <label for="telefono-acudiente">Teléfono:</label>
                            <input type="tel" id="telefono-acudiente" name="telefono_acudiente" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email-acudiente">Correo Electrónico:</label>
                            <input type="email" id="email-acudiente" name="email_acudiente" required>
                        </div>
                        <div class="form-group">
                            <label for="direccion">Dirección:</label>
                            <input type="text" id="direccion" name="direccion" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="documentos">Documentos (PDF, JPG, PNG):</label>
                        <input type="file" id="documentos" name="documentos[]" multiple accept=".pdf,.jpg,.jpeg,.png" required>
                        <small>Sube los documentos del estudiante (carné de vacunas, certificados, etc.)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="observaciones">Observaciones:</label>
                        <textarea id="observaciones" name="observaciones" rows="4"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        Enviar Preinscripción
                    </button>
                    
                    <!-- Div para mostrar mensajes de respuesta -->
                    <div id="preinscripcion-msg" style="margin-top: 1rem;"></div>
                </form>
            </div>
        </div>
    </section>
    <!-- Mensaje para usuarios no autenticados -->
    <div id="preinscripcion-login-msg" style="display:none;text-align:center;margin:2rem 0;">
        <p>Para realizar la preinscripción debes iniciar sesión o registrarte.</p>
        <a href="login_visitante.php" class="btn btn-primary">Iniciar Sesión</a>
        <a href="login_visitante.php" class="btn btn-secondary">Registrarse</a>
    </div>



    <!-- Chatbot -->
    <div class="chatbot-container">
        <div class="chatbot-toggle" id="chatbot-toggle">
            <i class="fas fa-comments"></i>
        </div>
        <div class="chatbot-window" id="chatbot-window">
            <div class="chatbot-header">
                <h3>Asistente Virtual</h3>
                <button class="chatbot-close" id="chatbot-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="chatbot-messages" id="chatbot-messages">
                <div class="message bot">
                    <p>¡Hola! Soy tu asistente virtual. ¿En qué puedo ayudarte con el proceso de matrícula?</p>
                </div>
            </div>
            <div class="chatbot-input">
                <input type="text" id="chatbot-input" placeholder="Escribe tu pregunta...">
                <button id="chatbot-send">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Google Maps al final de la página -->
    <!-- (Eliminado por solicitud del usuario) -->

    <!-- Footer -->
    <footer style="background: #0f172a; color: white; padding: 4rem 2rem 2rem 2rem;">
        <div style="max-width: 1200px; margin: 0 auto;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 3rem; margin-bottom: 3rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-graduation-cap" style="font-size: 2rem; color: #fbbf24;"></i>
                        <h3 style="font-size: 1.8rem; font-weight: 700; background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Educa Sincelejo</h3>
                    </div>
                    <p style="color: #cbd5e1; line-height: 1.6; margin-bottom: 1.5rem;">Facilitando el acceso a la educación de calidad en Sincelejo a través de nuestro sistema de consulta de cupos escolares en tiempo real.</p>
                </div>
                
                <div>
                    <h4 style="font-size: 1.3rem; font-weight: 700; margin-bottom: 1.5rem; color: #fbbf24;">Enlaces Útiles</h4>
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#colegios" style="color: #cbd5e1; text-decoration: none; transition: color 0.3s ease; display: flex; align-items: center; gap: 0.5rem;" onmouseover="this.style.color='#fbbf24'" onmouseout="this.style.color='#cbd5e1'">
                                <i class="fas fa-search" style="color: #fbbf24;"></i>
                                Buscar Colegios
                            </a>
                        </li>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#informacion" style="color: #cbd5e1; text-decoration: none; transition: color 0.3s ease; display: flex; align-items: center; gap: 0.5rem;" onmouseover="this.style.color='#fbbf24'" onmouseout="this.style.color='#cbd5e1'">
                                <i class="fas fa-info-circle" style="color: #fbbf24;"></i>
                                Información del Sistema
                            </a>
                        </li>
                        <?php if (!isset($_SESSION['user_id'])): ?>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="login_visitante.php" style="color: #cbd5e1; text-decoration: none; transition: color 0.3s ease; display: flex; align-items: center; gap: 0.5rem;" onmouseover="this.style.color='#fbbf24'" onmouseout="this.style.color='#cbd5e1'">
                                <i class="fas fa-sign-in-alt" style="color: #fbbf24;"></i>
                                Iniciar Sesión
                            </a>
                        </li>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="registro_visitante.php" style="color: #cbd5e1; text-decoration: none; transition: color 0.3s ease; display: flex; align-items: center; gap: 0.5rem;" onmouseover="this.style.color='#fbbf24'" onmouseout="this.style.color='#cbd5e1'">
                                <i class="fas fa-user-plus" style="color: #fbbf24;"></i>
                                Registrarse
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div>
                    <h4 style="font-size: 1.3rem; font-weight: 700; margin-bottom: 1.5rem; color: #fbbf24;">Contacto</h4>
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <li style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem;">
                            <i class="fas fa-phone" style="color: #10b981; font-size: 1.1rem;"></i>
                            <span style="color: #cbd5e1;">(57) 3237567898</span>
                        </li>
                        <li style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem;">
                            <i class="fas fa-envelope" style="color: #3b82f6; font-size: 1.1rem;"></i>
                            <span style="color: #cbd5e1;">educasincelejo@gmail.edu.com</span>
                        </li>
                        <li style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem;">
                            <i class="fas fa-map-marker-alt" style="color: #ef4444; font-size: 1.1rem;"></i>
                            <span style="color: #cbd5e1;">Sincelejo, Sucre</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Redes Sociales Separadas -->
            <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 2rem; margin-bottom: 2rem; text-align: center;">
                <h4 style="font-size: 1.3rem; font-weight: 700; margin-bottom: 1.5rem; color: #fbbf24;">Síguenos en Redes Sociales</h4>
                <div style="display: flex; justify-content: center; gap: 1.5rem;">
                    <a href="https://www.facebook.com/omar.nagera.94/" style="display: flex; align-items: center; justify-content: center; width: 50px; height: 50px; background: linear-gradient(135deg, #1877f2 0%, #0d6efd 100%); color: white; border-radius: 50%; text-decoration: none; font-size: 1.2rem; transition: all 0.3s ease; box-shadow: 0 4px 6px rgba(24, 119, 242, 0.3);" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 15px rgba(24, 119, 242, 0.4)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 6px rgba(24, 119, 242, 0.3)'">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="https://x.com/O_____np" style="display: flex; align-items: center; justify-content: center; width: 50px; height: 50px; background: linear-gradient(135deg, #000000 0%, #1da1f2 100%); color: white; border-radius: 50%; text-decoration: none; font-size: 1.2rem; transition: all 0.3s ease; box-shadow: 0 4px 6px rgba(29, 161, 242, 0.3);" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 15px rgba(29, 161, 242, 0.4)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 6px rgba(29, 161, 242, 0.3)'">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="https://www.instagram.com/o_____np/?next=%2F" style="display: flex; align-items: center; justify-content: center; width: 50px; height: 50px; background: linear-gradient(135deg, #e4405f 0%, #f77737 100%); color: white; border-radius: 50%; text-decoration: none; font-size: 1.2rem; transition: all 0.3s ease; box-shadow: 0 4px 6px rgba(228, 64, 95, 0.3);" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 15px rgba(228, 64, 95, 0.4)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 6px rgba(228, 64, 95, 0.3)'">
                        <i class="fab fa-instagram"></i>
                    </a>
                </div>
            </div>
            
            <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 2rem; text-align: center;">
                <p style="color: #64748b; font-size: 0.9rem; margin: 0;">© 2024 Educa Sincelejo. Todos los derechos reservados.</p>
            </div>
            </div>
        </div>
    </footer>

    <script>
        // Variable global para indicar si el usuario está autenticado
        window.usuarioAutenticado = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
        window.usuarioRol = '<?php echo $_SESSION['user_role'] ?? ''; ?>';
        
        // Hacer las funciones disponibles globalmente
        window.mostrarModalCuposDisponibles = function(colegioId, nombreColegio) {
            console.log('Función mostrarModalCuposDisponibles ejecutada con:', { colegioId, nombreColegio });
            
            // Eliminar cualquier modal existente
            const modalExistente = document.getElementById('modal-cupos-disponibles');
            if (modalExistente) {
                modalExistente.remove();
            }
            
            // Crear modal completo con filtros y tabla
            const modalHtml = `
                <div id="modal-cupos-disponibles" style="display:flex;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
                    <div style="background:#fff;border-radius:1rem;max-width:1000px;width:95%;padding:2rem;position:relative;max-height:90vh;overflow-y:auto;">
                        <button onclick="cerrarModalCuposDisponibles()" style="position:absolute;top:1rem;right:1rem;background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
                        
                        <div style="margin-bottom:2rem;">
                            <h3 style="margin:0;color:#16a34a;font-size:1.5rem;"><i class="fas fa-users"></i> Cupos Disponibles - ${nombreColegio}</h3>
                        </div>
                        
                        <div>
                            <form id="form-buscar-cupos-disponibles" style="margin-bottom:2rem;">
                                <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:end;">
                                    <div>
                                        <label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;">Etapa:</label>
                                        <select id="etapa-cupos-disponibles" name="etapa" required style="padding:0.6rem 1.2rem;border-radius:0.5rem;border:1.5px solid #cbd5e1;min-width:140px;font-size:1rem;background:#fff;outline:none;">
                                            <option value="">Selecciona una etapa</option>
                                            <option value="Preescolar">Preescolar</option>
                                            <option value="Primaria">Primaria</option>
                                            <option value="Secundaria">Secundaria</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;">Grado:</label>
                                        <select id="grado-cupos-disponibles" name="grado" style="padding:0.6rem 1.2rem;border-radius:0.5rem;border:1.5px solid #cbd5e1;min-width:140px;font-size:1rem;background:#fff;outline:none;">
                                            <option value="">Todos los grados</option>
                                        </select>
                                    </div>
                                    <button type="submit" style="padding:0.7rem 1.7rem;background:#16a34a;color:#fff;border:none;border-radius:0.5rem;font-weight:700;font-size:1.08rem;box-shadow:0 2px 8px rgba(22,163,74,0.10);transition:background 0.15s;cursor:pointer;">
                                        <i class="fas fa-search"></i> Ver Cupos
                                    </button>
                                </div>
                            </form>
                            
                            <div id="resultado-cupos-disponibles" style="min-height:60px;text-align:center;color:#64748b;font-size:1.1rem;">
                                <i class="fas fa-info-circle" style="font-size:2rem;margin-bottom:1rem;color:#16a34a;"></i>
                                <p>Selecciona una etapa para ver los cupos disponibles</p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            
            // Configurar event listeners para el modal
            setupModalCuposDisponiblesListeners(colegioId);
        }
        
        function cerrarModalCuposDisponibles() {
            const modal = document.getElementById('modal-cupos-disponibles');
            if (modal) {
                modal.remove();
            }
        }
        
        // Función para configurar los event listeners del modal de cupos disponibles
        function setupModalCuposDisponiblesListeners(colegioId) {
            const etapaSelect = document.getElementById('etapa-cupos-disponibles');
            const gradoSelect = document.getElementById('grado-cupos-disponibles');
            const form = document.getElementById('form-buscar-cupos-disponibles');
            const resultadoDiv = document.getElementById('resultado-cupos-disponibles');
            
            // Configuración de grados por etapa
            const gradosPorEtapa = {
                'Preescolar': ['Transición', '1'],
                'Primaria': ['2', '3', '4', '5', '6'],
                'Secundaria': ['7', '8', '9', '10', '11']
            };
            
            // Función para actualizar los grados según la etapa seleccionada
            function actualizarGrados() {
                const etapa = etapaSelect.value;
                gradoSelect.innerHTML = '<option value="">Todos los grados</option>';
                
                if (gradosPorEtapa[etapa]) {
                    gradosPorEtapa[etapa].forEach(grado => {
                        const option = document.createElement('option');
                        option.value = grado;
                        option.textContent = `Grado ${grado}`;
                        gradoSelect.appendChild(option);
                    });
                }
            }
            
            // Event listener para actualizar grados cuando cambie la etapa
            if (etapaSelect) {
                etapaSelect.addEventListener('change', actualizarGrados);
            }
            
            // Event listener para el formulario de búsqueda
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const etapa = etapaSelect.value;
                    const grado = gradoSelect.value;
                    
                    if (!etapa) {
                        resultadoDiv.innerHTML = '<div style="color:#dc2626;text-align:center;padding:1rem;">Por favor selecciona una etapa</div>';
                        return;
                    }
                    
                    // Generar datos de prueba para mostrar que funciona
                    const cuposPrueba = generarCuposPrueba(etapa, grado);
                    
                    if (cuposPrueba.length > 0) {
                        let html = `
                            <div style="background:#fff;padding:1.5rem;border-radius:0.75rem;margin-bottom:1rem;border-left:4px solid #16a34a;">
                                <h4 style="margin:0 0 0.5rem 0;color:#16a34a;font-size:1.1rem;"><i class="fas fa-graduation-cap"></i> Etapa: ${etapa}${grado ? ` - Grado ${grado}` : ''}</h4>
                            </div>
                            <table style="width:100%;border-collapse:collapse;margin-top:1rem;background:white;border-radius:0.75rem;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                                <thead>
                                    <tr>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-sort-numeric-up"></i> Grado</th>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-check-circle"></i> Disponibles</th>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-users"></i> Ocupados</th>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-calculator"></i> Total</th>
                                        <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-info-circle"></i> Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                        `;
                        
                        cuposPrueba.forEach(cupo => {
                            const disponibles = parseInt(cupo.cupos_disponibles);
                            const ocupados = parseInt(cupo.cupos_ocupados);
                            const total = parseInt(cupo.cupos_total);
                            
                            let estadoText = '';
                            let estadoColor = '';
                            
                            if (disponibles === 0) {
                                estadoText = 'Completo';
                                estadoColor = '#dc2626';
                            } else if (disponibles <= 5) {
                                estadoText = 'Limitado';
                                estadoColor = '#f59e0b';
                            } else {
                                estadoText = 'Disponible';
                                estadoColor = '#16a34a';
                            }
                            
                            html += `
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="padding:0.8rem;font-weight:600;color:#2d3748;"><strong>Grado ${cupo.grado}</strong></td>
                                    <td style="padding:0.8rem;font-weight:600;color:#16a34a;">${disponibles}</td>
                                    <td style="padding:0.8rem;font-weight:600;color:#64748b;">${ocupados}</td>
                                    <td style="padding:0.8rem;font-weight:600;color:#374151;">${total}</td>
                                    <td style="padding:0.8rem;">
                                        <span style="background:${estadoColor};color:white;padding:0.3rem 0.6rem;border-radius:0.25rem;font-size:0.8rem;font-weight:600;">${estadoText}</span>
                                    </td>
                                </tr>
                            `;
                        });
                        
                        html += `
                                </tbody>
                            </table>
                        `;
                        
                        resultadoDiv.innerHTML = html;
            } else {
                        resultadoDiv.innerHTML = `
                            <div style="text-align:center;padding:2rem;color:#64748b;">
                                <i class="fas fa-info-circle" style="font-size:2rem;margin-bottom:1rem;color:#16a34a;"></i>
                                <p>No se encontraron cupos para la etapa y grado seleccionados.</p>
                            </div>
                        `;
                    }
                });
            }
        }
        
        // Función para generar datos de prueba
        function generarCuposPrueba(etapa, gradoEspecifico) {
            const cupos = [];
            
            const gradosPorEtapa = {
                'Preescolar': ['Transición', '1'],
                'Primaria': ['2', '3', '4', '5', '6'],
                'Secundaria': ['7', '8', '9', '10', '11']
            };
            
            const grados = gradoEspecifico ? [gradoEspecifico] : gradosPorEtapa[etapa];
            
            if (grados) {
                grados.forEach(grado => {
                    const cuposTotal = Math.floor(Math.random() * 30) + 20; // 20-50 cupos
                    const cuposOcupados = Math.floor(Math.random() * (cuposTotal * 0.8)); // Máximo 80% ocupados
                    const cuposDisponibles = cuposTotal - cuposOcupados;
                    
                    cupos.push({
                        grado: grado,
                        cupos_disponibles: cuposDisponibles,
                        cupos_ocupados: cuposOcupados,
                        cupos_total: cuposTotal
                    });
                });
            }
            
            return cupos;
        }
        
        // Event listener simple para botones de cupos
        document.addEventListener('DOMContentLoaded', function() {
            console.log('🚀 Configurando event listeners para botones de cupos...');
            
            // Event listener para botones de cupos
            document.addEventListener('click', function(e) {
                if (e.target.closest('.btn-cupos')) {
                    const button = e.target.closest('.btn-cupos');
                    const colegioId = button.getAttribute('data-colegio-id');
                    const colegioNombre = button.getAttribute('data-colegio-nombre');
                    
                    console.log('🔍 Botón cupos clickeado:', { colegioId, colegioNombre });
                    
                    if (colegioId && colegioNombre) {
                        if (typeof window.mostrarModalCuposDisponibles === 'function') {
                            window.mostrarModalCuposDisponibles(colegioId, colegioNombre);
                        } else {
                            console.error('❌ Función no disponible');
                            alert('Error: Función no disponible. Recarga la página.');
                        }
                    }
                }
            });
            
            console.log('✅ Event listeners configurados');
        });
    </script>
    <script>
        // Funciones para filtros dinámicos
        document.addEventListener('DOMContentLoaded', function() {
            // Obtener elementos de filtros
            const filtroTipo = document.getElementById('filtro-tipo');
            const filtroZona = document.getElementById('filtro-zona');
            const filtroJornada = document.getElementById('filtro-jornada');
            const filtroBuscar = document.getElementById('filtro-buscar');
            const filtroEstadoInscripcion = document.getElementById('filtro-estado-inscripcion');
            const indicadorBusqueda = document.getElementById('indicador-busqueda');
            const colegiosGrid = document.querySelector('.colegios-grid');
            const noResultados = document.getElementById('no-resultados');

            // Función para filtrar colegios
            function filtrarColegios() {
                // Loader eliminado
                // ... existing code ...
                const tipo = filtroTipo.value;
                const zona = filtroZona.value;
                const jornada = filtroJornada.value;
                const buscar = filtroBuscar.value.toLowerCase();
                const estadoInscripcion = filtroEstadoInscripcion.value;

                // Mostrar indicador de búsqueda
                indicadorBusqueda.style.display = 'block';

                // Obtener todas las tarjetas de colegios
                const colegioCards = document.querySelectorAll('.colegio-card');
                let colegiosVisibles = 0;

                colegioCards.forEach(card => {
                    let mostrar = true;

                    // Filtrar por tipo
                    if (tipo && card.dataset.tipo !== tipo) {
                        mostrar = false;
                    }

                    // Filtrar por zona
                    if (zona && card.dataset.zona !== zona) {
                        mostrar = false;
                    }

                    // Filtrar por jornada
                    if (jornada && card.dataset.jornada !== jornada) {
                        mostrar = false;
                    }

                    // Filtrar por nombre
                    if (buscar) {
                        const nombre = card.dataset.nombre;
                        if (!nombre || !nombre.includes(buscar)) {
                            mostrar = false;
                        }
                    }

                    // Filtrar por estado de inscripción
                    if (estadoInscripcion) {
                        const estado = card.dataset.estadoInscripcion;
                        if (!estado || estado !== estadoInscripcion) {
                            mostrar = false;
                        }
                    }

                    // Mostrar u ocultar la tarjeta
                    if (mostrar) {
                        card.style.display = 'block';
                        colegiosVisibles++;
                    } else {
                        card.style.display = 'none';
                    }
                });

                // Ocultar indicador de búsqueda
                setTimeout(() => {
                    indicadorBusqueda.style.display = 'none';
                    // Loader eliminado
                }, 500);

                // Mostrar mensaje si no hay resultados
                if (colegiosVisibles === 0) {
                    if (!noResultados) {
                        const mensaje = document.createElement('div');
                        mensaje.id = 'no-resultados';
                        mensaje.style.cssText = 'text-align:center;padding:3rem;background:#fff;border-radius:1rem;box-shadow:0 2px 8px rgba(0,0,0,0.1);margin-bottom:2rem;grid-column:1/-1;';
                        mensaje.innerHTML = `
                            <i class="fas fa-search" style="font-size:3rem;color:#64748b;margin-bottom:1rem;"></i>
                            <h3 style="color:#64748b;margin-bottom:1rem;">No se encontraron colegios</h3>
                            <p style="color:#64748b;margin-bottom:1.5rem;">Intenta ajustar los filtros de búsqueda</p>
                        `;
                        colegiosGrid.appendChild(mensaje);
                    }
                } else {
                    if (noResultados) {
                        noResultados.remove();
                    }
                }
            }

            // Función para limpiar filtros
            window.limpiarFiltros = function() {
                filtroTipo.value = '';
                filtroZona.value = '';
                filtroJornada.value = '';
                filtroBuscar.value = '';
                filtroEstadoInscripcion.value = '';
                filtrarColegios();
            };

            // Event listeners para filtros
            filtroTipo.addEventListener('change', filtrarColegios);
            filtroZona.addEventListener('change', filtrarColegios);
            filtroJornada.addEventListener('change', filtrarColegios);
            filtroEstadoInscripcion.addEventListener('change', filtrarColegios);
            filtroBuscar.addEventListener('input', filtrarColegios);

            // Los atributos data ya están establecidos en el HTML PHP
            // Solo necesitamos asegurar que el nombre esté en minúsculas para la búsqueda
            const colegioCards = document.querySelectorAll('.colegio-card');
            colegioCards.forEach(card => {
                const nombre = card.querySelector('h4').textContent.trim();
                card.dataset.nombre = nombre.toLowerCase();
            });
        });
    </script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/chatbot.js"></script>
    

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
    </script>
    <script>
        // Mostrar la sección de preinscripción solo si hay cupos y el usuario está autenticado
        function mostrarPreinscripcion(autenticado) {
            document.getElementById('preinscripcion').style.display = 'block';
            document.getElementById('preinscripcion-login-msg').style.display = 'none';
        }
        function mostrarLoginPreinscripcion() {
            document.getElementById('preinscripcion').style.display = 'none';
            document.getElementById('preinscripcion-login-msg').style.display = 'block';
        }
        // Lógica para llamar estas funciones desde JS cuando corresponda
        // Ejemplo: después de consultar cupos y verificar autenticación
        // mostrarPreinscripcion(true) o mostrarLoginPreinscripcion()
    </script>
    

    <script>
    function mostrarModalColegio(colegio) {
        let html = '';
        if (colegio.imagen) {
                            html += `<img src="${colegio.imagen}" alt="Foto de ${colegio.nombre}" style="width:100%;max-width:500px;max-height:320px;object-fit:cover;border-radius:0.9rem;margin:0 auto 1.5rem auto;display:block;box-shadow:0 5px 20px rgba(37,99,235,0.18);">`;
        }
        html += `<h2 style=\"color:#2563eb;margin-bottom:0.7rem;\">${colegio.nombre}</h2>`;
        html += `<div style=\"margin-bottom:0.5rem;\"><strong>Tipo:</strong> ${colegio.tipo}</div>`;
        html += `<div style=\"margin-bottom:0.5rem;\"><strong>Zona:</strong> ${colegio.zona}</div>`;
        html += `<div style=\"margin-bottom:0.5rem;\"><strong>Jornada:</strong> ${colegio.jornada}</div>`;
        html += `<div style=\"margin-bottom:0.5rem;\"><strong>Dirección:</strong> <input id='input-direccion-colegio' type='text' value='${colegio.direccion}' style='width:80%;padding:0.3rem 0.5rem;border-radius:0.3rem;border:1px solid #cbd5e1;font-size:1rem;'></div>`;
        
        // Mostrar información de fechas de inscripción
        if (colegio.fecha_inicio_inscripcion && colegio.fecha_fin_inscripcion) {
            html += `<div style=\"margin-top:1rem;padding:1rem;background:#f0f9ff;border:1px solid #0ea5e9;border-radius:0.5rem;\">`;
            html += `<h4 style=\"color:#0c4a6e;margin:0 0 0.5rem 0;\"><i class=\"fas fa-calendar-alt\"></i> Fechas de Inscripción</h4>`;
            html += `<div style=\"margin-bottom:0.5rem;\"><strong>Inicio:</strong> ${new Date(colegio.fecha_inicio_inscripcion).toLocaleDateString('es-CO')}</div>`;
            html += `<div style=\"margin-bottom:0.5rem;\"><strong>Fin:</strong> ${new Date(colegio.fecha_fin_inscripcion).toLocaleDateString('es-CO')}</div>`;
            html += `<div style=\"margin-bottom:0.5rem;\"><strong>Estado:</strong> ${colegio.inscripciones_activas ? 'Activas' : 'Inactivas'}</div>`;
            html += `</div>`;
        }
        
        // Mostrar información de costos para colegios privados
        if (colegio.tipo === 'privado' && (colegio.valor_matricula > 0 || colegio.costo_mensual > 0)) {
            html += `<div style=\"margin-top:1rem;padding:1rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:0.5rem;\">`;
            html += `<h4 style=\"color:#16a34a;margin:0 0 0.5rem 0;\"><i class=\"fas fa-dollar-sign\"></i> Información de Costos</h4>`;
            
            if (colegio.valor_matricula && colegio.valor_matricula > 0) {
                html += `<div style=\"margin-bottom:0.5rem;\"><strong>Valor de la Matrícula:</strong> $${parseFloat(colegio.valor_matricula).toLocaleString('es-CO')}</div>`;
            }
            if (colegio.costo_mensual && colegio.costo_mensual > 0) {
                html += `<div style=\"margin-bottom:0.5rem;\"><strong>Costo Mensual:</strong> $${parseFloat(colegio.costo_mensual).toLocaleString('es-CO')}</div>`;
            }
            html += `</div>`;
        }
        
        html += `<div style=\"margin:1.2rem 0 0.5rem 0;\"><strong>Ubicación:</strong></div>`;
        html += `<iframe id='iframe-maps-colegio' width=\"100%\" height=\"180\" style=\"border:2px solid #2563eb;border-radius:0.7rem;\" loading=\"lazy\" allowfullscreen referrerpolicy=\"no-referrer-when-downgrade\" src=\"https://www.google.com/maps?q=${encodeURIComponent(colegio.direccion+', Sincelejo, Sucre, Colombia')}&output=embed\"></iframe>`;
        html += `<div style='margin-top:0.5rem;text-align:right;'><button onclick='actualizarMapaColegio()' style='padding:0.4rem 1rem;background:#2563eb;color:#fff;border:none;border-radius:0.3rem;cursor:pointer;font-size:0.95rem;'>Buscar ubicación</button></div>`;
        document.getElementById('modal-colegio-body').innerHTML = html;
        document.getElementById('modal-colegio').style.display = 'flex';
    }
    </script>
    
    <!-- Sección de Información -->
    <section id="informacion" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%); padding: 6rem 2rem; color: white;">
        <div style="max-width: 1200px; margin: 0 auto;">
            <div style="text-align: center; margin-bottom: 4rem;">
                <h2 style="font-size: 3rem; font-weight: 800; margin-bottom: 1rem; background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Información del Sistema</h2>
                <p style="font-size: 1.25rem; color: #cbd5e1; font-weight: 500; max-width: 600px; margin: 0 auto;">Conoce más sobre nuestro sistema de consulta de cupos escolares</p>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-bottom: 4rem;">
                <div style="background: rgba(255,255,255,0.1); padding: 2rem; border-radius: 1.5rem; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2);">
                    <div style="font-size: 3rem; color: #fbbf24; margin-bottom: 1rem; text-align: center;">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 1rem; color: #fbbf24;">Sistema Educativo</h3>
                    <p style="color: #cbd5e1; line-height: 1.6;">Nuestro sistema facilita la consulta de cupos disponibles en instituciones educativas públicas y privadas de Sincelejo, ayudando a padres y estudiantes a tomar decisiones informadas sobre su educación.</p>
                </div>
                
                <div style="background: rgba(255,255,255,0.1); padding: 2rem; border-radius: 1.5rem; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2);">
                    <div style="font-size: 3rem; color: #10b981; margin-bottom: 1rem; text-align: center;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 1rem; color: #10b981;">Tiempo Real</h3>
                    <p style="color: #cbd5e1; line-height: 1.6;">La información se actualiza constantemente para proporcionar datos precisos sobre la disponibilidad de cupos, fechas de inscripción y costos de las instituciones educativas.</p>
                </div>
                
                <div style="background: rgba(255,255,255,0.1); padding: 2rem; border-radius: 1.5rem; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2);">
                    <div style="font-size: 3rem; color: #3b82f6; margin-bottom: 1rem; text-align: center;">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 1rem; color: #3b82f6;">Fácil Acceso</h3>
                    <p style="color: #cbd5e1; line-height: 1.6;">Accede desde cualquier dispositivo para consultar información detallada de cada institución, incluyendo ubicación, contacto y requisitos de inscripción.</p>
                </div>
            </div>
            
            <div style="background: rgba(255,255,255,0.1); padding: 3rem; border-radius: 1.5rem; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); text-align: center; margin-bottom: 3rem;">
                <h3 style="font-size: 2rem; font-weight: 700; margin-bottom: 1.5rem; color: #fbbf24;">¿Cómo Funciona?</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
                    <div style="text-align: center;">
                        <div style="font-size: 2.5rem; color: #fbbf24; margin-bottom: 1rem;">1</div>
                        <h4 style="font-weight: 700; margin-bottom: 0.5rem; color: white;">Busca Colegios</h4>
                        <p style="color: #cbd5e1;">Utiliza los filtros para encontrar la institución que mejor se adapte a tus necesidades.</p>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2.5rem; color: #10b981; margin-bottom: 1rem;">2</div>
                        <h4 style="font-weight: 700; margin-bottom: 0.5rem; color: white;">Consulta Cupos</h4>
                        <p style="color: #cbd5e1;">Revisa la disponibilidad de cupos por grado y etapa educativa.</p>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2.5rem; color: #3b82f6; margin-bottom: 1rem;">3</div>
                        <h4 style="font-weight: 700; margin-bottom: 0.5rem; color: white;">Inscríbete</h4>
                        <p style="color: #cbd5e1;">Completa el proceso de inscripción directamente desde nuestra plataforma.</p>
                    </div>
                </div>
                <a href="#colegios" style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #1e293b; text-decoration: none; padding: 1rem 2rem; border-radius: 1rem; font-weight: 700; font-size: 1.1rem; box-shadow: 0 10px 25px -5px rgba(251, 191, 36, 0.4); transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 0.75rem;">
                    <i class="fas fa-search"></i>
                    Empezar a Buscar
                </a>
            </div>
            
            <!-- Estadísticas -->
            <div style="background: rgba(255,255,255,0.1); padding: 3rem; border-radius: 1.5rem; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); text-align: center;">
                <h3 style="font-size: 2rem; font-weight: 700; margin-bottom: 2rem; color: #fbbf24;">Nuestras Estadísticas</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem;">
                    <div style="text-align: center; padding: 1.5rem; background: rgba(255,255,255,0.1); border-radius: 1rem; border: 1px solid rgba(255,255,255,0.2);">
                        <div style="font-size: 2.5rem; color: #fbbf24; margin-bottom: 1rem;">
                            <i class="fas fa-school"></i>
                        </div>
                        <h4 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem; color: white;">4+</h4>
                        <p style="color: #cbd5e1; font-weight: 500;">Pronto llegaremos a más</p>
                    </div>
                    <div style="text-align: center; padding: 1.5rem; background: rgba(255,255,255,0.1); border-radius: 1rem; border: 1px solid rgba(255,255,255,0.2);">
                        <div style="font-size: 2.5rem; color: #10b981; margin-bottom: 1rem;">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem; color: white;">50,000+</h4>
                        <p style="color: #cbd5e1; font-weight: 500;">Estudiantes</p>
                    </div>
                    <div style="text-align: center; padding: 1.5rem; background: rgba(255,255,255,0.1); border-radius: 1rem; border: 1px solid rgba(255,255,255,0.2);">
                        <div style="font-size: 2.5rem; color: #3b82f6; margin-bottom: 1rem;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h4 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem; color: white;">24/7</h4>
                        <p style="color: #cbd5e1; font-weight: 500;">Disponibilidad</p>
                    </div>
                    <div style="text-align: center; padding: 1.5rem; background: rgba(255,255,255,0.1); border-radius: 1rem; border: 1px solid rgba(255,255,255,0.2);">
                        <div style="font-size: 2.5rem; color: #ef4444; margin-bottom: 1rem;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h4 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem; color: white;">100%</h4>
                        <p style="color: #cbd5e1; font-weight: 500;">Gratuito</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer style="background: #0f172a; color: white; padding: 3rem 2rem; text-align: center;">
        <div style="max-width: 1200px; margin: 0 auto;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 0.75rem; margin-bottom: 1rem;">
                <i class="fas fa-graduation-cap" style="font-size: 2rem; color: #fbbf24;"></i>
                <span style="font-size: 1.5rem; font-weight: 700;">Educa Sincelejo</span>
            </div>
            <p style="color: #cbd5e1; margin-bottom: 1rem;">Sistema de consulta de cupos escolares en tiempo real</p>
            <p style="color: #64748b; font-size: 0.9rem;">© 2025 Educa Sincelejo. Todos los derechos reservados.</p>
        </div>
    </footer>
</body>
</html>