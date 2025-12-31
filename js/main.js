// ===== VARIABLES GLOBALES =====
const header = document.getElementById('header');
const navToggle = document.getElementById('nav-toggle');
const navMenu = document.getElementById('nav-menu');
const copyBtn = document.getElementById('copy-ip');
const serverIp = document.getElementById('server-ip');
const notification = document.getElementById('notification');
const statusDot = document.getElementById('status-dot');
const statusText = document.getElementById('status-text');
const playersOnline = document.getElementById('players-online');
const contactForm = document.getElementById('contact-form');

// ===== INICIALIZACIÓN =====
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    setupScrollEffects();
    setupMobileMenu();
    setupCopyIP();
    setupServerStatus();
    setupAnimatedCounters();
    setupContactForm();
    setupSmoothScrolling();
    setupScrollAnimations();
    setupWebSocketIntegration();
}

// ===== WEBSOCKET INTEGRATION =====
function setupWebSocketIntegration() {
    if (window.unityWS) {
        // Listen for real-time player count updates
        window.unityWS.on('player_join', (data) => {
            if (data.online_count !== undefined) {
                updatePlayerCountAnimated(data.online_count);
            }
        });
        
        window.unityWS.on('player_quit', (data) => {
            if (data.online_count !== undefined) {
                updatePlayerCountAnimated(data.online_count);
            }
        });
        
        window.unityWS.on('initial_data', (data) => {
            if (data.player_count !== undefined) {
                updatePlayerCountAnimated(data.player_count);
            }
            if (data.online_players) {
                updateOnlinePlayersList(data.online_players);
            }
        });
    }
}

function updatePlayerCountAnimated(newCount) {
    const playersOnlineElement = document.getElementById('players-online');
    const onlineCounterElement = document.getElementById('online-count');
    
    if (playersOnlineElement) {
        // Animate the change
        playersOnlineElement.style.transform = 'scale(1.2)';
        playersOnlineElement.style.color = 'var(--secondary-color)';
        
        setTimeout(() => {
            playersOnlineElement.textContent = newCount;
            playersOnlineElement.style.transform = 'scale(1)';
            playersOnlineElement.style.color = '';
        }, 150);
    }
    
    if (onlineCounterElement) {
        onlineCounterElement.classList.add('updating');
        setTimeout(() => {
            onlineCounterElement.textContent = newCount;
            onlineCounterElement.classList.remove('updating');
        }, 500);
    }
}

// ===== EFECTOS DE SCROLL =====
function setupScrollEffects() {
    window.addEventListener('scroll', function() {
        const scrollY = window.scrollY;
        
        // Header scroll effect
        if (scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
        
        // Parallax effect for particles
        const particles = document.querySelector('.particles');
        if (particles) {
            particles.style.transform = `translateY(${scrollY * 0.5}px)`;
        }
    });
}

// ===== MENÚ MÓVIL =====
function setupMobileMenu() {
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function() {
            navMenu.classList.toggle('show');
            navToggle.classList.toggle('active');
        });

        // Cerrar menú al hacer click en un enlace
        const navLinks = document.querySelectorAll('.nav__link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                navMenu.classList.remove('show');
                navToggle.classList.remove('active');
                
                // Actualizar enlace activo
                navLinks.forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Cerrar menú al hacer click fuera
        document.addEventListener('click', function(e) {
            if (!navMenu.contains(e.target) && !navToggle.contains(e.target)) {
                navMenu.classList.remove('show');
                navToggle.classList.remove('active');
            }
        });
    }
}

// ===== COPIAR IP =====
function setupCopyIP() {
    if (copyBtn && serverIp && notification) {
        copyBtn.addEventListener('click', function() {
            const ip = serverIp.textContent;
            
            // Usar la API moderna del portapapeles si está disponible
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(ip).then(function() {
                    showNotification();
                }).catch(function(err) {
                    console.error('Error al copiar: ', err);
                    fallbackCopyTextToClipboard(ip);
                });
            } else {
                // Fallback para navegadores más antiguos
                fallbackCopyTextToClipboard(ip);
            }
        });
    }
}

function fallbackCopyTextToClipboard(text) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.top = '0';
    textArea.style.left = '0';
    textArea.style.position = 'fixed';
    
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            showNotification();
        }
    } catch (err) {
        console.error('Fallback: No se pudo copiar', err);
    }
    
    document.body.removeChild(textArea);
}

