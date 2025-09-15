// Reports Module - Handles financial reports generation and management
console.log('ReportsModule class definition loaded');

class ReportsModule {
    constructor() {
        this.reports = [];
        this.templates = [];
        this.categories = {
            financial: { name: 'Financial Statements', count: 0 },
            operational: { name: 'Operational Reports', count: 0 },
            compliance: { name: 'Compliance Reports', count: 0 },
            analytical: { name: 'Analytical Reports', count: 0 }
        };
        this.init();
    }

    init() {
        this.loadData();
        this.setupEventListeners();
        this.updateDisplay();
    }

    setupEventListeners() {
        // Add event listeners for reports functionality
        document.addEventListener('click', (e) => {
            if (e.target.closest('.category-card')) {
                const category = e.target.closest('.category-card').getAttribute('onclick');
                if (category) {
                    const categoryName = category.match(/'([^']+)'/)[1];
                    this.showCategoryReports(categoryName);
                }
            }
        });
    }

    loadData() {
        // Load data from localStorage or API
        const savedReports = localStorage.getItem('reports_data');
        if (savedReports) {
            try {
                this.reports = JSON.parse(savedReports);
            } catch (error) {
                console.error('Error loading reports data:', error);
            }
        } else {
            // Load sample data for first time
            this.reports = [
                {
                    id: 1,
                    name: 'Monthly Income Statement',
                    category: 'financial',
                    lastGenerated: '2024-01-15',
                    status: 'generated',
                    format: 'PDF',
                    description: 'Monthly income statement for January 2024'
                },
                {
                    id: 2,
                    name: 'Q4 Budget Analysis',
                    category: 'operational',
                    lastGenerated: '2024-01-10',
                    status: 'generated',
                    format: 'Excel',
                    description: 'Fourth quarter budget performance analysis'
                }
            ];
        }

        // Update category counts
        this.updateCategoryCounts();
    }

    saveData() {
        try {
            localStorage.setItem('reports_data', JSON.stringify(this.reports));
        } catch (error) {
            console.error('Error saving reports data:', error);
        }
    }

    updateCategoryCounts() {
        // Count reports by category
        Object.keys(this.categories).forEach(category => {
            this.categories[category].count = this.reports.filter(report => 
                report.category === category
            ).length;
        });
    }

    updateDisplay() {
        // Update category counts
        Object.keys(this.categories).forEach(category => {
            const countElement = document.getElementById(`${category}-count`);
            if (countElement) {
                countElement.textContent = `${this.categories[category].count} reports`;
            }
        });

        // Update reports table
        this.updateReportsTable();
    }

    updateReportsTable() {
        const tableBody = document.querySelector('#reports-table-body');
        if (!tableBody) return;

        tableBody.innerHTML = '';

        this.reports.forEach(report => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${report.name}</td>
                <td>${this.categories[report.category]?.name || report.category}</td>
                <td>${this.formatDate(report.lastGenerated)}</td>
                <td><span class="report-status ${report.status}">${report.status}</span></td>
                <td>${report.format}</td>
                <td>
                    <div class="quick-actions">
                        <button class="action-btn approve" onclick="reportsModule.viewReport(${report.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="action-btn paid" onclick="reportsModule.downloadReport(${report.id})">
                            <i class="fas fa-download"></i>
                        </button>
                        <button class="action-btn duplicate" onclick="reportsModule.duplicateReport(${report.id})">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </td>
            `;
            tableBody.appendChild(row);
        });
    }

    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString();
    }

    // Report Generation Methods
    generateReport() {
        this.showGenerateReportModal();
    }

    showGenerateReportModal() {
        const modalHtml = `
            <div class="modal-overlay">
                <div class="modal large-modal">
                    <div class="modal-header">
                        <h3>Generate Report</h3>
                        <button class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="generate-report-form">
                            <div class="form-group">
                                <label for="report-type">Report Type</label>
                                <select id="report-type" name="type" required>
                                    <option value="">Select Report Type</option>
                                    <option value="income-statement">Income Statement</option>
                                    <option value="balance-sheet">Balance Sheet</option>
                                    <option value="cash-flow">Cash Flow Statement</option>
                                    <option value="budget-variance">Budget Variance Report</option>
                                    <option value="aging-report">Aging Report</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="report-start-date">Start Date</label>
                                    <input type="date" id="report-start-date" name="startDate" required>
                                </div>
                                <div class="form-group">
                                    <label for="report-end-date">End Date</label>
                                    <input type="date" id="report-end-date" name="endDate" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="report-format">Output Format</label>
                                <select id="report-format" name="format" required>
                                    <option value="pdf">PDF</option>
                                    <option value="excel">Excel</option>
                                    <option value="csv">CSV</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" onclick="reportsModule.processReportGeneration()">Generate Report</button>
                        <button class="btn btn-secondary" onclick="reportsModule.closeModal()">Cancel</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        // Set default date range (current month)
        const today = new Date();
        const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        
        document.getElementById('report-start-date').value = firstDay.toISOString().split('T')[0];
        document.getElementById('report-end-date').value = lastDay.toISOString().split('T')[0];
    }

    processReportGeneration() {
        const form = document.getElementById('generate-report-form');
        const formData = new FormData(form);
        const reportData = Object.fromEntries(formData);
        
        // Validate required fields
        if (!reportData.type || !reportData.startDate || !reportData.endDate || !reportData.format) {
            this.showMessage('Please fill in all required fields', 'error');
            return;
        }
        
        // Simulate report generation
        this.showMessage('Generating report...', 'info');
        
        setTimeout(() => {
            this.showMessage('Report generated successfully!', 'success');
            this.closeModal();
        }, 2000);
    }

    closeModal() {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.remove();
        }
    }

    scheduleReport() {
        this.showMessage('Report scheduling feature coming soon!', 'info');
    }

    manageTemplates() {
        this.showMessage('Template management feature coming soon!', 'info');
    }

    // Category Methods
    showCategoryReports(category) {
        this.showMessage(`Showing ${this.categories[category]?.name || category} reports...`, 'info');
    }

    // Quick Report Methods
    quickIncomeStatement() {
        this.showMessage('Generating Income Statement...', 'info');
    }

    quickBalanceSheet() {
        this.showMessage('Generating Balance Sheet...', 'info');
    }

    quickCashFlow() {
        this.showMessage('Generating Cash Flow Statement...', 'info');
    }

    quickTrialBalance() {
        this.showMessage('Generating Trial Balance...', 'info');
    }

    quickAgingReport() {
        this.showMessage('Generating Aging Report...', 'info');
    }

    quickBudgetReport() {
        this.showMessage('Generating Budget Report...', 'info');
    }

    // Report Management Methods
    viewReport(reportId) {
        const report = this.reports.find(r => r.id === reportId);
        if (report) {
            this.showMessage(`Viewing report: ${report.name}`, 'info');
        }
    }

    downloadReport(reportId) {
        const report = this.reports.find(r => r.id === reportId);
        if (report) {
            this.showMessage(`Downloading ${report.name} as ${report.format}`, 'success');
        }
    }

    duplicateReport(reportId) {
        const report = this.reports.find(r => r.id === reportId);
        if (report) {
            const newReport = {
                ...report,
                id: Date.now(),
                name: `${report.name} (Copy)`,
                status: 'draft',
                lastGenerated: new Date().toISOString().split('T')[0]
            };
            this.reports.push(newReport);
            this.saveData();
            this.updateCategoryCounts();
            this.updateDisplay();
            this.showMessage(`Report "${report.name}" duplicated successfully!`, 'success');
        }
    }

    // Utility Methods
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

// Initialize reports module
const reportsModule = new ReportsModule();
