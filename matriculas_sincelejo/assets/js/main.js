// Archivo principal de JavaScript para la aplicación de matrículas
console.log('Archivo main.js cargado correctamente');

// Variables globales
let colegiosData = [];
let cuposData = {};

// Inicialización cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Recargar página y limpiar filtros al hacer clic en 'Inicio'
    document.querySelectorAll('.nav-link').forEach(link => {
        if (link.getAttribute('href') === '#inicio') {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                window.location.href = window.location.pathname;
            });
        }
    });
    initializeApp();
});

// Función de inicialización
function initializeApp() {
    console.log('Initializing app...');
    setupNavigation();
    loadColegios();
    setupEventListeners();
    setupFormValidation();
    setupAnimations();
}

// Configurar navegación móvil
function setupNavigation() {
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if (hamburger && navMenu) {
        hamburger.addEventListener('click', function() {
            hamburger.classList.toggle('active');
            navMenu.classList.toggle('active');
        });
        
        // Cerrar menú al hacer clic en un enlace
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            });
        });
    }
}

// Configurar event listeners
function setupEventListeners() {
    console.log('Setting up event listeners...');
    
    // Consultar cupos
    const consultarCuposBtn = document.getElementById('consultar-cupos');
    if (consultarCuposBtn) {
        consultarCuposBtn.addEventListener('click', consultarCupos);
    }
    
    // Formulario de preinscripción
    const formPreinscripcion = document.getElementById('form-preinscripcion');
    if (formPreinscripcion) {
        formPreinscripcion.addEventListener('submit', handlePreinscripcion);
    }
}

