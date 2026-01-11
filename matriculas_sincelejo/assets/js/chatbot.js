// Chatbot functionality
class Chatbot {
    constructor() {
        this.isOpen = false;
        this.messages = [];
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.addWelcomeMessage();
    }

    setupEventListeners() {
        // Toggle chatbot
        const toggle = document.getElementById('chatbot-toggle');
        const close = document.getElementById('chatbot-close');
        const window = document.getElementById('chatbot-window');

        if (toggle) {
            toggle.addEventListener('click', () => this.toggle());
        }

        if (close) {
            close.addEventListener('click', () => this.close());
        }

        // Send message
        const sendBtn = document.getElementById('chatbot-send');
        const input = document.getElementById('chatbot-input');

        if (sendBtn && input) {
            sendBtn.addEventListener('click', () => this.sendMessage());
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.sendMessage();
                }
            });
        }

        // Close on outside click
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.chatbot-container')) {
                this.close();
            }
        });
    }

    toggle() {
        const window = document.getElementById('chatbot-window');
        if (window) {
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                window.classList.add('active');
                this.focusInput();
            } else {
                window.classList.remove('active');
            }
        }
    }

    close() {
        const window = document.getElementById('chatbot-window');
        if (window) {
            this.isOpen = false;
            window.classList.remove('active');
        }
    }

    addWelcomeMessage() {
        this.addMessage('¡Hola! Soy tu asistente virtual. ¿En qué puedo ayudarte con el proceso de matrícula?', 'bot');
    }

    sendMessage() {
        const input = document.getElementById('chatbot-input');
        if (!input) return;

        const message = input.value.trim();
        if (!message) return;

        // Add user message
        this.addMessage(message, 'user');
        input.value = '';

        // Show typing indicator
        this.showTyping();

        // Simulate response delay
        setTimeout(() => {
            this.hideTyping();
            this.processMessage(message);
        }, 1000);
    }

    processMessage(message) {
        const response = this.getResponse(message);
        this.addMessage(response, 'bot');
    }

    getResponse(message) {
        const lowerMessage = message.toLowerCase();
        
        // Respuestas predefinidas
        const responses = {
            'hola': '¡Hola! ¿En qué puedo ayudarte con el proceso de matrícula?',
            'cupos': 'Para consultar cupos disponibles, ve a la sección "Cupos" y selecciona el colegio y grado que te interesa.',
            'preinscripcion': 'Para realizar una preinscripción, ve a la sección "Preinscripción" y llena el formulario con los datos del estudiante.',
            'documentos': 'Los documentos necesarios incluyen: carné de vacunas, certificados académicos, documento de identidad del estudiante y acudiente.',
            'colegios': 'Puedes explorar todos los colegios en la sección "Colegios" y usar los filtros para encontrar el que mejor se adapte a tus necesidades.',
            'contacto': 'Para más información puedes contactarnos al teléfono (605) 123-4567 o al correo info@matriculas-sincelejo.com',
            'horarios': 'Los horarios de atención son de lunes a viernes de 8:00 AM a 5:00 PM.',
            'gratis': 'Sí, el servicio es completamente gratuito para todos los usuarios.',
            'ayuda': 'Te puedo ayudar con: consulta de cupos, preinscripción, información de colegios, documentos requeridos y más.',
            'requisitos': 'Los requisitos básicos son: documento de identidad del estudiante, carné de vacunas, certificados académicos y datos del acudiente.',
            'fechas': 'Las fechas de matrícula varían según el colegio. Te recomendamos consultar directamente con la institución de tu interés.',
            'costos': 'Los costos varían según el tipo de colegio (público o privado). Los colegios públicos son gratuitos.',
            'zona': 'Los colegios están distribuidos en diferentes zonas de Sincelejo. Puedes usar los filtros para encontrar colegios por zona.',
            'jornada': 'Los colegios ofrecen diferentes jornadas: mañana, tarde o completa. Puedes filtrar por jornada en la sección de colegios.',
            'calendario': 'Los colegios pueden tener calendario A o B. Esta información está disponible en cada ficha del colegio.',
            'transporte': 'Algunos colegios ofrecen servicio de transporte. Te recomendamos consultar directamente con la institución.',
            'uniforme': 'Cada colegio tiene su propio uniforme. Los detalles se proporcionan al momento de la matrícula.',
            'alimentacion': 'Algunos colegios ofrecen servicio de alimentación. Consulta directamente con la institución.',
            'deportes': 'Muchos colegios ofrecen actividades deportivas. Consulta la información específica de cada institución.',
            'idiomas': 'Algunos colegios ofrecen programas bilingües. Revisa la información de cada colegio para más detalles.',
            'tecnologia': 'Muchos colegios cuentan con laboratorios de computación y programas de tecnología educativa.',
            'arte': 'Varios colegios ofrecen programas de arte, música y danza. Consulta la información específica de cada institución.'
        };

        // Buscar respuesta basada en palabras clave
        for (const [keyword, response] of Object.entries(responses)) {
            if (lowerMessage.includes(keyword)) {
                return response;
            }
        }

        // Respuestas para preguntas específicas
        if (lowerMessage.includes('como') || lowerMessage.includes('cómo')) {
            if (lowerMessage.includes('buscar') || lowerMessage.includes('encontrar')) {
                return 'Para buscar colegios, usa los filtros en la sección "Colegios". Puedes filtrar por tipo, jornada y zona.';
            }
            if (lowerMessage.includes('consultar') || lowerMessage.includes('ver')) {
                return 'Para consultar cupos, ve a la sección "Cupos", selecciona el colegio y grado, y haz clic en "Consultar Cupos".';
            }
            if (lowerMessage.includes('preinscribir') || lowerMessage.includes('inscribir')) {
                return 'Para preinscribirte, ve a la sección "Preinscripción", llena el formulario con los datos del estudiante y acudiente, y envía los documentos requeridos.';
            }
        }

        if (lowerMessage.includes('donde') || lowerMessage.includes('dónde')) {
            return 'Puedes encontrar toda la información en esta misma página web. Usa el menú de navegación para acceder a las diferentes secciones.';
        }

        if (lowerMessage.includes('cuando') || lowerMessage.includes('cuándo')) {
            return 'Las fechas de matrícula varían según el colegio. Te recomendamos consultar directamente con la institución de tu interés.';
        }

        if (lowerMessage.includes('que') || lowerMessage.includes('qué')) {
            if (lowerMessage.includes('necesito') || lowerMessage.includes('requiero')) {
                return 'Para la preinscripción necesitas: documento de identidad del estudiante, carné de vacunas, certificados académicos y datos del acudiente.';
            }
            if (lowerMessage.includes('hacer') || lowerMessage.includes('proceso')) {
                return 'El proceso es: 1) Buscar colegios, 2) Consultar cupos, 3) Realizar preinscripción, 4) Esperar confirmación del colegio.';
            }
        }

        // Respuesta por defecto
        return 'No entiendo tu pregunta específica. ¿Podrías reformularla? También puedes preguntarme sobre: cupos, preinscripción, colegios, documentos, requisitos, fechas, costos, zonas, jornadas, calendarios, transporte, uniformes, alimentación, deportes, idiomas, tecnología o arte.';
    }

    addMessage(text, type) {
        const messagesContainer = document.getElementById('chatbot-messages');
        if (!messagesContainer) return;

        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${type}`;
        messageDiv.innerHTML = `<p>${text}</p>`;

        messagesContainer.appendChild(messageDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;

        // Guardar mensaje
        this.messages.push({ text, type, timestamp: new Date() });
    }

    showTyping() {
        const messagesContainer = document.getElementById('chatbot-messages');
        if (!messagesContainer) return;

        const typingDiv = document.createElement('div');
        typingDiv.className = 'message bot typing';
        typingDiv.id = 'typing-indicator';
        typingDiv.innerHTML = '<p><i class="fas fa-ellipsis-h"></i> Escribiendo...</p>';

        messagesContainer.appendChild(typingDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    hideTyping() {
        const typingIndicator = document.getElementById('typing-indicator');
        if (typingIndicator) {
            typingIndicator.remove();
        }
    }

    focusInput() {
        const input = document.getElementById('chatbot-input');
        if (input) {
            input.focus();
        }
    }

    // Método para obtener sugerencias de preguntas
    getSuggestions() {
        return [
            '¿Cómo consultar cupos?',
            '¿Qué documentos necesito?',
            '¿Cuáles son los requisitos?',
            '¿Cómo hacer la preinscripción?',
            '¿Cuáles son los costos?',
            '¿Qué zonas hay disponibles?',
            '¿Cuáles son los horarios?'
        ];
    }

    // Método para mostrar sugerencias
    showSuggestions() {
        const suggestions = this.getSuggestions();
        const messagesContainer = document.getElementById('chatbot-messages');
        if (!messagesContainer) return;

        const suggestionsDiv = document.createElement('div');
        suggestionsDiv.className = 'suggestions';
        suggestionsDiv.innerHTML = `
            <p><strong>Sugerencias:</strong></p>
            <div class="suggestion-buttons">
                ${suggestions.map(suggestion => `
                    <button class="suggestion-btn" onclick="chatbot.askSuggestion('${suggestion}')">
                        ${suggestion}
                    </button>
                `).join('')}
            </div>
        `;

        messagesContainer.appendChild(suggestionsDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    // Método para manejar sugerencias
    askSuggestion(suggestion) {
        this.addMessage(suggestion, 'user');
        this.processMessage(suggestion);
        
        // Remover sugerencias después de usarlas
        const suggestionsDiv = document.querySelector('.suggestions');
        if (suggestionsDiv) {
            suggestionsDiv.remove();
        }
    }

    // Método para limpiar historial
    clearHistory() {
        const messagesContainer = document.getElementById('chatbot-messages');
        if (messagesContainer) {
            messagesContainer.innerHTML = '';
        }
        this.messages = [];
        this.addWelcomeMessage();
    }

    // Método para exportar conversación
    exportConversation() {
        const conversation = this.messages.map(msg => 
            `${msg.type === 'user' ? 'Usuario' : 'Bot'}: ${msg.text}`
        ).join('\n');
        
        const blob = new Blob([conversation], { type: 'text/plain' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'conversacion-chatbot.txt';
        a.click();
        URL.revokeObjectURL(url);
    }
}

// Inicializar chatbot cuando el DOM esté listo
let chatbot;
document.addEventListener('DOMContentLoaded', function() {
    chatbot = new Chatbot();
    
    // Mostrar sugerencias después de un tiempo
    setTimeout(() => {
        if (chatbot.isOpen) {
            chatbot.showSuggestions();
        }
    }, 3000);
});

// Funciones globales para acceso desde HTML
window.askSuggestion = function(suggestion) {
    if (chatbot) {
        chatbot.askSuggestion(suggestion);
    }
};

window.clearChatbotHistory = function() {
    if (chatbot) {
        chatbot.clearHistory();
    }
};

window.exportChatbotConversation = function() {
    if (chatbot) {
        chatbot.exportConversation();
    }
}; 