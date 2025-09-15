// Accounts Payable/Receivable Module
class AccountsModule {
    constructor() {
        this.accountsPayable = [];
        this.accountsReceivable = [];
        this.currentTab = 'payable';
        this.currentPage = 1;
        this.totalPages = 1;
        this.init();
    }

    init() {
        this.loadAccountsPayable();
        this.loadAccountsReceivable();
        this.setupEventListeners();
    }

    setupEventListeners() {
        document.addEventListener('click', (e) => {
            if (e.target.matches('.tab-link')) {
                const tab = e.target.dataset.tab;
                this.switchTab(tab);
            }
            
            if (e.target.matches('#add-payable-btn')) {
                this.showAddPayableForm();
            }
            
            if (e.target.matches('#add-receivable-btn')) {
                this.showAddReceivableForm();
            }
            
            if (e.target.matches('#save-payable-btn')) {
                this.savePayable();
            }
            
            if (e.target.matches('#save-receivable-btn')) {
                this.saveReceivable();
            }
            
            if (e.target.matches('#cancel-payable-btn, #cancel-receivable-btn')) {
                this.hideForms();
            }
            
            if (e.target.matches('.edit-payable-btn')) {
                const id = e.target.dataset.id;
                this.editPayable(id);
            }
            
            if (e.target.matches('.edit-receivable-btn')) {
                const id = e.target.dataset.id;
                this.editReceivable(id);
            }
            
            if (e.target.matches('.delete-payable-btn')) {
                const id = e.target.dataset.id;
                this.deletePayable(id);
            }
            
            if (e.target.matches('.delete-receivable-btn')) {
                const id = e.target.dataset.id;
                this.deleteReceivable(id);
            }
            
            if (e.target.matches('.page-link')) {
                const page = parseInt(e.target.dataset.page);
                if (this.currentTab === 'payable') {
                    this.loadAccountsPayable(page);
                } else {
                    this.loadAccountsReceivable(page);
                }
            }
        });
    }

    switchTab(tab) {
        this.currentTab = tab;
        
        // Update tab buttons
        document.querySelectorAll('.tab-link').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`[data-tab="${tab}"]`).classList.add('active');
        
        // Update content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });
        document.getElementById(`${tab}-content`).classList.add('active');
        
