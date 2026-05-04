class App {
    constructor() {
        this.appContainer = document.getElementById('app');
        this.sidebar = document.getElementById('sidebar');
        this.viewContainer = document.getElementById('dynamic-view');
        this.pageTitle = document.getElementById('page-title');
        this.userNameEl = document.getElementById('user-name');
        this.logoutBtn = document.getElementById('logout-btn');
        
        this.currentRoute = '';
        this.isAuthenticated = !!localStorage.getItem('token');

        this.init();
    }

    init() {
        // Handle routing
        window.addEventListener('hashchange', () => this.handleRoute());
        
        // Handle navigation clicks
        document.querySelectorAll('.nav-item').forEach(link => {
            link.addEventListener('click', (e) => {
                const route = e.currentTarget.getAttribute('data-route');
                if (route) {
                    window.location.hash = route;
                }
            });
        });

        // Logout
        if (this.logoutBtn) {
            this.logoutBtn.addEventListener('click', () => {
                localStorage.removeItem('token');
                localStorage.removeItem('user');
                this.isAuthenticated = false;
                window.location.hash = 'login';
                this.updateAuthUI();
            });
        }

        // Initialize first route
        if (!window.location.hash) {
            window.location.hash = this.isAuthenticated ? 'dashboard' : 'login';
        } else {
            this.handleRoute();
        }
    }

    /* Notification System */
    showNotification(message, type = 'success') {
        const notif = document.createElement('div');
        notif.className = `notification ${type}`;
        notif.innerHTML = `
            <i class="fa-solid ${type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'}"></i>
            <span>${message}</span>
        `;
        document.body.appendChild(notif);
        
        // Trigger reflow for animation
        void notif.offsetWidth;
        notif.classList.add('show');

        setTimeout(() => {
            notif.classList.remove('show');
            setTimeout(() => notif.remove(), 400);
        }, 3000);
    }

    /* Route Handler */
    async handleRoute() {
        let hash = window.location.hash.substring(1) || 'dashboard';
        
        // Check Auth
        this.isAuthenticated = !!localStorage.getItem('token');
        const isAuthRoute = ['login', 'register'].includes(hash);

        if (!this.isAuthenticated && !isAuthRoute) {
            window.location.hash = 'login';
            return;
        }

        if (this.isAuthenticated && isAuthRoute) {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            window.location.hash = user.role === 'admin' ? 'dashboard' : 'user-dashboard';
            return;
        }

        // Default routing for base URL
        if (hash === 'dashboard') {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            if (user.role !== 'admin' && user.role) {
                window.location.hash = 'user-dashboard';
                return;
            }
        }

        this.currentRoute = hash;
        this.updateAuthUI();
        this.updateActiveNav();
        
        // Display loader
        this.viewContainer.innerHTML = '<div class="loader-container" style="padding: 100px; text-align: center;"><div class="loader"></div></div>';

        try {
            // Fetch view template
            const response = await fetch(`./views/${hash}.html`);
            if (!response.ok) throw new Error('View not found');
            const html = await response.text();
            
            this.viewContainer.innerHTML = html;

            // Extract and execute scripts manually
            const scripts = this.viewContainer.querySelectorAll('script');
            scripts.forEach(oldScript => {
                const newScript = document.createElement('script');
                Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                oldScript.parentNode.replaceChild(newScript, oldScript);
            });

            // Wait for next tick to ensure DOM is ready
            setTimeout(() => {
                const initFunctionName = `init${hash.charAt(0).toUpperCase() + hash.slice(1).replace(/-([a-z])/g, g => g[1].toUpperCase())}View`;
                if (typeof window[initFunctionName] === 'function') {
                    window[initFunctionName](this);
                }
            }, 50);

            // Update title
            const titles = {
                'dashboard': 'Dashboard',
                'donors': 'Donors Management',
                'patients': 'Patients Management',
                'inventory': 'Blood Inventory',
                'donations': 'Donations Log',
                'transfusions': 'Transfusions Record',
                'blood-requests': 'Blood Requests Management',
                'user-requests': 'Request History',
                'user-request': 'Blood Center'
            };
            if (this.pageTitle) {
                this.pageTitle.textContent = titles[hash] || 'Blood Bank System';
            }

        } catch (error) {
            console.error('Routing Error:', error);
            this.viewContainer.innerHTML = `
                <div class="card" style="text-align: center; color: var(--danger);">
                    <h2><i class="fa-solid fa-triangle-exclamation"></i> Error Loading View</h2>
                    <p>Could not load ${hash} view. Please try again.</p>
                </div>
            `;
        }
    }

    updateAuthUI() {
        if (this.isAuthenticated) {
            this.sidebar?.classList.remove('hidden');
            document.querySelector('.topbar')?.classList.remove('hidden');
            
            // Set User Name and RBAC
            try {
                const user = JSON.parse(localStorage.getItem('user') || '{}');
                if (user && (user.username || user.name) && this.userNameEl) {
                    this.userNameEl.textContent = user.username || user.name;
                }

                // RBAC Sidebar Toggle
                const navAdmin = document.getElementById('nav-admin');
                const navUser = document.getElementById('nav-user');
                if (user && user.role === 'admin') {
                    navAdmin?.classList.remove('hidden');
                    navUser?.classList.add('hidden');
                } else {
                    navAdmin?.classList.add('hidden');
                    navUser?.classList.remove('hidden');
                }
            } catch (e) {
                console.error(e);
            }
        } else {
            this.sidebar?.classList.add('hidden');
            document.querySelector('.topbar')?.classList.add('hidden');
        }
    }

    updateActiveNav() {
        document.querySelectorAll('.nav-item').forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('data-route') === this.currentRoute) {
                link.classList.add('active');
            }
        });
    }
}

// Global Modal helper
window.openModal = function(modalId) {
    const modal = document.getElementById(modalId);
    if(modal) modal.classList.add('active');
};

window.closeModal = function(modalId) {
    const modal = document.getElementById(modalId);
    if(modal) modal.classList.remove('active');
};

// Initialize App
document.addEventListener('DOMContentLoaded', () => {
    window.appInstance = new App();
});
