// Disbursement Module - Handles payment disbursements and vendor management
class DisbursementModule {
    constructor() {
        this.payments = [];
        this.vendors = [];
        this.categories = [
            'Vendor Payment',
            'Employee Payment', 
            'Supplier Payment',
            'Utility Payment',
            'Maintenance',
            'Marketing',
            'Office Supplies',
            'Other'
        ];
        this.statuses = ['Pending', 'Approved', 'Paid', 'Cancelled', 'Overdue'];
        this.init();
    }

    init() {
        this.loadData();
        this.setupEventListeners();
        this.updateDisplay();
    }

    setupEventListeners() {
        // Add event listeners for disbursement functionality
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-action="new-payment"]')) {
                this.showNewPaymentModal();
            }
            if (e.target.matches('[data-action="export-csv"]')) {
                this.exportToCSV();
            }
            if (e.target.matches('[data-action="export-json"]')) {
                this.exportToJSON();
            }
        });
    }

    loadData() {
        // Load data from localStorage
        const savedPayments = localStorage.getItem('disbursement_payments');
        const savedVendors = localStorage.getItem('disbursement_vendors');
        
        if (savedPayments) {
            try {
                this.payments = JSON.parse(savedPayments);
            } catch (error) {
                console.error('Error loading payments:', error);
            }
        } else {
            // Load sample data
            this.payments = [
                {
                    id: 1,
                    vendor: 'ABC Supplies',
                    amount: 2500.00,
                    category: 'Office Supplies',
                    dueDate: '2024-01-15',
                    status: 'Paid',
                    description: 'Monthly office supplies and stationery',
                    paymentDate: '2024-01-10',
                    reference: 'INV-001-2024'
                },
                {
                    id: 2,
                    vendor: 'XYZ Maintenance',
                    amount: 1800.00,
                    category: 'Maintenance',
                    dueDate: '2024-01-20',
                    status: 'Pending',
                    description: 'HVAC system maintenance',
                    paymentDate: null,
                    reference: 'INV-002-2024'
                },
                {
                    id: 3,
                    vendor: 'City Utilities',
                    amount: 950.00,
                    category: 'Utility Payment',
                    dueDate: '2024-01-25',
                    status: 'Approved',
                    description: 'Electricity and water bills',
                    paymentDate: null,
                    reference: 'INV-003-2024'
                }
            ];
        }

        if (savedVendors) {
            try {
                this.vendors = JSON.parse(savedVendors);
            } catch (error) {
                console.error('Error loading vendors:', error);
            }
        } else {
            // Load sample vendors
            this.vendors = [
                { id: 1, name: 'ABC Supplies', contact: 'John Smith', email: 'john@abcsupplies.com', phone: '555-0101' },
                { id: 2, name: 'XYZ Maintenance', contact: 'Jane Doe', email: 'jane@xyzmaintenance.com', phone: '555-0102' },
                { id: 3, name: 'City Utilities', contact: 'Bob Johnson', email: 'bob@cityutilities.com', phone: '555-0103' }
            ];
        }
    }

    saveData() {
        try {
            localStorage.setItem('disbursement_payments', JSON.stringify(this.payments));
            localStorage.setItem('disbursement_vendors', JSON.stringify(this.vendors));
        } catch (error) {
            console.error('Error saving disbursement data:', error);
        }
    }

    updateDisplay() {
        this.updatePaymentTable();
        this.updateStatistics();
    }

    updatePaymentTable() {
        const tableBody = document.querySelector('#payments-table tbody');
        if (!tableBody) return;

        tableBody.innerHTML = '';
        
        this.payments.forEach(payment => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${payment.reference}</td>
                <td>${payment.vendor}</td>
                <td>$${payment.amount.toLocaleString()}</td>
                <td>${payment.category}</td>
                <td>${payment.dueDate}</td>
                <td><span class="status-badge status-${payment.status.toLowerCase()}">${payment.status}</span></td>
                <td>
                    <div class="quick-actions">
                        <button class="action-btn approve" onclick="disbursementModule.approvePayment(${payment.id})" ${payment.status !== 'Pending' ? 'disabled' : ''}>
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="action-btn paid" onclick="disbursementModule.markAsPaid(${payment.id})" ${payment.status !== 'Approved' ? 'disabled' : ''}>
                            <i class="fas fa-dollar-sign"></i>
                        </button>
                        <button class="action-btn cancel" onclick="disbursementModule.cancelPayment(${payment.id})" ${payment.status === 'Paid' || payment.status === 'Cancelled' ? 'disabled' : ''}>
                            <i class="fas fa-times"></i>
                        </button>
                        <button class="action-btn duplicate" onclick="disbursementModule.duplicatePayment(${payment.id})">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </td>
            `;
            tableBody.appendChild(row);
        });
    }

    updateStatistics() {
        const totalPayments = this.payments.reduce((sum, p) => sum + p.amount, 0);
        const pendingPayments = this.payments.filter(p => p.status === 'Pending').reduce((sum, p) => sum + p.amount, 0);
        const approvedPayments = this.payments.filter(p => p.status === 'Approved').reduce((sum, p) => sum + p.amount, 0);
        const paidPayments = this.payments.filter(p => p.status === 'Paid').reduce((sum, p) => sum + p.amount, 0);

        // Update statistics display
        const totalElement = document.getElementById('total-payments');
        const pendingElement = document.getElementById('pending-payments');
        const approvedElement = document.getElementById('approved-payments');
        const paidElement = document.getElementById('paid-payments');

        if (totalElement) totalElement.textContent = `$${totalPayments.toLocaleString()}`;
        if (pendingElement) pendingElement.textContent = `$${pendingPayments.toLocaleString()}`;
        if (approvedElement) approvedElement.textContent = `$${approvedPayments.toLocaleString()}`;
        if (paidElement) paidElement.textContent = `$${paidPayments.toLocaleString()}`;
    }

    addPayment(paymentData) {
        const newPayment = {
            id: Date.now(),
            ...paymentData,
            status: 'Pending',
            paymentDate: null
        };
        
        this.payments.push(newPayment);
        this.saveData();
        this.updateDisplay();
        
        this.showMessage('Payment added successfully!', 'success');
        return newPayment;
    }

    approvePayment(paymentId) {
        const payment = this.payments.find(p => p.id === paymentId);
        if (payment) {
            payment.status = 'Approved';
            this.saveData();
            this.updateDisplay();
            this.showMessage('Payment approved successfully!', 'success');
        }
    }

    markAsPaid(paymentId) {
        const payment = this.payments.find(p => p.id === paymentId);
        if (payment) {
            payment.status = 'Paid';
            payment.paymentDate = new Date().toISOString().split('T')[0];
            this.saveData();
            this.updateDisplay();
            this.showMessage('Payment marked as paid!', 'success');
        }
    }

    cancelPayment(paymentId) {
        const payment = this.payments.find(p => p.id === paymentId);
        if (payment) {
            payment.status = 'Cancelled';
            this.saveData();
            this.updateDisplay();
            this.showMessage('Payment cancelled!', 'info');
        }
    }

    duplicatePayment(paymentId) {
        const originalPayment = this.payments.find(p => p.id === paymentId);
        if (originalPayment) {
            const duplicatedPayment = {
                ...originalPayment,
                id: Date.now(),
                status: 'Pending',
                paymentDate: null,
                reference: `${originalPayment.reference}-COPY`
            };
            
            this.payments.push(duplicatedPayment);
            this.saveData();
            this.updateDisplay();
            this.showMessage('Payment duplicated successfully!', 'success');
        }
    }

    exportToCSV() {
        const headers = ['Reference', 'Vendor', 'Amount', 'Category', 'Due Date', 'Status', 'Description'];
        const csvContent = [
            headers.join(','),
            ...this.payments.map(p => [
                p.reference,
                p.vendor,
                p.amount,
                p.category,
                p.dueDate,
                p.status,
                p.description
            ].join(','))
        ].join('\n');

        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'disbursements.csv';
        a.click();
        window.URL.revokeObjectURL(url);
        
        this.showMessage('Data exported to CSV successfully!', 'success');
    }

    exportToJSON() {
        const dataStr = JSON.stringify(this.payments, null, 2);
        const blob = new Blob([dataStr], { type: 'application/json' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'disbursements.json';
        a.click();
        window.URL.revokeObjectURL(url);
        
        this.showMessage('Data exported to JSON successfully!', 'success');
    }

    showNewPaymentModal() {
        const modalHtml = `
            <div class="modal-overlay">
                <div class="modal">
                    <div class="modal-header">
                        <h3>Add New Payment</h3>
                        <button class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="new-payment-form">
                            <div class="form-group">
                                <label for="payment-vendor">Vendor/Payee</label>
                                <input type="text" id="payment-vendor" name="vendor" required>
                            </div>
                            <div class="form-group">
                                <label for="payment-amount">Amount</label>
                                <input type="number" id="payment-amount" name="amount" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="payment-category">Category</label>
                                <select id="payment-category" name="category" required>
                                    <option value="">Select Category</option>
                                    ${this.categories.map(cat => `<option value="${cat}">${cat}</option>`).join('')}
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="payment-due-date">Due Date</label>
                                <input type="date" id="payment-due-date" name="dueDate" required>
                            </div>
                            <div class="form-group">
                                <label for="payment-description">Description</label>
                                <textarea id="payment-description" name="description" rows="3"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="payment-reference">Reference Number</label>
                                <input type="text" id="payment-reference" name="reference">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" onclick="disbursementModule.saveNewPayment()">Add Payment</button>
                        <button class="btn btn-secondary" onclick="disbursementModule.closeModal()">Cancel</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        // Set default due date (30 days from now)
        const dueDate = new Date();
        dueDate.setDate(dueDate.getDate() + 30);
        document.getElementById('payment-due-date').value = dueDate.toISOString().split('T')[0];
    }

    saveNewPayment() {
        const form = document.getElementById('new-payment-form');
        const formData = new FormData(form);
        const paymentData = Object.fromEntries(formData);
        
        // Validate required fields
        if (!paymentData.vendor || !paymentData.amount || !paymentData.category || !paymentData.dueDate) {
            this.showMessage('Please fill in all required fields', 'error');
            return;
        }
        
        // Generate reference number if not provided
        if (!paymentData.reference) {
            paymentData.reference = `INV-${Date.now()}`;
        }
        
        // Add payment
        this.addPayment(paymentData);
        this.closeModal();
    }

    closeModal() {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.remove();
        }
    }

    showMessage(message, type = 'info') {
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

        document.body.appendChild(messageDiv);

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

// Initialize disbursement module
window.disbursementModule = new DisbursementModule();
