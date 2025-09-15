// Module Loader - Dynamically loads HTML templates and manages module switching
console.log('ModuleLoader class definition loaded');

class ModuleLoader {
    constructor() {
        this.currentModule = null;
        this.loadedModules = new Map();
        this.moduleTemplates = new Map();
        this.init();
    }

    init() {
        console.log('ModuleLoader initializing...');
        this.setupEventListeners();
        console.log('Event listeners setup complete');
        this.loadModuleTemplates();
        console.log('Module templates loading initiated');
        this.showModule('dashboard'); // Default to dashboard
        console.log('Dashboard module show initiated');
    }

    setupEventListeners() {
        // Listen for navigation clicks
        document.addEventListener('click', (e) => {
            if (e.target.closest('.nav-link')) {
                e.preventDefault();
                const moduleName = e.target.closest('.nav-link').getAttribute('data-module');
                if (moduleName) {
                    this.showModule(moduleName);
                }
            }
        });

        // Listen for module tab clicks
        document.addEventListener('click', (e) => {
            if (e.target.closest('.module-tabs .tab-btn')) {
                e.preventDefault();
                const tabBtn = e.target.closest('.module-tabs .tab-btn');
                const tabName = tabBtn.getAttribute('data-tab');
                const moduleContent = tabBtn.closest('.module-content');
                
                if (tabName && moduleContent) {
                    this.switchModuleTab(moduleContent, tabName);
                }
            }
        });
    }

    async loadModuleTemplates() {
        console.log('Loading module templates...');
        const modules = [
            'dashboard',
            'disbursement', 
            'budget',
            'collection',
            'ledger',
            'accounts',
            'reports'
        ];

        for (const moduleName of modules) {
            try {
                console.log(`Attempting to load template for ${moduleName}...`);
                // Load PHP file
                const response = await fetch(`templates/${moduleName}.php`);
                
                if (response.ok) {
                    const html = await response.text();
                    this.moduleTemplates.set(moduleName, html);
                    console.log(`Successfully loaded template for ${moduleName}`);
                } else {
                    console.error(`Failed to load template for ${moduleName}: ${response.status}`);
                }
            } catch (error) {
                console.error(`Error loading template for ${moduleName}:`, error);
            }
        }
        console.log('Finished loading module templates');
    }

    async showModule(moduleName) {
        console.log(`Showing module: ${moduleName}`);
        try {
            // Update navigation
            this.updateNavigation(moduleName);
            console.log('Navigation updated');
            
            // Update breadcrumb
            this.updateBreadcrumb(moduleName);
            console.log('Breadcrumb updated');
            
            // Load module content
            await this.loadModuleContent(moduleName);
            console.log('Module content loaded');
            
            // Initialize module if not already loaded
            if (!this.loadedModules.has(moduleName)) {
                this.initializeModule(moduleName);
                console.log('Module initialized');
            }
            
            // Show module
            this.displayModule(moduleName);
            console.log('Module displayed');
            
            // Update current module
            this.currentModule = moduleName;
            
            // Trigger module-specific events
            this.triggerModuleEvents(moduleName, 'show');
            
        } catch (error) {
            console.error(`Error showing module ${moduleName}:`, error);
            this.showError(`Failed to load module: ${moduleName}`);
        }
    }

    async loadModuleContent(moduleName) {
        const mainContent = document.getElementById('main-content');
        if (!mainContent) return;

        // Check if template is already loaded
        if (!this.moduleTemplates.has(moduleName)) {
            // Try to load template if not available
            await this.loadModuleTemplates();
        }

        const template = this.moduleTemplates.get(moduleName);
        if (template) {
            // Extract the main content from the template
            const parser = new DOMParser();
            const doc = parser.parseFromString(template, 'text/html');
            const moduleContent = doc.querySelector('.module-content');
            
            if (moduleContent) {
                // Clear existing content
                mainContent.innerHTML = '';
                const clonedContent = moduleContent.cloneNode(true);
                mainContent.appendChild(clonedContent);
                
                // Debug: Check if content was added
                console.log('Content injected:', mainContent.innerHTML.substring(0, 200) + '...');
                console.log('Module content element:', clonedContent);
                console.log('Main content children:', mainContent.children.length);
            }
        } else {
            // Fallback content
            mainContent.innerHTML = `
                <div class="module-content">
                    <div class="module-header">
                        <h2>${this.getModuleDisplayName(moduleName)}</h2>
                    </div>
                    <div class="loading-content">
                        <p>Loading ${this.getModuleDisplayName(moduleName)}...</p>
                    </div>
                </div>
            `;
        }
    }

