// Budget Management Module
class BudgetModule {
    constructor() {
        this.budgets = [];
        this.currentPage = 1;
        this.totalPages = 1;
        this.init();
    }

    init() {
        this.loadBudgets();
        this.setupEventListeners();
    }

    setupEventListeners() {
        // Add budget form submission
        document.addEventListener('click', (e) => {
            if (e.target.matches('#add-budget-btn')) {
                this.showAddBudgetForm();
            }
            
            if (e.target.matches('#save-budget-btn')) {
                this.saveBudget();
            }
            
            if (e.target.matches('#cancel-budget-btn')) {
                this.hideAddBudgetForm();
            }
            
            if (e.target.matches('.edit-budget-btn')) {
                const id = e.target.dataset.id;
                this.editBudget(id);
            }
            
            if (e.target.matches('.delete-budget-btn')) {
                const id = e.target.dataset.id;
                this.deleteBudget(id);
            }
            
            if (e.target.matches('.page-link')) {
                const page = parseInt(e.target.dataset.page);
                this.loadBudgets(page);
            }
        });
    }

    async loadBudgets(page = 1) {
        try {
            const response = await fetch(`api/budget.php?action=list&page=${page}&limit=10`);
            const result = await response.json();
            
            if (result.success) {
                this.budgets = result.data;
                this.currentPage = result.pagination.page;
                this.totalPages = result.pagination.pages;
                this.renderBudgets();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to load budgets: ' + error.message);
        }
    }

    renderBudgets() {
        const container = document.getElementById('budget-content');
        if (!container) return;

        const html = `
            <div class="module-header">
                <h2><i class="fas fa-wallet"></i> Budget Management</h2>
                <button id="add-budget-btn" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Budget
                </button>
            </div>

            <div class="budget-list">
                ${this.budgets.map(budget => `
                    <div class="budget-card">
                        <div class="budget-header">
                            <h3>${budget.budget_name}</h3>
                            <span class="status-badge ${this.getStatusClass(budget.status)}">${budget.status}</span>
                        </div>
                        <div class="budget-details">
                            <div class="budget-item">
                                <label>Category:</label>
                                <span>${budget.category}</span>
                            </div>
                            <div class="budget-item">
                                <label>Allocated:</label>
                                <span class="amount">₱${this.formatNumber(budget.allocated_amount)}</span>
                            </div>
                            <div class="budget-item">
                                <label>Spent:</label>
                                <span class="amount spent">₱${this.formatNumber(budget.spent_amount)}</span>
                            </div>
                            <div class="budget-item">
                                <label>Remaining:</label>
                                <span class="amount remaining">₱${this.formatNumber(budget.allocated_amount - budget.spent_amount)}</span>
                            </div>
                            <div class="budget-item">
                                <label>Period:</label>
                                <span>${budget.period_start} to ${budget.period_end}</span>
                            </div>
                        </div>
                        <div class="budget-actions">
                            <button class="btn btn-sm btn-outline edit-budget-btn" data-id="${budget.id}">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger delete-budget-btn" data-id="${budget.id}">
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

    showAddBudgetForm() {
        const container = document.getElementById('budget-content');
        const formHtml = `
            <div class="modal-overlay">
                <div class="modal">
                    <div class="modal-header">
                        <h3>Add New Budget</h3>
                        <button id="cancel-budget-btn" class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="budget-form">
                            <div class="form-group">
                                <label for="budget_name">Budget Name</label>
                                <input type="text" id="budget_name" name="budget_name" required>
                            </div>
                            <div class="form-group">
                                <label for="category">Category</label>
                                <select id="category" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="Operations">Operations</option>
                                    <option value="Marketing">Marketing</option>
                                    <option value="Administrative">Administrative</option>
                                    <option value="Capital">Capital</option>
                                    <option value="Emergency">Emergency</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="allocated_amount">Allocated Amount</label>
                                <input type="number" id="allocated_amount" name="allocated_amount" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="period_start">Period Start</label>
                                <input type="date" id="period_start" name="period_start" required>
                            </div>
                            <div class="form-group">
                                <label for="period_end">Period End</label>
                                <input type="date" id="period_end" name="period_end" required>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button id="save-budget-btn" class="btn btn-primary">Save Budget</button>
                        <button id="cancel-budget-btn" class="btn btn-secondary">Cancel</button>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', formHtml);
    }

    hideAddBudgetForm() {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.remove();
        }
    }

    async saveBudget() {
        const form = document.getElementById('budget-form');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        try {
            const response = await fetch('api/budget.php?action=create', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            
            if (result.success) {
                this.hideAddBudgetForm();
                this.loadBudgets();
                this.showSuccess('Budget created successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to save budget: ' + error.message);
        }
    }

    async editBudget(id) {
        try {
            const response = await fetch(`api/budget.php?action=get&id=${id}`);
            const result = await response.json();
            
            if (result.success) {
                this.showEditBudgetForm(result.data);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to load budget: ' + error.message);
        }
    }

    showEditBudgetForm(budget) {
        const container = document.getElementById('budget-content');
        const formHtml = `
            <div class="modal-overlay">
                <div class="modal">
                    <div class="modal-header">
                        <h3>Edit Budget</h3>
                        <button class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="edit-budget-form">
                            <div class="form-group">
                                <label for="edit-budget-name">Budget Name</label>
                                <input type="text" id="edit-budget-name" name="budget_name" value="${budget.budget_name}" required>
                            </div>
                            <div class="form-group">
                                <label for="edit-category">Category</label>
                                <select id="edit-category" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="Operations" ${budget.category === 'Operations' ? 'selected' : ''}>Operations</option>
                                    <option value="Marketing" ${budget.category === 'Marketing' ? 'selected' : ''}>Marketing</option>
                                    <option value="Administrative" ${budget.category === 'Administrative' ? 'selected' : ''}>Administrative</option>
                                    <option value="Capital" ${budget.category === 'Capital' ? 'selected' : ''}>Capital</option>
                                    <option value="Emergency" ${budget.category === 'Emergency' ? 'selected' : ''}>Emergency</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="edit-allocated-amount">Allocated Amount</label>
                                <input type="number" id="edit-allocated-amount" name="allocated_amount" value="${budget.allocated_amount}" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="edit-period-start">Period Start</label>
                                <input type="date" id="edit-period-start" name="period_start" value="${budget.period_start}" required>
                            </div>
                            <div class="form-group">
                                <label for="edit-period-end">Period End</label>
                                <input type="date" id="edit-period-end" name="period_end" value="${budget.period_end}" required>
                            </div>
                            <div class="form-group">
                                <label for="edit-status">Status</label>
                                <select id="edit-status" name="status">
                                    <option value="active" ${budget.status === 'active' ? 'selected' : ''}>Active</option>
                                    <option value="inactive" ${budget.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                                    <option value="completed" ${budget.status === 'completed' ? 'selected' : ''}>Completed</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" onclick="budgetModule.saveEditBudget(${budget.id})">Update Budget</button>
                        <button class="btn btn-secondary" onclick="budgetModule.closeModal()">Cancel</button>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', formHtml);
    }

    async saveEditBudget(id) {
        const form = document.getElementById('edit-budget-form');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        try {
            const response = await fetch(`api/budget.php?action=update&id=${id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            
            if (result.success) {
                this.closeModal();
                this.loadBudgets();
                this.showSuccess('Budget updated successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to update budget: ' + error.message);
        }
    }

    closeModal() {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.remove();
        }
    }

    async deleteBudget(id) {
        if (!confirm('Are you sure you want to delete this budget?')) {
            return;
        }

        try {
            const response = await fetch(`api/budget.php?action=delete&id=${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();
            
            if (result.success) {
                this.loadBudgets();
                this.showSuccess('Budget deleted successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to delete budget: ' + error.message);
        }
    }

    renderPagination() {
        if (this.totalPages <= 1) return '';

        let paginationHtml = '<div class="pagination">';
        
        // Previous button
        if (this.currentPage > 1) {
            paginationHtml += `<button class="page-link" data-page="${this.currentPage - 1}">Previous</button>`;
        }
        
        // Page numbers
        for (let i = 1; i <= this.totalPages; i++) {
            const activeClass = i === this.currentPage ? 'active' : '';
            paginationHtml += `<button class="page-link ${activeClass}" data-page="${i}">${i}</button>`;
        }
        
        // Next button
        if (this.currentPage < this.totalPages) {
            paginationHtml += `<button class="page-link" data-page="${this.currentPage + 1}">Next</button>`;
        }
        
        paginationHtml += '</div>';
        return paginationHtml;
    }

    getStatusClass(status) {
        const statusClasses = {
            'active': 'status-active',
            'inactive': 'status-inactive',
            'completed': 'status-completed'
        };
        return statusClasses[status] || 'status-default';
    }

    formatNumber(num) {
        return new Intl.NumberFormat('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(num);
    }

    showError(message) {
        // Show error message
        console.error(message);
        alert(message);
    }

    showSuccess(message) {
        // Show success message
        console.log(message);
        alert(message);
    }
}

// Expose budget module instance globally
window.budgetModule = new BudgetModule();