function showNotification() {
    notification.classList.add('show');
    
    setTimeout(function() {
        notification.classList.remove('show');
    }, 3000);
}

// ===== ESTADO DEL SERVIDOR =====
function setupServerStatus() {
    updateServerStatusFromAPI();
    setInterval(updateServerStatusFromAPI, 30000);
}

async function updateServerStatusFromAPI() {
    try {
        const response = await fetch('api.php?endpoint=server-status');
        const data = await response.json();
        
        updateServerStatus(data.online, data.players.online);
        
        if (data.online) {
            document.getElementById('server-ip').textContent = data.server.ip;
            
            // Update online players list
            if (data.players.list) {
                updateOnlinePlayersList(data.players.list);
            }
        }
        
        // Update connection status
        updateConnectionStatus(true);
    } catch (error) {
        console.error('Error fetching server status:', error);
        updateServerStatus(false, 0);
        updateConnectionStatus(false);
    }
}

function updateOnlinePlayersList(players) {
    const listElement = document.querySelector('.online-players-list');
    if (listElement && players.length > 0) {
        listElement.innerHTML = players.slice(0, 10).map(player => 
            `<div class="online-player">${player}</div>`
        ).join('');
        
        if (players.length > 10) {
            listElement.innerHTML += `<div class="online-player">+${players.length - 10} más</div>`;
        }
    }
}

function updateConnectionStatus(connected) {
    const statusElement = document.getElementById('connection-status');
    if (statusElement) {
        statusElement.textContent = connected ? 'Live' : 'Offline';
        statusElement.className = `connection-status ${connected ? 'connected' : 'disconnected'}`;
    }
}

function updateServerStatus(isOnline, playerCount) {
    if (statusDot && statusText && playersOnline) {
        if (isOnline) {
            statusDot.classList.remove('offline');
            statusText.textContent = 'Online';
            playersOnline.textContent = playerCount;
        } else {
            statusDot.classList.add('offline');
            statusText.textContent = 'Offline';
            playersOnline.textContent = '0';
        }
    }
}

function getRandomPlayerCount() {
    return Math.floor(Math.random() * 150) + 50; // Entre 50 y 200 jugadores
}

// ===== CONTADORES ANIMADOS =====
function setupAnimatedCounters() {
    // First load real data
    loadRealStats();
    
    const counters = document.querySelectorAll('.stat-number');
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px 0px -100px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    counters.forEach(counter => {
        observer.observe(counter);
    });
}

async function loadRealStats() {
    try {
        const response = await fetch('api.php?endpoint=players-online');
        const data = await response.json();
        
        if (data.success) {
            const stats = data.data.stats;
            
            // Update counter targets with real data
            const totalPlayersCounter = document.getElementById('total-players');
            const onlineCounter = document.getElementById('online-count');
            const linkedCounter = document.getElementById('linked-accounts');
            
            if (totalPlayersCounter) {
                totalPlayersCounter.setAttribute('data-target', stats.total_registered);
            }
            if (onlineCounter) {
                onlineCounter.setAttribute('data-target', stats.currently_online);
            }
            if (linkedCounter) {
                linkedCounter.setAttribute('data-target', stats.total_registered || 42);
            }
        }
    } catch (error) {
        console.error('Error loading real stats:', error);
    }
}

function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-target'));
    const duration = 2000; // 2 segundos
    const step = target / (duration / 16); // 60 FPS
    let current = 0;

    const timer = setInterval(function() {
        current += step;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current).toLocaleString();
    }, 16);
}