    initializeModule(moduleName) {
        // Initialize module-specific functionality
        switch (moduleName) {
            case 'dashboard':
                if (window.dashboardModule) {
                    window.dashboardModule.init();
                }
                break;
            case 'disbursement':
                if (window.disbursementModule) {
                    window.disbursementModule.init();
                }
                break;
            case 'budget':
                if (window.budgetModule) {
                    window.budgetModule.init();
                }
                break;
            case 'collection':
                if (window.collectionModule) {
                    window.collectionModule.init();
                }
                break;
            case 'ledger':
                if (window.ledgerModule) {
                    window.ledgerModule.init();
                }
                break;
            case 'accounts':
                if (window.accountsModule) {
                    window.accountsModule.init();
                }
                break;
            case 'reports':
                if (window.reportsModule) {
                    window.reportsModule.init();
                }
                break;
        }

        this.loadedModules.set(moduleName, true);
    }

    displayModule(moduleName) {
        // The content is already loaded in the main-content div
        // Just update the URL without page reload
        const url = new URL(window.location);
        url.searchParams.set('module', moduleName);
        window.history.pushState({ module: moduleName }, '', url);
    }

    updateNavigation(moduleName) {
        // Remove active class from all navigation items
        const navItems = document.querySelectorAll('.nav-link');
        navItems.forEach(item => {
            item.classList.remove('active');
        });

        // Add active class to current module
        const currentNavItem = document.querySelector(`[data-module="${moduleName}"]`);
        if (currentNavItem) {
            currentNavItem.classList.add('active');
        }
    }

    updateBreadcrumb(moduleName) {
        const breadcrumb = document.getElementById('breadcrumb');
        if (breadcrumb) {
            breadcrumb.textContent = this.getModuleDisplayName(moduleName);
        }
    }

    getModuleDisplayName(moduleName) {
        const names = {
            'dashboard': 'Dashboard',
            'disbursement': 'Disbursement Management',
            'budget': 'Budget Management',
            'collection': 'Collection Management',
            'ledger': 'General Ledger',
            'accounts': 'Accounts Payable/Receivable',
            'reports': 'Financial Reports'
        };
        return names[moduleName] || moduleName;
    }

    switchModuleTab(moduleContent, tabName) {
        // Remove active class from all tab buttons
        const tabBtns = moduleContent.querySelectorAll('.tab-btn');
        tabBtns.forEach(btn => {
            btn.classList.remove('active');
        });

        // Add active class to clicked tab
        const activeTabBtn = moduleContent.querySelector(`[data-tab="${tabName}"]`);
        if (activeTabBtn) {
            activeTabBtn.classList.add('active');
        }

        // Hide all tab content
        const tabContents = moduleContent.querySelectorAll('.tab-content');
        tabContents.forEach(content => {
            content.classList.remove('active');
        });

        // Show selected tab content
        const activeTabContent = moduleContent.querySelector(`#${tabName}-content`);
        if (activeTabContent) {
            activeTabContent.classList.add('active');
        }
    }

    triggerModuleEvents(moduleName, eventType) {
        // Trigger custom events for module lifecycle
        const event = new CustomEvent('moduleEvent', {
            detail: {
                module: moduleName,
                type: eventType,
                timestamp: new Date()
            }
        });
        document.dispatchEvent(event);

        // Call module-specific event handlers
        const moduleInstance = window[`${moduleName}Module`];
        if (moduleInstance && typeof moduleInstance.onModuleEvent === 'function') {
            moduleInstance.onModuleEvent(eventType);
        }
    }