// Cargar colegios desde la API
async function loadColegios() {
    try {
        showLoading('colegios-lista');
        
        // Cargar todos los colegios activos para acceso público
        const response = await fetch('api/colegios.php?todos=true');
        const data = await response.json();
        
        if (data.success) {
            colegiosData = data.colegios;
            renderColegios(colegiosData);
            populateColegiosSelects();
        } else {
            showError('Error al cargar los colegios: ' + data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        showError('Error de conexión al cargar los colegios');
    }
}

// Renderizar colegios en la lista
function renderColegios(colegios) {
    const container = document.getElementById('colegios-lista');
    if (!container) return;
    
    if (colegios.length === 0) {
        container.innerHTML = `
            <div class="alert alert-info">
                <p>No se encontraron colegios con los filtros seleccionados.</p>
            </div>
        `;
        return;
    }
    
    const html = colegios.map(colegio => `
        <div class="colegio-card fade-in ${colegio.destacado ? 'destacado' : ''}">
            <div class="colegio-header">
                <h3 class="colegio-nombre">
                    ${colegio.nombre}
                    ${colegio.destacado ? '<span class="badge-destacado" title="Colegio destacado">⭐</span>' : ''}
                </h3>
                <span class="colegio-tipo ${colegio.tipo}">${colegio.tipo}</span>
            </div>
            <div class="colegio-info">
                <p><i class="fas fa-map-marker-alt"></i> <a href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(colegio.direccion)}" target="_blank" rel="noopener" style="color:#2563eb;text-decoration:underline;">${colegio.direccion}</a></p>
                <div style="margin: 0.5rem 0 1rem 0;">
                    <iframe width="100%" height="200" style="border:1px solid #ccc;border-radius:0.5rem;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"
                        src="https://www.google.com/maps?q=${encodeURIComponent(colegio.direccion)}&output=embed"></iframe>
                </div>
                <p><i class="fas fa-phone"></i> ${colegio.telefono || 'No disponible'}</p>
                <p><i class="fas fa-clock"></i> Jornada: ${colegio.jornada}</p>
                <p><i class="fas fa-calendar"></i> Calendario: ${colegio.calendario}</p>
                <p><i class="fas fa-map"></i> Zona: ${colegio.zona}</p>
            </div>
            <div class="colegio-rating">
                <div class="stars">
                    ${generateStars(colegio.promedio_calificacion || 0)}
                </div>
                <span>(${colegio.total_calificaciones || 0} opiniones)</span>
            </div>
            <button class="btn btn-primary" onclick="verCupos(${colegio.id})">
                <i class="fas fa-search"></i>
                Ver Cupos
            </button>
        </div>
    `).join("");
    
    container.innerHTML = html;
}

// Generar estrellas para calificaciones
function generateStars(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 !== 0;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    
    let stars = '';
    for (let i = 0; i < fullStars; i++) {
        stars += '<i class="fas fa-star"></i>';
    }
    if (hasHalfStar) {
        stars += '<i class="fas fa-star-half-alt"></i>';
    }
    for (let i = 0; i < emptyStars; i++) {
        stars += '<i class="far fa-star"></i>';
    }
    
    return stars;
}



// Poblar selects de colegios
function populateColegiosSelects() {
    const selects = ['colegio-cupos', 'colegio-preinscripcion'];
    
    selects.forEach(selectId => {
        const select = document.getElementById(selectId);
        if (select) {
            select.innerHTML = '<option value="">Selecciona un colegio</option>';
            colegiosData.forEach(colegio => {
                const option = document.createElement('option');
                option.value = colegio.id;
                option.textContent = colegio.nombre;
                select.appendChild(option);
            });
        }
    });
}

// Consultar cupos
async function consultarCupos() {
    const colegioId = document.getElementById('colegio-cupos').value;
    const etapa = document.getElementById('etapa-cupos').value;
    const grado = document.getElementById('grado-cupos').value;
    if (!colegioId || !etapa || !grado) {
        showError('Por favor selecciona un colegio, etapa y grado');
        return;
    }
    try {
        showLoading('resultado-cupos');
        const response = await fetch(`api/cupos.php?colegio_id=${colegioId}&etapa=${encodeURIComponent(etapa)}&grado=${encodeURIComponent(grado)}`);
        const data = await response.json();
        if (data.success) {
            renderCupos(data.cupos, data.colegio);
        } else {
            showError('Error al consultar cupos: ' + data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        showError('Error de conexión al consultar cupos');
    }
}

// Renderizar resultado de cupos
function renderCupos(cupos, colegio) {
    const container = document.getElementById('resultado-cupos');
    if (!container) return;
    
    const cupo = cupos[0]; // Asumiendo que solo hay un cupo por grado
    const disponible = cupo.cupos_disponibles > 0;
    
    const html = `
        <div class="cupo-info fade-in">
            <h3>${colegio.nombre}</h3>
            <p><strong>Grado:</strong> ${cupo.grado}</p>
            <div class="${disponible ? 'cupo-disponible' : 'cupo-no-disponible'}">
                ${disponible ? cupo.cupos_disponibles : '0'}
            </div>
            <p><strong>Cupos disponibles</strong></p>
            <div class="cupo-details">
                <p><strong>Total de cupos:</strong> ${cupo.cupos_total}</p>
                <p><strong>Cupos ocupados:</strong> ${cupo.cupos_ocupados}</p>
                <p><strong>Última actualización:</strong> ${formatDate(cupo.fecha_actualizacion)}</p>
            </div>
            ${disponible ? `
                <button class="btn btn-primary" id="btn-ir-preinscripcion">
                    <i class="fas fa-edit"></i>
                    Preinscribirse
                </button>
            ` : `
                <p class="alert alert-warning">
                    No hay cupos disponibles para este grado. 
                    Te recomendamos contactar directamente al colegio.
                </p>
            `}
        </div>
    `;
    
    container.innerHTML = html;

    // Lógica para mostrar preinscripción solo si hay cupos y el usuario está autenticado
    if (disponible) {
        const btn = document.getElementById('btn-ir-preinscripcion');
        if (btn) {
            btn.addEventListener('click', function() {
                // Verificar si el usuario está autenticado (variable de sesión inyectada en index.php)
                if (window.usuarioAutenticado) {
                    mostrarPreinscripcion(true);
                    // Scroll a la sección
                    document.getElementById('preinscripcion').scrollIntoView({ behavior: 'smooth' });
                } else {
                    mostrarLoginPreinscripcion();
                    document.getElementById('preinscripcion-login-msg').scrollIntoView({ behavior: 'smooth' });
                }
            });
        }
    } else {
        mostrarPreinscripcion(false);
        mostrarLoginPreinscripcion(false);
    }
}

// Función para ver cupos de un colegio específico
// Función global para ver cupos
window.verCupos = async function(colegioId) {
    try {
        console.log('Función verCupos llamada con colegioId:', colegioId);
        
        // Verificar que el ID sea válido
        if (!colegioId || isNaN(colegioId)) {
            console.error('ID de colegio inválido:', colegioId);
            alert('ID de colegio inválido');
            return;
        }
        
        // Obtener información del colegio
        const url = `api/colegios.php?id=${colegioId}`;
        console.log('Haciendo fetch a:', url);
        
        const colegioResponse = await fetch(url);
        console.log('Respuesta del fetch:', colegioResponse);
        
        if (!colegioResponse.ok) {
            throw new Error(`HTTP error! status: ${colegioResponse.status}`);
        }
        
        const colegioData = await colegioResponse.json();
        console.log('Respuesta API:', colegioData);
        
        if (!colegioData.success || !colegioData.colegio) {
            console.error('Error en respuesta API:', colegioData);
            alert('No se pudo obtener la información del colegio o el colegio no existe.');
            return;
        }
        
        console.log('Antes de mostrarModalCupos');
        mostrarModalCupos(colegioData.colegio);
        
        setTimeout(() => {
            const modal = document.getElementById('modal-cupos');
            if (modal) {
                modal.style.display = 'flex';
                modal.style.zIndex = 9999;
                console.log('Modal de cupos mostrado correctamente');
            } else {
                console.error('No se encontró el modal de cupos');
                alert('No se pudo mostrar el modal de cupos.');
            }
        }, 200);
        
        console.log('Después de mostrarModalCupos');
    } catch (error) {
        console.error('Error en verCupos:', error);
        alert('Error de conexión al obtener cupos: ' + error.message);
    }
}

// Función global para consultar cupos desde colegio (compatibilidad con index.php)
window.consultarCuposDesdeColegio = function(colegioId, nombreColegio) {
    console.log('consultarCuposDesdeColegio llamada con:', colegioId, nombreColegio);
    // Simplemente llama a la función verCupos existente
    window.verCupos(colegioId);
}

// Función global para mostrar modal con cupos - ELIMINADA PARA EVITAR CONFLICTOS
// Las funciones de cupos se manejan en index.php

// Función para configurar los event listeners del modal - ELIMINADA PARA EVITAR CONFLICTOS
// Las funciones de cupos se manejan en index.php

// Función para cerrar modal
function cerrarModalCupos() {
    const modal = document.getElementById('modal-cupos');
    if (modal) {
        modal.style.display = 'none';
        setTimeout(() => {
            modal.remove();
        }, 300);
    }
}

// Función para requerir login
function requerirLogin(mensaje) {
    console.log('Función requerirLogin ejecutada con mensaje:', mensaje);
    
    // Crear modal de login
    const modalHtml = `
        <div id="modal-login" style="display:flex;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(37,99,235,0.15);z-index:2000;align-items:center;justify-content:center;">
            <div style="background:#fff;border-radius:1rem;max-width:500px;width:95%;margin:auto;box-shadow:0 4px 24px rgba(37,99,235,0.12);padding:2rem;position:relative;text-align:center;">
                <button onclick="cerrarModalLogin()" style="position:absolute;top:1rem;right:1.2rem;background:none;border:none;font-size:1.5rem;color:#64748b;cursor:pointer;">&times;</button>
                
                <div style="margin-bottom:2rem;">
                    <i class="fas fa-lock" style="font-size:3rem;color:#2563eb;margin-bottom:1rem;"></i>
                    <h3 style="margin:0 0 1rem 0;color:#2563eb;font-size:1.5rem;">Acción Restringida</h3>
                    <p style="margin:0;color:#64748b;font-size:1.1rem;line-height:1.5;">${mensaje}</p>
                </div>
                
                <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
                    <a href="login_visitante.php" style="padding:0.8rem 2rem;background:#2563eb;color:#fff;border:none;border-radius:0.5rem;font-weight:700;font-size:1.1rem;text-decoration:none;box-shadow:0 2px 8px rgba(37,99,235,0.10);transition:background 0.15s;">
                        <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                    </a>
                    <a href="registro_visitante.php" style="padding:0.8rem 2rem;background:#16a34a;color:#fff;border:none;border-radius:0.5rem;font-weight:700;font-size:1.1rem;text-decoration:none;box-shadow:0 2px 8px rgba(22,163,74,0.10);transition:background 0.15s;">
                        <i class="fas fa-user-plus"></i> Registrarse
                    </a>
                </div>
            </div>
        </div>
    `;
    
    // Agregar modal al body
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Mostrar modal con animación
    setTimeout(() => {
        document.getElementById('modal-login').style.display = 'flex';
    }, 10);
}

// Función para cerrar modal de login
function cerrarModalLogin() {
    const modal = document.getElementById('modal-login');
    if (modal) {
        modal.style.display = 'none';
        setTimeout(() => {
            modal.remove();
        }, 300);
    }
}

// Función para mostrar modal con información del colegio
function mostrarModalColegio(colegio) {
    console.log('mostrarModalColegio llamada con:', colegio);
    
    // Verificar que colegio sea un objeto válido
    if (!colegio || typeof colegio !== 'object') {
        console.error('Error: colegio no es un objeto válido:', colegio);
        return;
    }
    
    // Modal profesional y visualmente atractivo
    let html = '';
    
    // Imagen del colegio si existe
    if (colegio.imagen) {
                html += `<div style='text-align:center;margin-bottom:1.5rem;'>
            <img src="${colegio.imagen}" alt="Foto de ${colegio.nombre}" style="width:100%;max-width:500px;max-height:320px;object-fit:cover;border-radius:0.9rem;box-shadow:0 5px 20px rgba(37,99,235,0.18);">
        </div>`;
    }
    
    // Información básica del colegio
    html += `<h2 style="color:#2563eb;margin-bottom:1rem;font-size:1.8rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;"><i class='fas fa-school'></i> ${colegio.nombre || 'Nombre no disponible'}</h2>`;
    
    html += `<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;margin-bottom:1.5rem;">
        <div><span style='font-weight:600;color:#64748b;'><i class='fas fa-university'></i> Tipo:</span> <span style='color:#222'>${colegio.tipo || 'No disponible'}</span></div>
        <div><span style='font-weight:600;color:#64748b;'><i class='fas fa-map'></i> Zona:</span> <span style='color:#222'>${colegio.zona || 'No disponible'}</span></div>
        <div><span style='font-weight:600;color:#64748b;'><i class='fas fa-clock'></i> Jornada:</span> <span style='color:#222'>${colegio.jornada || 'No disponible'}</span></div>
        <div><span style='font-weight:600;color:#64748b;'><i class='fas fa-map-marker-alt'></i> Dirección:</span> <span style='color:#222'>${colegio.direccion || 'No disponible'}</span></div>
        <div><span style='font-weight:600;color:#64748b;'><i class='fas fa-phone'></i> Teléfono:</span> <span style='color:#222'>${colegio.telefono || 'No disponible'}</span></div>
        ${colegio.email ? `<div><span style='font-weight:600;color:#64748b;'><i class='fas fa-envelope'></i> Email:</span> <span style='color:#222'>${colegio.email}</span></div>` : ''}
    </div>`;
    
    // Descripción si existe
    if (colegio.descripcion) {
        html += `<div style='margin-bottom:1.5rem;padding:1rem;background:#f8fafc;border-radius:0.5rem;border-left:4px solid #2563eb;'>
            <span style='font-weight:600;color:#64748b;'><i class='fas fa-info-circle'></i> Descripción:</span> 
            <span style='color:#222;display:block;margin-top:0.5rem;'>${colegio.descripcion}</span>
        </div>`;
    }
    
    // Ubicación con mapa
    html += `
        <div style="margin-top:1.5rem;">
            <h4 style="color:#2563eb;margin-bottom:0.5rem;font-size:1.15rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;"><i class="fas fa-map-marked-alt"></i> Ubicación</h4>
            <div id="mapa-colegio" style="width:100%;height:250px;border-radius:0.5rem;border:1px solid #e2e8f0;overflow:hidden;"></div>
        </div>
    `;
    
    console.log('HTML generado:', html);
    
    const modalBody = document.getElementById('modal-colegio-body');
    const modal = document.getElementById('modal-colegio');
    
    if (!modalBody) {
        console.error('No se encontró modal-colegio-body');
        return;
    }
    
    if (!modal) {
        console.error('No se encontró modal-colegio');
        return;
    }
    
    modalBody.innerHTML = html;
    modal.style.display = 'flex';
    console.log('Modal mostrado correctamente');
    
    // Inicializar mapa
    setTimeout(() => {
        inicializarMapa(colegio.direccion);
    }, 100);
}

// Función para configurar los event listeners de cupos en el modal del colegio
function setupCuposColegioListeners(colegioId) {
    console.log('setupCuposColegioListeners llamada con colegioId:', colegioId);
    const etapaSelect = document.getElementById('etapa-cupos-colegio');
    const gradoSelect = document.getElementById('grado-cupos-colegio');
    const form = document.getElementById('form-cupos-colegio');
    const resultadoDiv = document.getElementById('resultado-cupos-colegio');
    
    console.log('Elementos encontrados:', {
        etapaSelect: !!etapaSelect,
        gradoSelect: !!gradoSelect,
        form: !!form,
        resultadoDiv: !!resultadoDiv
    });
    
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
    
    // Función para ordenar cupos por etapa y grado
    function ordenarCuposPorEtapa(cupos, etapa) {
        const ordenGrados = gradosPorEtapa[etapa] || [];
        
        return cupos.sort((a, b) => {
            const indexA = ordenGrados.indexOf(a.grado);
            const indexB = ordenGrados.indexOf(b.grado);
            
            if (indexA === -1 && indexB === -1) return 0;
            if (indexA === -1) return 1;
            if (indexB === -1) return -1;
            
            return indexA - indexB;
        });
    }
    
    // Event listener para el formulario de búsqueda
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const etapa = etapaSelect.value;
            const grado = gradoSelect.value;
            
            if (!etapa) {
                resultadoDiv.innerHTML = '<div style="color:#dc2626;text-align:center;padding:1rem;">Por favor selecciona una etapa</div>';
                return;
            }
            
            resultadoDiv.innerHTML = '<div style="text-align:center;padding:2rem;color:#64748b;"><i class="fas fa-spinner" style="font-size:1.5rem;margin-bottom:0.5rem;animation:spin 1s linear infinite;"></i><br>Cargando cupos...</div>';
            
            try {
                let url = `api/cupos.php?colegio_id=${colegioId}&etapa=${encodeURIComponent(etapa)}`;
                if (grado) {
                    url += `&grado=${encodeURIComponent(grado)}`;
                }
                
                const res = await fetch(url);
                const data = await res.json();
                
                if (data.success && data.cupos && data.cupos.length > 0) {
                    // Ordenar cupos por etapa y grado
                    const cuposOrdenados = ordenarCuposPorEtapa(data.cupos, etapa);
                    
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
                    
                    cuposOrdenados.forEach(cupo => {
                        const disponibles = parseInt(cupo.cupos_disponibles);
                        const ocupados = parseInt(cupo.cupos_ocupados);
                        const total = parseInt(cupo.cupos_total);
                        
                        let estadoClass = '';
                        let estadoText = '';
                        let estadoColor = '';
                        
                        if (disponibles === 0) {
                            estadoClass = 'estado-completo';
                            estadoText = 'Completo';
                            estadoColor = '#dc2626';
                        } else if (disponibles <= 5) {
                            estadoClass = 'estado-limitado';
                            estadoText = 'Limitado';
                            estadoColor = '#f59e0b';
                        } else {
                            estadoClass = 'estado-disponible';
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
            } catch (error) {
                console.error('Error al consultar cupos:', error);
                resultadoDiv.innerHTML = `
                    <div style="text-align:center;padding:2rem;color:#dc2626;">
                        <i class="fas fa-exclamation-triangle" style="font-size:2rem;margin-bottom:1rem;"></i>
                        <p>Error al cargar los cupos. Por favor intenta nuevamente.</p>
                    </div>
                `;
            }
        });
    }
}

// Función para cerrar modal del colegio
function cerrarModalColegio() {
    document.getElementById('modal-colegio').style.display = 'none';
}

// Las funciones de cupos se manejan en index.php para evitar conflictos

// Función para inicializar el mapa de Google
function inicializarMapa(direccion) {
    // Crear un iframe con Google Maps
    const mapaDiv = document.getElementById('mapa-colegio');
    if (mapaDiv) {
        const direccionEncoded = encodeURIComponent(direccion + ', Sincelejo, Colombia');
        mapaDiv.innerHTML = `
            <iframe 
                width="100%" 
                height="100%" 
                frameborder="0" 
                style="border:0;border-radius:0.5rem;" 
                src="https://www.google.com/maps/embed/v1/place?key=AIzaSyBFw0Qbyq9zTFTd-tUY6dZWTgaQzuU17R8&q=${direccionEncoded}" 
                allowfullscreen>
            </iframe>
        `;
    }
}

// Función para ir a preinscripción
function irAPreinscripcion(colegioId, grado) {
    cerrarModalCupos();
    
    // Verificar si el usuario está autenticado
    if (window.usuarioAutenticado) {
        // Llenar formulario de preinscripción
        document.getElementById('colegio-preinscripcion').value = colegioId;
        document.getElementById('grado-preinscripcion').value = grado;
        
        // Mostrar sección de preinscripción
        mostrarPreinscripcion(true);
        document.getElementById('preinscripcion').scrollIntoView({ behavior: 'smooth' });
    } else {
        // Mostrar mensaje de login
        mostrarLoginPreinscripcion();
        document.getElementById('preinscripcion-login-msg').scrollIntoView({ behavior: 'smooth' });
    }
}

// Lógica de grados por etapa (reutilizable en todo el sistema)
const gradosPorEtapa = {
    'Preescolar': ['Transición', '1'],
    'Primaria': ['2', '3', '4', '5', '6'],
    'Secundaria': ['7', '8', '9', '10', '11']
};

// Función para enlazar cualquier par de selects de etapa y grado
function conectarEtapaYGrado(idEtapa, idGrado) {
    const etapaSel = document.getElementById(idEtapa);
    const gradoSel = document.getElementById(idGrado);
    if (!etapaSel || !gradoSel) return;

    etapaSel.addEventListener('change', function() {
        const etapa = this.value;
        gradoSel.innerHTML = '<option value="">Selecciona un grado</option>';
        if (gradosPorEtapa[etapa]) {
            gradosPorEtapa[etapa].forEach(function(grado) {
                const opt = document.createElement('option');
                opt.value = grado;
                opt.textContent = grado;
                gradoSel.appendChild(opt);
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    // Conectar lógica de etapa y grado en todos los formularios relevantes
    conectarEtapaYGrado('etapa-cupos', 'grado-cupos');
    conectarEtapaYGrado('etapa-preinscripcion', 'grado-preinscripcion');
    // Si agregas más formularios, solo llama aquí:
    // conectarEtapaYGrado('etapa-otro', 'grado-otro');
    
    // Verificar que las funciones estén disponibles
    console.log('DOM cargado, verificando funciones...');
});

// Funciones auxiliares
function formatDate(dateString) {
    if (!dateString) return 'No disponible';
    
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return 'No disponible';
    
    return date.toLocaleDateString('es-CO', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Función para configurar validación de formularios (placeholder)
function setupFormValidation() {
    // Implementar validación de formularios si es necesario
}

// Función para configurar animaciones (placeholder)
function setupAnimations() {
    // Implementar animaciones si es necesario
}

// --- FUNCIONES AUXILIARES PARA LA UI ---
function showLoading(containerId) {
    const container = document.getElementById(containerId);
    if (container) {
        container.innerHTML = `
            <div class="loading">
                <div class="spinner"></div>
                <p>Cargando...</p>
            </div>
        `;
    }
}

function showError(message) {
    // Puedes mejorar esto con un sistema de notificaciones
    alert(message);
}

async function handlePreinscripcion(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    const msgDiv = document.getElementById('preinscripcion-msg') || document.createElement('div');
    
    // Si no existe el div de mensajes, crearlo
    if (!document.getElementById('preinscripcion-msg')) {
        msgDiv.id = 'preinscripcion-msg';
        msgDiv.style.marginTop = '1rem';
        form.appendChild(msgDiv);
    }
    
    // Mostrar loader con animación
    msgDiv.innerHTML = `
        <div style="color: #059669; text-align: center; font-size: 1.1rem; font-weight: 600; padding: 2rem;">
            <div style="margin-bottom: 1rem;">
                <div class="loader-spinner" style="display: inline-block; width: 40px; height: 40px; border: 4px solid #e5e7eb; border-top: 4px solid #059669; border-radius: 50%; animation: spin 1s linear infinite;"></div>
            </div>
            Enviando preinscripción...
        </div>
        <style>
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        </style>
    `;
    
    try {
        console.log('Enviando preinscripción...', formData);
        
        // Verificar que la URL sea correcta
        const apiUrl = './api/preinscripciones.php';
        console.log('URL de la API:', apiUrl);
        
        const response = await fetch(apiUrl, {
            method: 'POST',
            body: formData
        });
        
        console.log('Respuesta recibida:', response.status, response.statusText);
        console.log('Headers de respuesta:', response.headers);
        
        // Verificar si la respuesta es exitosa
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Intentar parsear la respuesta JSON
        let data;
        try {
            data = await response.json();
        } catch (jsonError) {
            console.error('Error parsing JSON:', jsonError);
            throw new Error('Respuesta del servidor no válida');
        }
        
        if (data.success) {
            // Mostrar mensaje de éxito
            msgDiv.innerHTML = `
                <div style="color: #059669; background: #d1fae5; padding: 2rem; border-radius: 0.5rem; border: 1px solid #10b981; text-align: center; font-size: 1.1rem; font-weight: 600; box-shadow: 0 4px 6px rgba(5, 150, 105, 0.1);">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">✅</div>
                    <div style="margin-bottom: 0.5rem;">¡Preinscripción enviada exitosamente!</div>
                    <div style="font-size: 0.9rem; color: #065f46; font-weight: normal;">La página se recargará automáticamente...</div>
                </div>
            `;
            
            // Resetear formulario
            form.reset();
            
            // Recargar página después de 2 segundos
            setTimeout(() => {
                window.location.reload();
            }, 2000);
        } else {
            // Mostrar error específico del servidor
            const errorMessage = data.message || 'Error al enviar la preinscripción';
            msgDiv.innerHTML = `
                <div style="color: #dc2626; background: #fee2e2; padding: 1.5rem; border-radius: 0.5rem; border: 1px solid #ef4444; text-align: center;">
                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">⚠️</div>
                    <div style="font-weight: 600; margin-bottom: 0.5rem;">Error en la Preinscripción</div>
                    <div style="font-size: 0.9rem;">${errorMessage}</div>
                    <div style="margin-top: 1rem; font-size: 0.8rem; color: #991b1b;">
                        Verifica los datos e intenta nuevamente
                    </div>
                </div>
            `;
        }
            } catch (error) {
            console.error('Error en fetch:', error);
            console.error('Tipo de error:', error.name);
            console.error('Mensaje de error:', error.message);
            console.error('Stack trace:', error.stack);
            
            // Determinar el tipo de error y mostrar mensaje apropiado
            let errorMessage = 'Error de conexión. Intenta nuevamente.';
            
            if (error.message.includes('HTTP error! status: 500')) {
                errorMessage = 'Error interno del servidor. Contacta al administrador.';
            } else if (error.message.includes('HTTP error! status: 404')) {
                errorMessage = 'Servicio no encontrado. Verifica la conexión.';
            } else if (error.message.includes('Failed to fetch')) {
                errorMessage = 'No se pudo conectar con el servidor. Verifica tu conexión a internet.';
            } else if (error.message.includes('Respuesta del servidor no válida')) {
                errorMessage = 'Error en la respuesta del servidor. Intenta nuevamente.';
            } else if (error.name === 'TypeError' && error.message.includes('fetch')) {
                errorMessage = 'Error de red. Verifica tu conexión a internet.';
            } else if (error.name === 'SyntaxError') {
                errorMessage = 'Error en el formato de respuesta del servidor.';
            }
        
        msgDiv.innerHTML = `
            <div style="color: #dc2626; background: #fee2e2; padding: 1.5rem; border-radius: 0.5rem; border: 1px solid #ef4444; text-align: center;">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">🔌</div>
                <div style="font-weight: 600; margin-bottom: 0.5rem;">Error de Conexión</div>
                <div style="font-size: 0.9rem;">${errorMessage}</div>
                <div style="margin-top: 1rem; font-size: 0.8rem; color: #991b1b;">
                    Si el problema persiste, contacta al soporte técnico
                </div>
            </div>
        `;
    }
}

// Spinner CSS (si no existe en tu CSS principal)
const style = document.createElement('style');
style.textContent = `
.loading .spinner {
    border: 4px solid #f3f3f3;
    border-top: 4px solid #2563eb;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    animation: spin 1s linear infinite;
    margin: 0 auto 1rem;
}
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}`;
document.head.appendChild(style);

// Hacer las funciones disponibles globalmente
window.mostrarModalColegio = mostrarModalColegio;
window.requerirLogin = requerirLogin;
window.cerrarModalCupos = cerrarModalCupos;
window.cerrarModalColegio = cerrarModalColegio;

console.log('Funciones globales registradas:', {
    mostrarModalColegio: typeof window.mostrarModalColegio,
    requerirLogin: typeof window.requerirLogin,
    cerrarModalCupos: typeof window.cerrarModalCupos,
    cerrarModalColegio: typeof window.cerrarModalColegio
});