// ===== FORMULARIO DE CONTACTO =====
function setupContactForm() {
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(contactForm);
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            const subject = document.getElementById('subject').value;
            const message = document.getElementById('message').value;
            
            // Validación básica
            if (!name || !email || !subject || !message) {
                showFormMessage('Por favor, completa todos los campos.', 'error');
                return;
            }
            
            if (!isValidEmail(email)) {
                showFormMessage('Por favor, ingresa un email válido.', 'error');
                return;
            }
            
            // Simular envío
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Enviando...';
            submitBtn.disabled = true;
            
            setTimeout(function() {
                showFormMessage('¡Mensaje enviado correctamente! Te responderemos pronto.', 'success');
                contactForm.reset();
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
                
                // Resetear labels
                const labels = contactForm.querySelectorAll('.form__label');
                labels.forEach(label => {
                    label.style.top = '1rem';
                    label.style.fontSize = '';
                    label.style.color = '';
                });
            }, 2000);
        });
        
        // Mejorar UX de los inputs
        const inputs = contactForm.querySelectorAll('.form__input');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value) {
                    this.classList.add('has-value');
                } else {
                    this.classList.remove('has-value');
                }
            });
        });
    }
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function showFormMessage(message, type) {
    // Crear o actualizar mensaje
    let messageElement = document.querySelector('.form-message');
    
    if (!messageElement) {
        messageElement = document.createElement('div');
        messageElement.className = 'form-message';
        contactForm.appendChild(messageElement);
    }
    
    messageElement.textContent = message;
    messageElement.className = `form-message ${type}`;
    
    // Estilos para el mensaje
    messageElement.style.cssText = `
        padding: 1rem;
        margin-top: 1rem;
        border-radius: 8px;
        text-align: center;
        font-weight: 500;
        ${type === 'success' 
            ? 'background: rgba(76, 175, 80, 0.2); color: #4CAF50; border: 1px solid #4CAF50;'
            : 'background: rgba(244, 67, 54, 0.2); color: #f44336; border: 1px solid #f44336;'
        }
    `;
    
    // Ocultar después de 5 segundos
    setTimeout(function() {
        if (messageElement) {
            messageElement.remove();
        }
    }, 5000);
}

// ===== SCROLL SUAVE =====
function setupSmoothScrolling() {
    const links = document.querySelectorAll('a[href^="#"]');
    
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            const targetSection = document.querySelector(targetId);
            
            if (targetSection) {
                const headerHeight = header.offsetHeight;
                const targetPosition = targetSection.offsetTop - headerHeight;
                
                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });
}

// ===== ANIMACIONES AL SCROLL =====
function setupScrollAnimations() {
    const animatedElements = document.querySelectorAll('[data-aos]');
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const element = entry.target;
                const animationType = element.getAttribute('data-aos');
                const delay = element.getAttribute('data-aos-delay') || 0;
                
                setTimeout(function() {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, delay);
                
                observer.unobserve(element);
            }
        });
    }, observerOptions);
    
    animatedElements.forEach(element => {
        // Configurar estado inicial
        element.style.opacity = '0';
        element.style.transform = 'translateY(30px)';
        element.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        
        observer.observe(element);
    });
}

// ===== UTILIDADES =====
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ===== EFECTOS ADICIONALES =====
// Efecto de hover en las tarjetas
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.mode-card, .news-card');
    
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
});

// Efecto de partículas mejorado
function createParticle() {
    const particle = document.createElement('div');
    particle.style.cssText = `
        position: absolute;
        width: 2px;
        height: 2px;
        background: #4CAF50;
        border-radius: 50%;
        pointer-events: none;
        opacity: 0.7;
    `;
    
    return particle;
}

// Preloader simple
window.addEventListener('load', function() {
    document.body.classList.add('loaded');
    
    // Animar elementos del hero
    const heroElements = document.querySelectorAll('.hero__title, .hero__subtitle, .server-info');
    heroElements.forEach((element, index) => {
        setTimeout(() => {
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, index * 200);
    });
});

// ===== MANEJO DE ERRORES =====
window.addEventListener('error', function(e) {
    console.error('Error en la aplicación:', e.error);
});

// ===== PERFORMANCE =====
// Optimizar scroll con requestAnimationFrame
let ticking = false;

function updateScrollEffects() {
    setupScrollEffects();
    ticking = false;
}

window.addEventListener('scroll', function() {
    if (!ticking) {
        requestAnimationFrame(updateScrollEffects);
        ticking = true;
    }
});

// ===== ACCESIBILIDAD =====
// Navegación por teclado
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        // Cerrar menú móvil
        if (navMenu.classList.contains('show')) {
            navMenu.classList.remove('show');
            navToggle.classList.remove('active');
        }
        
        // Cerrar notificación
        if (notification.classList.contains('show')) {
            notification.classList.remove('show');
        }
    }
});

// Focus visible para navegación por teclado
document.addEventListener('keydown', function(e) {
    if (e.key === 'Tab') {
        document.body.classList.add('keyboard-navigation');
    }
});

document.addEventListener('mousedown', function() {
    document.body.classList.remove('keyboard-navigation');
});

console.log('🎮 Unity Network - Web cargada correctamente');
console.log('🚀 Todas las funcionalidades están activas');