    showError(message) {
        // Create error notification
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-notification';
        errorDiv.innerHTML = `
            <div class="error-content">
                <i class="fas fa-exclamation-triangle"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        // Add to page
        document.body.appendChild(errorDiv);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (errorDiv.parentElement) {
                errorDiv.remove();
            }
        }, 5000);
    }

    // Module state management
    saveModuleState(moduleName, state) {
        try {
            const key = `module_state_${moduleName}`;
            localStorage.setItem(key, JSON.stringify({
                ...state,
                timestamp: new Date().toISOString()
            }));
        } catch (error) {
            console.error(`Error saving state for ${moduleName}:`, error);
        }
    }

    loadModuleState(moduleName) {
        try {
            const key = `module_state_${moduleName}`;
            const saved = localStorage.getItem(key);
            if (saved) {
                return JSON.parse(saved);
            }
        } catch (error) {
            console.error(`Error loading state for ${moduleName}:`, error);
        }
        return null;
    }

    // Module data management
    async loadModuleData(moduleName) {
        try {
            // Check if module has data loading method
            const moduleInstance = window[`${moduleName}Module`];
            if (moduleInstance && typeof moduleInstance.loadData === 'function') {
                await moduleInstance.loadData();
            }

            // Load from localStorage as fallback
            const savedData = localStorage.getItem(`module_data_${moduleName}`);
            if (savedData) {
                const data = JSON.parse(savedData);
                if (moduleInstance && typeof moduleInstance.setData === 'function') {
                    moduleInstance.setData(data);
                }
            }
        } catch (error) {
            console.error(`Error loading data for ${moduleName}:`, error);
        }
    }

    saveModuleData(moduleName, data) {
        try {
            localStorage.setItem(`module_data_${moduleName}`, JSON.stringify({
                data,
                timestamp: new Date().toISOString()
            }));
        } catch (error) {
            console.error(`Error saving data for ${moduleName}:`, error);
        }
    }

    // Module communication
    sendMessageToModule(moduleName, message) {
        const moduleInstance = window[`${moduleName}Module`];
        if (moduleInstance && typeof moduleInstance.receiveMessage === 'function') {
            moduleInstance.receiveMessage(message);
        }
    }

    broadcastMessage(message) {
        // Send message to all modules
        const modules = ['dashboard', 'disbursement', 'budget', 'collection', 'ledger', 'accounts', 'reports'];
        modules.forEach(moduleName => {
            this.sendMessageToModule(moduleName, message);
        });
    }

    // Utility methods
    getCurrentModule() {
        return this.currentModule;
    }

    isModuleLoaded(moduleName) {
        return this.loadedModules.has(moduleName);
    }

    getModuleTemplate(moduleName) {
        return this.moduleTemplates.get(moduleName);
    }

    // Cleanup
    cleanup() {
        // Save state for current module
        if (this.currentModule) {
            const moduleInstance = window[`${this.currentModule}Module`];
            if (moduleInstance && typeof moduleInstance.getState === 'function') {
                const state = moduleInstance.getState();
                this.saveModuleState(this.currentModule, state);
            }
        }

        // Clear loaded modules
        this.loadedModules.clear();
        this.moduleTemplates.clear();
    }
}

// Initialize the module loader
console.log('About to create moduleLoader instance...');
const moduleLoader = new ModuleLoader();
console.log('moduleLoader instance created:', moduleLoader);

// Handle browser back/forward buttons
window.addEventListener('popstate', (event) => {
    if (event.state && event.state.module) {
        moduleLoader.showModule(event.state.module);
    }
});

// Handle page unload
window.addEventListener('beforeunload', () => {
    moduleLoader.cleanup();
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ModuleLoader;
} else {
    window.ModuleLoader = ModuleLoader;
    window.moduleLoader = moduleLoader;
}
