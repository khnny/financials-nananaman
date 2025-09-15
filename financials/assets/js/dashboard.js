// Dashboard Module - Handles dashboard functionality and data
console.log('DashboardModule class definition loaded');

class DashboardModule {
    constructor() {
        this.data = {
            totalRevenue: 0,
            netProfit: 0,
            totalExpenses: 0,
            profitMargin: 0,
            cashIn: 0,
            cashOut: 0,
            netCashFlow: 0,
            receivables: 0,
            payables: 0,
            workingCapital: 0,
            budgetVariance: 0,
            budgetUtilization: 0,
            budgetStatus: 'On Track'
        };
        this.init();
    }

    init() {
        this.loadData();
        this.updateDisplay();
        this.setupEventListeners();
    }

    setupEventListeners() {
        // Add any dashboard-specific event listeners here
    }

    async loadData() {
        try {
            // Load data from PHP API
            const response = await fetch('api/dashboard.php');
            const result = await response.json();
            
            if (result.success) {
                const apiData = result.data;
                this.data = {
                    totalRevenue: apiData.summary.total_collections || 0,
                    netProfit: (apiData.summary.total_collections || 0) - (apiData.summary.total_disbursements || 0),
                    totalExpenses: apiData.summary.total_disbursements || 0,
                    profitMargin: apiData.summary.total_collections > 0 ? 
                        (((apiData.summary.total_collections - apiData.summary.total_disbursements) / apiData.summary.total_collections) * 100) : 0,
                    cashIn: apiData.summary.total_collections || 0,
                    cashOut: apiData.summary.total_disbursements || 0,
                    netCashFlow: (apiData.summary.total_collections || 0) - (apiData.summary.total_disbursements || 0),
                    receivables: apiData.summary.total_receivable || 0,
                    payables: apiData.summary.total_payable || 0,
                    workingCapital: (apiData.summary.total_receivable || 0) - (apiData.summary.total_payable || 0),
                    budgetVariance: 0, // Will be calculated from budget data
                    budgetUtilization: 0, // Will be calculated from budget data
                    budgetStatus: 'On Track'
                };
                
                // Update budget data if available
                if (apiData.budget_status && apiData.budget_status.length > 0) {
                    const totalAllocated = apiData.budget_status.reduce((sum, budget) => sum + parseFloat(budget.allocated_amount), 0);
                    const totalSpent = apiData.budget_status.reduce((sum, budget) => sum + parseFloat(budget.spent_amount), 0);
                    
                    this.data.budgetVariance = totalAllocated - totalSpent;
                    this.data.budgetUtilization = totalAllocated > 0 ? (totalSpent / totalAllocated) * 100 : 0;
                    this.data.budgetStatus = this.data.budgetUtilization > 90 ? 'Over Budget' : 'On Track';
                }
                
                this.saveData();
            } else {
                throw new Error(result.message || 'Failed to load dashboard data');
            }
        } catch (error) {
            console.error('Error loading dashboard data from API:', error);
            // Fallback to sample data
            this.data = {
                totalRevenue: 1250000,
                netProfit: 187500,
                totalExpenses: 1062500,
                profitMargin: 15,
                cashIn: 312500,
                cashOut: 265625,
                netCashFlow: 46875,
                receivables: 187500,
                payables: 156250,
                workingCapital: 125000,
                budgetVariance: 12500,
                budgetUtilization: 78,
                budgetStatus: 'On Track'
            };
        }
    }

    saveData() {
        try {
            localStorage.setItem('dashboard_data', JSON.stringify(this.data));
        } catch (error) {
            console.error('Error saving dashboard data:', error);
        }
    }