        // Load appropriate data
        if (tab === 'payable') {
            this.loadAccountsPayable();
        } else {
            this.loadAccountsReceivable();
        }
    }

    async loadAccountsPayable(page = 1) {
        try {
            const response = await fetch(`api/accounts.php?action=list_payable&page=${page}&limit=10`);
            const result = await response.json();
            
            if (result.success) {
                this.accountsPayable = result.data;
                this.currentPage = result.pagination.page;
                this.totalPages = result.pagination.pages;
                this.renderAccountsPayable();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to load accounts payable: ' + error.message);
        }
    }

    async loadAccountsReceivable(page = 1) {
        try {
            const response = await fetch(`api/accounts.php?action=list_receivable&page=${page}&limit=10`);
            const result = await response.json();
            
            if (result.success) {
                this.accountsReceivable = result.data;
                this.currentPage = result.pagination.page;
                this.totalPages = result.pagination.pages;
                this.renderAccountsReceivable();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to load accounts receivable: ' + error.message);
        }
    }

    renderAccountsPayable() {
        const container = document.getElementById('payable-content');
        if (!container) return;

        const html = `
            <div class="module-header">
                <h2><i class="fas fa-file-invoice"></i> Accounts Payable</h2>
                <button id="add-payable-btn" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Payable
                </button>
            </div>

            <div class="accounts-list">
                ${this.accountsPayable.map(payable => `
                    <div class="account-card">
                        <div class="account-header">
                            <h3>${payable.vendor_name}</h3>
                            <span class="status-badge ${this.getStatusClass(payable.status)}">${payable.status}</span>
                        </div>
                        <div class="account-details">
                            <div class="account-item">
                                <label>Invoice Number:</label>
                                <span>${payable.invoice_number}</span>
                            </div>
                            <div class="account-item">
                                <label>Invoice Date:</label>
                                <span>${this.formatDate(payable.invoice_date)}</span>
                            </div>
                            <div class="account-item">
                                <label>Due Date:</label>
                                <span class="${this.getDueDateClass(payable.due_date)}">${this.formatDate(payable.due_date)}</span>
                            </div>
                            <div class="account-item">
                                <label>Amount:</label>
                                <span class="amount">₱${this.formatNumber(payable.amount)}</span>
                            </div>
                            <div class="account-item">
                                <label>Paid Amount:</label>
                                <span class="amount">₱${this.formatNumber(payable.paid_amount)}</span>
                            </div>
                            <div class="account-item">
                                <label>Balance:</label>
                                <span class="amount balance">₱${this.formatNumber(payable.amount - payable.paid_amount)}</span>
                            </div>
                            ${payable.description ? `
                                <div class="account-item">
                                    <label>Description:</label>
                                    <span>${payable.description}</span>
                                </div>
                            ` : ''}
                        </div>
                        <div class="account-actions">
                            <button class="btn btn-sm btn-outline edit-payable-btn" data-id="${payable.id}">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger delete-payable-btn" data-id="${payable.id}">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                `).join('')}
            </div>

            ${this.renderPagination()}
        `;

        container.innerHTML = html;
    }

    renderAccountsReceivable() {
        const container = document.getElementById('receivable-content');
        if (!container) return;

        const html = `
            <div class="module-header">
                <h2><i class="fas fa-file-invoice"></i> Accounts Receivable</h2>
                <button id="add-receivable-btn" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Receivable
                </button>
            </div>

            <div class="accounts-list">
                ${this.accountsReceivable.map(receivable => `
                    <div class="account-card">
                        <div class="account-header">
                            <h3>${receivable.customer_name}</h3>
                            <span class="status-badge ${this.getStatusClass(receivable.status)}">${receivable.status}</span>
                        </div>
                        <div class="account-details">
                            <div class="account-item">
                                <label>Invoice Number:</label>
                                <span>${receivable.invoice_number}</span>
                            </div>
                            <div class="account-item">
                                <label>Invoice Date:</label>
                                <span>${this.formatDate(receivable.invoice_date)}</span>
                            </div>
                            <div class="account-item">
                                <label>Due Date:</label>
                                <span class="${this.getDueDateClass(receivable.due_date)}">${this.formatDate(receivable.due_date)}</span>
                            </div>
                            <div class="account-item">
                                <label>Amount:</label>
                                <span class="amount">₱${this.formatNumber(receivable.amount)}</span>
                            </div>
                            <div class="account-item">
                                <label>Paid Amount:</label>
                                <span class="amount">₱${this.formatNumber(receivable.paid_amount)}</span>
                            </div>
                            <div class="account-item">
                                <label>Balance:</label>
                                <span class="amount balance">₱${this.formatNumber(receivable.amount - receivable.paid_amount)}</span>
                            </div>
                            ${receivable.description ? `
                                <div class="account-item">
                                    <label>Description:</label>
                                    <span>${receivable.description}</span>
                                </div>
                            ` : ''}
                        </div>
                        <div class="account-actions">
                            <button class="btn btn-sm btn-outline edit-receivable-btn" data-id="${receivable.id}">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger delete-receivable-btn" data-id="${receivable.id}">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                `).join('')}
            </div>

            ${this.renderPagination()}
        `;

        container.innerHTML = html;
    }

    showAddPayableForm() {
        const container = document.getElementById('payable-content');
        const formHtml = `
            <div class="modal-overlay">
                <div class="modal">
                    <div class="modal-header">
                        <h3>Add Accounts Payable</h3>
                        <button id="cancel-payable-btn" class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="payable-form">
                            <div class="form-group">
                                <label for="vendor_name">Vendor Name</label>
                                <input type="text" id="vendor_name" name="vendor_name" required>
                            </div>
                            <div class="form-group">
                                <label for="invoice_number">Invoice Number</label>
                                <input type="text" id="invoice_number" name="invoice_number" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="invoice_date">Invoice Date</label>
                                    <input type="date" id="invoice_date" name="invoice_date" required>
                                </div>
                                <div class="form-group">
                                    <label for="due_date">Due Date</label>
                                    <input type="date" id="due_date" name="due_date" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="amount">Amount</label>
                                <input type="number" id="amount" name="amount" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" rows="3"></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button id="save-payable-btn" class="btn btn-primary">Save Payable</button>
                        <button id="cancel-payable-btn" class="btn btn-secondary">Cancel</button>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', formHtml);
    }

    showAddReceivableForm() {
        const container = document.getElementById('receivable-content');
        const formHtml = `
            <div class="modal-overlay">
                <div class="modal">
                    <div class="modal-header">
                        <h3>Add Accounts Receivable</h3>
                        <button id="cancel-receivable-btn" class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="receivable-form">
                            <div class="form-group">
                                <label for="customer_name">Customer Name</label>
                                <input type="text" id="customer_name" name="customer_name" required>
                            </div>
                            <div class="form-group">
                                <label for="invoice_number">Invoice Number</label>
                                <input type="text" id="invoice_number" name="invoice_number" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="invoice_date">Invoice Date</label>
                                    <input type="date" id="invoice_date" name="invoice_date" required>
                                </div>
                                <div class="form-group">
                                    <label for="due_date">Due Date</label>
                                    <input type="date" id="due_date" name="due_date" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="amount">Amount</label>
                                <input type="number" id="amount" name="amount" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" rows="3"></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button id="save-receivable-btn" class="btn btn-primary">Save Receivable</button>
                        <button id="cancel-receivable-btn" class="btn btn-secondary">Cancel</button>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', formHtml);
    }

    hideForms() {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.remove();
        }
    }

    async savePayable() {
        const form = document.getElementById('payable-form');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        try {
            const response = await fetch('api/accounts.php?action=create_payable', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            
            if (result.success) {
                this.hideForms();
                this.loadAccountsPayable();
                this.showSuccess('Accounts payable created successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to save accounts payable: ' + error.message);
        }
    }

    async saveReceivable() {
        const form = document.getElementById('receivable-form');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        try {
            const response = await fetch('api/accounts.php?action=create_receivable', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            
            if (result.success) {
                this.hideForms();
                this.loadAccountsReceivable();
                this.showSuccess('Accounts receivable created successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to save accounts receivable: ' + error.message);
        }
    }

    async editPayable(id) {
        this.showError('Edit functionality not implemented yet');
    }

    async editReceivable(id) {
        this.showError('Edit functionality not implemented yet');
    }

    async deletePayable(id) {
        if (!confirm('Are you sure you want to delete this accounts payable record?')) {
            return;
        }

        try {
            const response = await fetch(`api/accounts.php?action=delete_payable&id=${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();
            
            if (result.success) {
                this.loadAccountsPayable();
                this.showSuccess('Accounts payable deleted successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to delete accounts payable: ' + error.message);
        }
    }

    async deleteReceivable(id) {
        if (!confirm('Are you sure you want to delete this accounts receivable record?')) {
            return;
        }

        try {
            const response = await fetch(`api/accounts.php?action=delete_receivable&id=${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();
            
            if (result.success) {
                this.loadAccountsReceivable();
                this.showSuccess('Accounts receivable deleted successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to delete accounts receivable: ' + error.message);
        }
    }

    renderPagination() {
        if (this.totalPages <= 1) return '';

        let paginationHtml = '<div class="pagination">';
        
        if (this.currentPage > 1) {
            paginationHtml += `<button class="page-link" data-page="${this.currentPage - 1}">Previous</button>`;
        }
        
        for (let i = 1; i <= this.totalPages; i++) {
            const activeClass = i === this.currentPage ? 'active' : '';
            paginationHtml += `<button class="page-link ${activeClass}" data-page="${i}">${i}</button>`;
        }
        
        if (this.currentPage < this.totalPages) {
            paginationHtml += `<button class="page-link" data-page="${this.currentPage + 1}">Next</button>`;
        }
        
        paginationHtml += '</div>';
        return paginationHtml;
    }

    getStatusClass(status) {
        const statusClasses = {
            'open': 'status-open',
            'partial': 'status-partial',
            'paid': 'status-paid',
            'overdue': 'status-overdue'
        };
        return statusClasses[status] || 'status-default';
    }

    getDueDateClass(dueDate) {
        const today = new Date();
        const due = new Date(dueDate);
        const diffTime = due - today;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        if (diffDays < 0) {
            return 'overdue';
        } else if (diffDays <= 7) {
            return 'due-soon';
        } else {
            return 'due-normal';
        }
    }

    formatNumber(num) {
        return new Intl.NumberFormat('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(num);
    }

    formatDate(dateString) {
        return new Date(dateString).toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    showError(message) {
        console.error(message);
        alert(message);
    }

    showSuccess(message) {
        console.log(message);
        alert(message);
    }
}

// Initialize accounts module when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('accounts-content')) {
        new AccountsModule();
    }
});
