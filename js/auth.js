// Unity Network Authentication System
class UnityAuth {
    constructor() {
        this.sessionId = localStorage.getItem('unity_session_id');
        this.user = JSON.parse(localStorage.getItem('unity_user') || 'null');
        this.apiBase = 'api.php?endpoint=';
        
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.checkAuthStatus();
        this.updateUI();
    }

    setupEventListeners() {
        // Login/Register buttons
        document.getElementById('login-btn')?.addEventListener('click', () => this.showLoginModal());
        document.getElementById('show-register')?.addEventListener('click', () => this.showRegisterModal());
        document.getElementById('show-login')?.addEventListener('click', () => this.showLoginModal());
        
        // Close modals
        document.getElementById('close-login')?.addEventListener('click', () => this.hideModal('login-modal'));
        document.getElementById('close-register')?.addEventListener('click', () => this.hideModal('register-modal'));
        document.getElementById('close-link')?.addEventListener('click', () => this.hideModal('link-modal'));
        document.getElementById('close-profile')?.addEventListener('click', () => this.hideModal('profile-modal'));
        
        // Forms
        document.getElementById('login-form')?.addEventListener('submit', (e) => this.handleLogin(e));
        document.getElementById('register-form')?.addEventListener('submit', (e) => this.handleRegister(e));
        
        // User menu
        document.getElementById('logout-btn')?.addEventListener('click', () => this.logout());
        document.getElementById('link-account-btn')?.addEventListener('click', () => this.showLinkModal());
        document.getElementById('profile-btn')?.addEventListener('click', () => this.showProfileModal());
        
        // Link account
        document.getElementById('generate-link-code')?.addEventListener('click', () => this.generateLinkCode());
        document.getElementById('copy-link-code')?.addEventListener('click', () => this.copyLinkCode());
        
        // Close modals on outside click
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });
    }

    async checkAuthStatus() {
        if (!this.sessionId) return;

        try {
            const response = await fetch(`${this.apiBase}profile`, {
                headers: {
                    'Authorization': `Bearer ${this.sessionId}`
                }
            });

            if (response.ok) {
                const data = await response.json();
                if (data.success) {
                    this.user = data.profile;
                    localStorage.setItem('unity_user', JSON.stringify(this.user));
                    this.updateUI();
                } else {
                    this.clearAuth();
                }
            } else {
                this.clearAuth();
            }
        } catch (error) {
            console.error('Auth check failed:', error);
        }
    }

    updateUI() {
        const loginBtn = document.getElementById('login-btn');
        const userMenu = document.getElementById('user-menu');
        const userName = document.getElementById('user-name');

        if (this.user && this.sessionId) {
            // User is logged in
            loginBtn.style.display = 'none';
            userMenu.style.display = 'flex';
            userName.textContent = this.user.username;
            
            // Update link account button text
            const linkBtn = document.getElementById('link-account-btn');
            const staffBtn = document.getElementById('staff-panel-btn');
            if (linkBtn) {
                linkBtn.textContent = this.user.minecraft_uuid ? 'Cuenta Vinculada ✓' : 'Vincular Cuenta';
                linkBtn.disabled = !!this.user.minecraft_uuid;
            }
            if (staffBtn && (this.user.role === 'staff' || this.user.role === 'admin')) {
                staffBtn.style.display = 'block';
            }
        } else {
            // User is not logged in
            loginBtn.style.display = 'inline-flex';
            userMenu.style.display = 'none';
        }
    }

    showLoginModal() {
        this.hideModal('register-modal');
        const modal = document.getElementById('login-modal');
        modal.style.display = 'flex';
    }

    showRegisterModal() {
        this.hideModal('login-modal');
        const modal = document.getElementById('register-modal');
        modal.style.display = 'flex';
    }

    showLinkModal() {
        if (!this.user || !this.sessionId) {
            this.showMessage('Debes iniciar sesión primero', 'error');
            return;
        }

        if (this.user.minecraft_uuid) {
            this.showMessage('Tu cuenta ya está vinculada', 'info');
            return;
        }

        const modal = document.getElementById('link-modal');
        modal.style.display = 'flex';
        document.getElementById('link-code-display').style.display = 'none';
    }

    showProfileModal() {
        if (!this.user || !this.sessionId) {
            this.showMessage('Debes iniciar sesión primero', 'error');
            return;
        }

        const modal = document.getElementById('profile-modal');
        if (modal) {
            document.getElementById('profile-username').textContent = this.user.username;
            document.getElementById('profile-email').textContent = this.user.email;
            document.getElementById('profile-role').textContent = this.user.role;
            document.getElementById('profile-uuid').textContent = this.user.minecraft_uuid || 'No vinculado';
            modal.style.display = 'flex';
        }
    }

    hideModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
        }
    }

    async handleLogin(e) {
        e.preventDefault();
        
        const username = document.getElementById('login-username').value;
        const password = document.getElementById('login-password').value;

        if (!username || !password) {
            this.showMessage('Por favor completa todos los campos', 'error');
            return;
        }

        try {
            const response = await fetch(`${this.apiBase}login`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    login: username,
                    password: password
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                this.sessionId = data.session_id;
                this.user = data.user;
                
                localStorage.setItem('unity_session_id', this.sessionId);
                localStorage.setItem('unity_user', JSON.stringify(this.user));
                
                this.hideModal('login-modal');
                this.updateUI();
                this.showMessage('¡Bienvenido de vuelta!', 'success');
                
                // Clear form
                document.getElementById('login-form').reset();
            } else {
                this.showMessage(data.error || 'Error al iniciar sesión', 'error');
            }
        } catch (error) {
            console.error('Login error:', error);
            this.showMessage('Error de conexión', 'error');
        }
    }

    async handleRegister(e) {
        e.preventDefault();
        
        const username = document.getElementById('register-username').value;
        const email = document.getElementById('register-email').value;
        const password = document.getElementById('register-password').value;
        const uuid = document.getElementById('register-uuid').value;

        if (!username || !email || !password) {
            this.showMessage('Por favor completa todos los campos obligatorios', 'error');
            return;
        }

        const registerData = {
            username: username,
            email: email,
            password: password
        };

        if (uuid) {
            registerData.minecraft_uuid = uuid;
        }

        try {
            const response = await fetch(`${this.apiBase}register`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(registerData)
            });

            const data = await response.json();

            if (response.ok && data.success) {
                this.sessionId = data.session_id;
                this.user = data.user;
                
                localStorage.setItem('unity_session_id', this.sessionId);
                localStorage.setItem('unity_user', JSON.stringify(this.user));
                
                this.hideModal('register-modal');
                this.updateUI();
                this.showMessage('¡Cuenta creada exitosamente!', 'success');
                
                // Clear form
                document.getElementById('register-form').reset();
            } else {
                this.showMessage(data.error || 'Error al crear la cuenta', 'error');
            }
        } catch (error) {
            console.error('Register error:', error);
            this.showMessage('Error de conexión', 'error');
        }
    }

    async generateLinkCode() {
        if (!this.sessionId) {
            this.showMessage('Debes iniciar sesión primero', 'error');
            return;
        }

        try {
            const response = await fetch(`${this.apiBase}generate-link-code`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${this.sessionId}`,
                    'Content-Type': 'application/json'
                }
            });

            const data = await response.json();

            if (response.ok && data.success) {
                document.getElementById('link-code-text').textContent = data.link_code;
                document.getElementById('link-code-command').textContent = data.link_code;
                document.getElementById('link-code-display').style.display = 'block';
                
                // Start countdown timer
                this.startLinkTimer(data.expires_in_seconds || 600);
                
                this.showMessage('Código generado. Úsalo en Minecraft con /link', 'success');
            } else {
                this.showMessage(data.error || 'Error al generar código', 'error');
            }
        } catch (error) {
            console.error('Generate link code error:', error);
            this.showMessage('Error de conexión', 'error');
        }
    }

    copyLinkCode() {
        const codeText = document.getElementById('link-code-text').textContent;
        
        if (navigator.clipboard) {
            navigator.clipboard.writeText(codeText).then(() => {
                this.showMessage('Código copiado al portapapeles', 'success');
            });
        } else {
            // Fallback
            const textArea = document.createElement('textarea');
            textArea.value = codeText;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            this.showMessage('Código copiado al portapapeles', 'success');
        }
    }

    startLinkTimer(seconds) {
        const timerElement = document.getElementById('link-timer');
        let remaining = seconds;

        const timer = setInterval(() => {
            const minutes = Math.floor(remaining / 60);
            const secs = remaining % 60;
            timerElement.textContent = `${minutes}:${secs.toString().padStart(2, '0')}`;
            
            remaining--;
            
            if (remaining < 0) {
                clearInterval(timer);
                timerElement.textContent = 'Expirado';
                document.getElementById('link-code-display').style.display = 'none';
                this.showMessage('El código ha expirado. Genera uno nuevo.', 'warning');
            }
        }, 1000);
    }

    async logout() {
        if (!this.sessionId) return;

        try {
            await fetch(`${this.apiBase}/logout.php`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${this.sessionId}`
                }
            });
        } catch (error) {
            console.error('Logout error:', error);
        }

        this.clearAuth();
        this.showMessage('Sesión cerrada correctamente', 'info');
    }

    clearAuth() {
        this.sessionId = null;
        this.user = null;
        localStorage.removeItem('unity_session_id');
        localStorage.removeItem('unity_user');
        this.updateUI();
    }

    showMessage(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `realtime-notification ${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-icon">${this.getNotificationIcon(type)}</span>
                <span class="notification-message">${message}</span>
            </div>
        `;
        
        // Add styles
        notification.style.cssText = `
            position: fixed;
            top: 100px;
            right: 20px;
            background: rgba(26, 26, 26, 0.95);
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            border-left: 4px solid ${this.getNotificationColor(type)};
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            z-index: 10000;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 300px;
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);
        
        // Remove after delay
        setTimeout(() => {
            notification.style.transform = 'translateX(400px)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 4000);
    }

    getNotificationIcon(type) {
        switch (type) {
            case 'success': return '✅';
            case 'error': return '❌';
            case 'warning': return '⚠️';
            case 'info': return 'ℹ️';
            default: return 'ℹ️';
        }
    }

    getNotificationColor(type) {
        switch (type) {
            case 'success': return '#4CAF50';
            case 'error': return '#f44336';
            case 'warning': return '#ff9800';
            case 'info': return '#2196f3';
            default: return '#4CAF50';
        }
    }
}

// Initialize authentication system
let unityAuth = null;

// Wait for DOM and other scripts to load
function initAuth() {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAuth);
        return;
    }
    
    unityAuth = new UnityAuth();
    
    // Listen for WebSocket account link events
    setTimeout(() => {
        if (window.unityWS) {
            window.unityWS.on('account_link', (data) => {
                if (unityAuth.user && data.player.name === unityAuth.user.username) {
                    // Refresh user data
                    unityAuth.checkAuthStatus();
                    unityAuth.showMessage('¡Cuenta vinculada exitosamente!', 'success');
                    unityAuth.hideModal('link-modal');
                }
            });
        }
    }, 1000);
}

// Initialize immediately or wait for DOM
initAuth();

// Export for global access
window.UnityAuth = UnityAuth;
window.unityAuth = unityAuth;