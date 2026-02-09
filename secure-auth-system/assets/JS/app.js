/**
 * Secure Authentication System - Main Application
 * Handles frontend logic, validation, and API communication
 */

class AuthApp {
    constructor() {
        this.csrfToken = null;
        this.currentView = 'login';
        this.init();
    }

    /**
     * Initialize application
     */
    init() {
        this.initCSRFToken();
        this.checkSession();
        this.bindEvents();
    }

    /**
     * Initialize CSRF token
     */
    async initCSRFToken() {
        try {
            const response = await fetch('api/get_csrf.php');
            const data = await response.json();
            if (data.success) {
                this.csrfToken = data.csrf_token;
            }
        } catch (error) {
            console.error('Failed to get CSRF token:', error);
        }
    }

    /**
     * Check if user is already logged in
     */
    async checkSession() {
        try {
            const response = await this.makeRequest('check_session', {});
            if (response.logged_in) {
                this.showDashboard(response.user);
            }
        } catch (error) {
            console.error('Session check failed:', error);
        }
    }

    /**
     * Bind event listeners
     */
    bindEvents() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => this.handleLogin(e));
        }

        // Registration form
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => this.handleRegister(e));
        }

        // View switchers
        document.getElementById('showRegister')?.addEventListener('click', (e) => {
            e.preventDefault();
            this.switchView('register');
        });

        document.getElementById('showLogin')?.addEventListener('click', (e) => {
            e.preventDefault();
            this.switchView('login');
        });

        // Logout button
        document.getElementById('logoutBtn')?.addEventListener('click', () => this.handleLogout());

        // Refresh security logs
        document.getElementById('refreshLogs')?.addEventListener('click', () => this.loadSecurityLogs());

        // Password toggle buttons
        document.querySelectorAll('.toggle-password').forEach(btn => {
            btn.addEventListener('click', () => this.togglePassword(btn));
        });

        // Password strength checker
        const regPassword = document.getElementById('reg_password');
        if (regPassword) {
            regPassword.addEventListener('input', (e) => this.checkPasswordStrength(e.target.value));
        }

        // Input validation
        this.setupInputValidation();
    }

    /**
     * Handle login form submission
     */
    async handleLogin(e) {
        e.preventDefault();
        
        const form = e.target;
        const submitBtn = document.getElementById('loginBtn');
        const messageEl = document.getElementById('loginMessage');
        
        // Get form data
        const username = form.username.value.trim();
        const password = form.password.value;
        
        // Basic validation
        if (!username || !password) {
            this.showMessage(messageEl, 'Please fill in all fields', 'error');
            return;
        }
        
        // Set loading state
        submitBtn.classList.add('loading');
        this.hideMessage(messageEl);
        
        try {
            const response = await this.makeRequest('login', {
                username,
                password
            });
            
            if (response.success) {
                this.showMessage(messageEl, response.message, 'success');
                setTimeout(() => {
                    this.showDashboard(response.user);
                }, 500);
            } else {
                this.showMessage(messageEl, response.message, 'error');
            }
        } catch (error) {
            this.showMessage(messageEl, 'An error occurred. Please try again.', 'error');
            console.error('Login error:', error);
        } finally {
            submitBtn.classList.remove('loading');
        }
    }

    /**
     * Handle registration form submission
     */
    async handleRegister(e) {
        e.preventDefault();
        
        const form = e.target;
        const submitBtn = document.getElementById('registerBtn');
        const messageEl = document.getElementById('registerMessage');
        
        // Get form data
        const fullName = form.full_name.value.trim();
        const username = form.username.value.trim();
        const email = form.email.value.trim();
        const password = form.password.value;
        
        // Basic validation
        if (!fullName || !username || !email || !password) {
            this.showMessage(messageEl, 'Please fill in all fields', 'error');
            return;
        }
        
        // Set loading state
        submitBtn.classList.add('loading');
        this.hideMessage(messageEl);
        
        try {
            const response = await this.makeRequest('register', {
                full_name: fullName,
                username,
                email,
                password
            });
            
            if (response.success) {
                this.showMessage(messageEl, response.message, 'success');
                form.reset();
                setTimeout(() => {
                    this.switchView('login');
                    const loginMessage = document.getElementById('loginMessage');
                    this.showMessage(loginMessage, 'Account created! Please sign in.', 'success');
                }, 1500);
            } else {
                this.showMessage(messageEl, response.message, 'error');
            }
        } catch (error) {
            this.showMessage(messageEl, 'An error occurred. Please try again.', 'error');
            console.error('Registration error:', error);
        } finally {
            submitBtn.classList.remove('loading');
        }
    }

    /**
     * Handle logout
     */
    async handleLogout() {
        try {
            const response = await this.makeRequest('logout', {});
            if (response.success) {
                this.switchView('login');
                const loginMessage = document.getElementById('loginMessage');
                this.showMessage(loginMessage, 'Logged out successfully', 'success');
            }
        } catch (error) {
            console.error('Logout error:', error);
        }
    }

    /**
     * Make API request
     */
    async makeRequest(action, data) {
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action,
                csrf_token: this.csrfToken,
                ...data
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    }

    /**
     * Switch between views
     */
    switchView(view) {
        const views = {
            login: document.getElementById('loginView'),
            register: document.getElementById('registerView'),
            dashboard: document.getElementById('dashboardView')
        };

        Object.keys(views).forEach(key => {
            if (views[key]) {
                views[key].classList.toggle('hidden', key !== view);
            }
        });

        this.currentView = view;
    }

    /**
     * Show dashboard with user data
     */
    showDashboard(user) {
        this.switchView('dashboard');
        
        // Set user info
        document.getElementById('userName').textContent = user.full_name;
        document.getElementById('userEmail').textContent = user.email;
        
        // Set avatar initial
        const initial = user.full_name.charAt(0).toUpperCase();
        document.getElementById('userAvatar').textContent = initial;
        
        // Set account info
        document.getElementById('dashUsername').textContent = user.username;
        document.getElementById('dashEmail').textContent = user.email;
        document.getElementById('dashFullName').textContent = user.full_name;
        document.getElementById('dashCreated').textContent = this.formatDate(user.created_at);
        document.getElementById('dashLastLogin').textContent = this.formatDate(user.last_login);
        
        // Load security logs
        this.loadSecurityLogs();
    }

    /**
     * Load security logs
     */
    async loadSecurityLogs() {
        const activityList = document.getElementById('activityList');
        activityList.innerHTML = '<div class="loading-state">Loading activity...</div>';
        
        try {
            const response = await this.makeRequest('get_security_logs', {});
            if (response.success) {
                this.displaySecurityLogs(response.logs);
            }
        } catch (error) {
            activityList.innerHTML = '<div class="loading-state">Failed to load activity</div>';
            console.error('Failed to load security logs:', error);
        }
    }

    /**
     * Display security logs
     */
    displaySecurityLogs(logs) {
        const activityList = document.getElementById('activityList');
        
        if (logs.length === 0) {
            activityList.innerHTML = '<div class="loading-state">No activity yet</div>';
            return;
        }
        
        activityList.innerHTML = logs.map(log => {
            const iconType = log.event_type.includes('failed') ? 'error' : 
                           log.event_type === 'login' ? 'success' : 'info';
            const icon = iconType === 'success' ? '✓' : 
                        iconType === 'error' ? '✕' : '•';
            
            return `
                <div class="activity-item">
                    <div class="activity-icon ${iconType}">${icon}</div>
                    <div class="activity-details">
                        <div class="activity-type">${this.formatEventType(log.event_type)}</div>
                        <div class="activity-description">${log.description}</div>
                        <div class="activity-meta">
                            ${this.formatDate(log.created_at)} • ${log.ip_address}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    /**
     * Toggle password visibility
     */
    togglePassword(btn) {
        const targetId = btn.dataset.target;
        const input = document.getElementById(targetId);
        
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = `
                <svg class="eye-icon" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M2 2L18 18" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M10 4C5 4 2 10 2 10s3 6 8 6 8-6 8-6-3-6-8-6z" stroke="currentColor" stroke-width="1.5"/>
                </svg>
            `;
        } else {
            input.type = 'password';
            btn.innerHTML = `
                <svg class="eye-icon" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M10 4C5 4 2 10 2 10s3 6 8 6 8-6 8-6-3-6-8-6z" stroke="currentColor" stroke-width="1.5"/>
                    <circle cx="10" cy="10" r="2.5" stroke="currentColor" stroke-width="1.5"/>
                </svg>
            `;
        }
    }

    /**
     * Check password strength
     */
    checkPasswordStrength(password) {
        const requirements = {
            length: password.length >= 8,
            uppercase: /[A-Z]/.test(password),
            lowercase: /[a-z]/.test(password),
            number: /[0-9]/.test(password),
            special: /[^a-zA-Z0-9]/.test(password)
        };
        
        // Update requirement indicators
        Object.keys(requirements).forEach(key => {
            const el = document.querySelector(`[data-requirement="${key}"]`);
            if (el) {
                el.classList.toggle('met', requirements[key]);
            }
        });
        
        // Calculate strength
        const metCount = Object.values(requirements).filter(Boolean).length;
        const strengthEl = document.querySelector('.strength-fill');
        const strengthText = document.querySelector('.strength-text');
        
        if (!password) {
            strengthEl.className = 'strength-fill';
            strengthText.textContent = '';
            return;
        }
        
        if (metCount <= 2) {
            strengthEl.className = 'strength-fill weak';
            strengthText.textContent = 'Weak';
        } else if (metCount === 3) {
            strengthEl.className = 'strength-fill fair';
            strengthText.textContent = 'Fair';
        } else if (metCount === 4) {
            strengthEl.className = 'strength-fill good';
            strengthText.textContent = 'Good';
        } else {
            strengthEl.className = 'strength-fill strong';
            strengthText.textContent = 'Strong';
        }
    }

    /**
     * Setup input validation
     */
    setupInputValidation() {
        // Username validation
        const usernameInput = document.getElementById('reg_username');
        if (usernameInput) {
            usernameInput.addEventListener('input', (e) => {
                e.target.value = e.target.value.replace(/[^a-zA-Z0-9_]/g, '');
            });
        }
    }

    /**
     * Show message
     */
    showMessage(element, message, type) {
        element.textContent = message;
        element.className = `form-message show ${type}`;
    }

    /**
     * Hide message
     */
    hideMessage(element) {
        element.classList.remove('show');
    }

    /**
     * Format date
     */
    formatDate(dateString) {
        if (!dateString) return 'Never';
        const date = new Date(dateString);
        const now = new Date();
        const diff = now - date;
        const minutes = Math.floor(diff / 60000);
        const hours = Math.floor(diff / 3600000);
        const days = Math.floor(diff / 86400000);
        
        if (minutes < 1) return 'Just now';
        if (minutes < 60) return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
        if (hours < 24) return `${hours} hour${hours > 1 ? 's' : ''} ago`;
        if (days < 7) return `${days} day${days > 1 ? 's' : ''} ago`;
        
        return date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    /**
     * Format event type
     */
    formatEventType(type) {
        const types = {
            'registration': 'New Registration',
            'login': 'Successful Login',
            'login_failed': 'Failed Login Attempt',
            'logout': 'Logged Out'
        };
        return types[type] || type;
    }
}

// Initialize app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new AuthApp();
});