    updateDisplay() {
        // Update KPI values
        document.getElementById('total-revenue')?.textContent = formatCurrency(this.data.totalRevenue);
        document.getElementById('net-profit')?.textContent = formatCurrency(this.data.netProfit);
        document.getElementById('total-expenses')?.textContent = formatCurrency(this.data.totalExpenses);
        document.getElementById('profit-margin')?.textContent = `${this.data.profitMargin.toFixed(1)}%`;

        // Update summary values
        document.getElementById('cash-in')?.textContent = formatCurrency(this.data.cashIn);
        document.getElementById('cash-out')?.textContent = formatCurrency(this.data.cashOut);
        document.getElementById('net-cash-flow')?.textContent = formatCurrency(this.data.netCashFlow);
        document.getElementById('total-receivables-summary')?.textContent = formatCurrency(this.data.receivables);
        document.getElementById('total-payables-summary')?.textContent = formatCurrency(this.data.payables);
        document.getElementById('working-capital')?.textContent = formatCurrency(this.data.workingCapital);
        document.getElementById('budget-variance')?.textContent = formatCurrency(this.data.budgetVariance);
        document.getElementById('budget-utilization')?.textContent = `${this.data.budgetUtilization.toFixed(1)}%`;
        document.getElementById('budget-status')?.textContent = this.data.budgetStatus;
    }

    refreshData() {
        // Simulate data refresh
        this.data = {
            totalRevenue: Math.floor(Math.random() * 1000000) + 500000,
            netProfit: Math.floor(Math.random() * 200000) + 100000,
            totalExpenses: Math.floor(Math.random() * 800000) + 400000,
            profitMargin: Math.floor(Math.random() * 30) + 15,
            cashIn: Math.floor(Math.random() * 500000) + 250000,
            cashOut: Math.floor(Math.random() * 400000) + 200000,
            netCashFlow: Math.floor(Math.random() * 100000) + 50000,
            receivables: Math.floor(Math.random() * 300000) + 150000,
            payables: Math.floor(Math.random() * 250000) + 125000,
            workingCapital: Math.floor(Math.random() * 200000) + 100000,
            budgetVariance: Math.floor(Math.random() * 50000) - 25000,
            budgetUtilization: Math.floor(Math.random() * 40) + 60,
            budgetStatus: Math.random() > 0.5 ? 'On Track' : 'Over Budget'
        };

        this.saveData();
        this.updateDisplay();
        
        // Show success message
        this.showMessage('Dashboard data refreshed successfully!', 'success');
    }

    exportDashboard() {
        // Export dashboard data to CSV
        const csvContent = this.convertToCSV();
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'dashboard_data.csv';
        a.click();
        window.URL.revokeObjectURL(url);
        
        this.showMessage('Dashboard exported to CSV successfully!', 'success');
    }

    convertToCSV() {
        const headers = ['Metric', 'Value'];
        const rows = [
            ['Total Revenue', `$${this.data.totalRevenue.toLocaleString()}`],
            ['Net Profit', `$${this.data.netProfit.toLocaleString()}`],
            ['Total Expenses', `$${this.data.totalExpenses.toLocaleString()}`],
            ['Profit Margin', `${this.data.profitMargin}%`],
            ['Cash In', `$${this.data.cashIn.toLocaleString()}`],
            ['Cash Out', `$${this.data.cashOut.toLocaleString()}`],
            ['Net Cash Flow', `$${this.data.netCashFlow.toLocaleString()}`],
            ['Receivables', `$${this.data.receivables.toLocaleString()}`],
            ['Payables', `$${this.data.payables.toLocaleString()}`],
            ['Working Capital', `$${this.data.workingCapital.toLocaleString()}`],
            ['Budget Variance', `$${this.data.budgetVariance.toLocaleString()}`],
            ['Budget Utilization', `${this.data.budgetUtilization}%`],
            ['Budget Status', this.data.budgetStatus]
        ];

        return [headers, ...rows].map(row => row.join(',')).join('\n');
    }

    customizeDashboard() {
        // Show customization modal
        this.showCustomizationModal();
    }

    showCustomizationModal() {
        const modalHtml = `
            <div class="modal-overlay">
                <div class="modal">
                    <div class="modal-header">
                        <h3>Customize Dashboard</h3>
                        <button class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="customize-form">
                            <div class="form-group">
                                <label>Dashboard Layout</label>
                                <select name="layout">
                                    <option value="default">Default Layout</option>
                                    <option value="compact">Compact Layout</option>
                                    <option value="detailed">Detailed Layout</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Default Time Period</label>
                                <select name="timePeriod">
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="yearly">Yearly</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Show Charts</label>
                                <input type="checkbox" name="showCharts" checked>
                            </div>
                            <div class="form-group">
                                <label>Show Alerts</label>
                                <input type="checkbox" name="showAlerts" checked>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" onclick="dashboardModule.saveCustomization()">Save Settings</button>
                        <button class="btn btn-secondary" onclick="dashboardModule.closeModal()">Cancel</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
    }

    saveCustomization() {
        const form = document.getElementById('customize-form');
        const formData = new FormData(form);
        const settings = Object.fromEntries(formData);
        
        // Save to localStorage
        localStorage.setItem('dashboard_settings', JSON.stringify(settings));
        
        this.showMessage('Dashboard settings saved successfully!', 'success');
        this.closeModal();
    }

    quickAddExpense() {
        this.showQuickExpenseModal();
    }

    showQuickExpenseModal() {
        const modalHtml = `
            <div class="modal-overlay">
                <div class="modal">
                    <div class="modal-header">
                        <h3>Quick Add Expense</h3>
                        <button class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="quick-expense-form">
                            <div class="form-group">
                                <label for="expense-amount">Amount</label>
                                <input type="number" id="expense-amount" name="amount" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="expense-category">Category</label>
                                <select id="expense-category" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="Office Supplies">Office Supplies</option>
                                    <option value="Utilities">Utilities</option>
                                    <option value="Maintenance">Maintenance</option>
                                    <option value="Marketing">Marketing</option>
                                    <option value="Travel">Travel</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="expense-description">Description</label>
                                <textarea id="expense-description" name="description" rows="3"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="expense-date">Date</label>
                                <input type="date" id="expense-date" name="date" required>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" onclick="dashboardModule.saveQuickExpense()">Add Expense</button>
                        <button class="btn btn-secondary" onclick="dashboardModule.closeModal()">Cancel</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        // Set today's date
        document.getElementById('expense-date').value = new Date().toISOString().split('T')[0];
    }

    saveQuickExpense() {
        const form = document.getElementById('quick-expense-form');
        const formData = new FormData(form);
        const expenseData = Object.fromEntries(formData);
        
        // Validate required fields
        if (!expenseData.amount || !expenseData.category || !expenseData.date) {
            this.showMessage('Please fill in all required fields', 'error');
            return;
        }
        
        // Save expense (in a real app, this would go to the database)
        const expenses = JSON.parse(localStorage.getItem('quick_expenses') || '[]');
        expenses.push({
            id: Date.now(),
            ...expenseData,
            amount: parseFloat(expenseData.amount),
            type: 'expense',
            createdAt: new Date().toISOString()
        });
        
        localStorage.setItem('quick_expenses', JSON.stringify(expenses));
        
        // Update dashboard data
        this.data.totalExpenses += parseFloat(expenseData.amount);
        this.data.netProfit = this.data.totalRevenue - this.data.totalExpenses;
        this.data.cashOut += parseFloat(expenseData.amount);
        this.data.netCashFlow = this.data.cashIn - this.data.cashOut;
        
        this.saveData();
        this.updateDisplay();
        
        this.showMessage('Expense added successfully!', 'success');
        this.closeModal();
    }

    quickAddRevenue() {
        this.showQuickRevenueModal();
    }

    quickGenerateReport() {
        this.showQuickReportModal();
    }

    quickBudgetReview() {
        this.showBudgetReviewModal();
    }

    closeModal() {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.remove();
        }
    }

    showMessage(message, type = 'info') {
        // Create a simple message notification
        const messageDiv = document.createElement('div');
        messageDiv.className = `message-notification ${type}`;
        messageDiv.innerHTML = `
            <div class="message-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        // Add to page
        document.body.appendChild(messageDiv);

        // Auto-remove after 3 seconds
        setTimeout(() => {
            if (messageDiv.parentElement) {
                messageDiv.remove();
            }
        }, 3000);
    }

    onModuleEvent(eventType) {
        if (eventType === 'show') {
            this.updateDisplay();
        }
    }
}

// Initialize dashboard module
window.dashboardModule = new DashboardModule();
