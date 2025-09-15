// Collection Management Module
class CollectionModule {
    constructor() {
        this.collections = [];
        this.customers = [];
        this.payments = [];
        this.currentPage = 1;
        this.totalPages = 1;
        this.editingCollection = null;
        this.init();
    }

    init() {
        this.loadCollections();
        this.loadCustomers();
        this.setupEventListeners();
        this.updateStatistics();
    }

    setupEventListeners() {
        document.addEventListener('click', (e) => {
            // Collection management
            if (e.target.matches('[data-action="new-collection"]') || e.target.closest('[onclick*="openCreateModal"]')) {
                this.openCreateModal();
            }
            
            if (e.target.matches('[data-action="export-report"]') || e.target.closest('[onclick*="exportCollectionReport"]')) {
                this.exportCollectionReport();
            }
            
            if (e.target.matches('[data-action="show-analysis"]') || e.target.closest('[onclick*="showCollectionAnalysis"]')) {
                this.showCollectionAnalysis();
            }
            
            // Modal controls
            if (e.target.matches('.close') || e.target.matches('.btn-close')) {
                this.closeModal();
            }
            
            // Collection form
            if (e.target.closest('[onclick*="saveCollection"]')) {
                this.saveCollection();
            }
            
            // Payment form
            if (e.target.closest('[onclick*="savePayment"]')) {
                this.savePayment();
            }
            
            // Customer form
            if (e.target.closest('[onclick*="saveCustomer"]')) {
                this.saveCustomer();
            }
            
            // Analysis modal tabs
            if (e.target.matches('.tab-btn')) {
                this.switchAnalysisTab(e.target.dataset.tab);
            }
            
            // Collection actions
            if (e.target.matches('.edit-collection-btn')) {
                const id = e.target.dataset.id;
                this.editCollection(id);
            }
            
            if (e.target.matches('.delete-collection-btn')) {
                const id = e.target.dataset.id;
                this.deleteCollection(id);
            }
            
            if (e.target.matches('.record-payment-btn')) {
                const id = e.target.dataset.id;
                this.openPaymentModal(id);
            }
            
            // Filters
            if (e.target.closest('[onclick*="clearFilters"]')) {
                this.clearFilters();
            }
            
            // Pagination
            if (e.target.matches('.page-link')) {
                const page = parseInt(e.target.dataset.page);
                this.loadCollections(page);
            }
        });

        // Filter inputs
        document.addEventListener('input', (e) => {
            if (e.target.matches('#collection-status-filter, #collection-customer-filter, #collection-search, #min-amount, #max-amount, #collection-date-filter')) {
                this.applyFilters();
            }
        });
    }

    async loadCollections(page = 1) {
        try {
            const response = await fetch(`api/collection.php?action=list&page=${page}&limit=10`);
            const result = await response.json();
            
            if (result.success) {
                this.collections = result.data;
                this.currentPage = result.pagination.page;
                this.totalPages = result.pagination.pages;
                this.renderCollections();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to load collections: ' + error.message);
        }
    }

    renderCollections() {
        const container = document.getElementById('collection-content');
        if (!container) return;

        const html = `
            <div class="module-header">
                <h2><i class="fas fa-hand-holding-usd"></i> Collection Management</h2>
                <button id="add-collection-btn" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Collection
                </button>
            </div>

            <div class="collection-list">
                ${this.collections.map(collection => `
                    <div class="collection-card">
                        <div class="collection-header">
                            <h3>${collection.customer_name}</h3>
                            <span class="status-badge ${this.getStatusClass(collection.status)}">${collection.status}</span>
                        </div>
                        <div class="collection-details">
                            <div class="collection-item">
                                <label>Transaction ID:</label>
                                <span>${collection.transaction_id}</span>
                            </div>
                            <div class="collection-item">
                                <label>Amount:</label>
                                <span class="amount">₱${this.formatNumber(collection.amount)}</span>
                            </div>
                            <div class="collection-item">
                                <label>Payment Method:</label>
                                <span>${collection.payment_method}</span>
                            </div>
                            <div class="collection-item">
                                <label>Reference Number:</label>
                                <span>${collection.reference_number || 'N/A'}</span>
                            </div>
                            <div class="collection-item">
                                <label>Collected At:</label>
                                <span>${this.formatDate(collection.collected_at)}</span>
                            </div>
                            ${collection.description ? `
                                <div class="collection-item">
                                    <label>Description:</label>
                                    <span>${collection.description}</span>
                                </div>
                            ` : ''}
                        </div>
                        <div class="collection-actions">
                            <button class="btn btn-sm btn-outline edit-collection-btn" data-id="${collection.id}">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger delete-collection-btn" data-id="${collection.id}">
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

    openCreateModal() {
        this.editingCollection = null;
        this.showCollectionModal();
    }

    showCollectionModal() {
        const modalHtml = `
            <div class="modal-overlay">
                <div class="modal">
                    <div class="modal-header">
                        <h3 id="collection-modal-title">${this.editingCollection ? 'Edit Collection' : 'New Collection'}</h3>
                        <button class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="collection-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="modal-customer">Customer *</label>
                                    <select id="modal-customer" class="form-control" required>
                                        <option value="">Select Customer</option>
                                        ${this.customers.map(customer => 
                                            `<option value="${customer.id}" ${this.editingCollection && this.editingCollection.customer_id === customer.id ? 'selected' : ''}>${customer.name}</option>`
                                        ).join('')}
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="modal-invoice-number">Invoice Number *</label>
                                    <input type="text" id="modal-invoice-number" class="form-control" value="${this.editingCollection ? this.editingCollection.invoice_number : ''}" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="modal-amount">Amount *</label>
                                    <input type="number" id="modal-amount" class="form-control" step="0.01" value="${this.editingCollection ? this.editingCollection.amount : ''}" required>
                                </div>
                                <div class="form-group">
                                    <label for="modal-due-date">Due Date *</label>
                                    <input type="date" id="modal-due-date" class="form-control" value="${this.editingCollection ? this.editingCollection.due_date : ''}" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="modal-description">Description</label>
                                <textarea id="modal-description" class="form-control" rows="3" placeholder="Enter collection description...">${this.editingCollection ? this.editingCollection.description : ''}</textarea>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="modal-payment-terms">Payment Terms</label>
                                    <select id="modal-payment-terms" class="form-control">
                                        <option value="net30" ${this.editingCollection && this.editingCollection.payment_terms === 'net30' ? 'selected' : ''}>Net 30</option>
                                        <option value="net15" ${this.editingCollection && this.editingCollection.payment_terms === 'net15' ? 'selected' : ''}>Net 15</option>
                                        <option value="net60" ${this.editingCollection && this.editingCollection.payment_terms === 'net60' ? 'selected' : ''}>Net 60</option>
                                        <option value="due_on_receipt" ${this.editingCollection && this.editingCollection.payment_terms === 'due_on_receipt' ? 'selected' : ''}>Due on Receipt</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="modal-currency">Currency</label>
                                    <select id="modal-currency" class="form-control">
                                        <option value="USD" ${this.editingCollection && this.editingCollection.currency === 'USD' ? 'selected' : ''}>USD ($)</option>
                                        <option value="EUR" ${this.editingCollection && this.editingCollection.currency === 'EUR' ? 'selected' : ''}>EUR (€)</option>
                                        <option value="GBP" ${this.editingCollection && this.editingCollection.currency === 'GBP' ? 'selected' : ''}>GBP (£)</option>
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" onclick="collectionModule.closeModal()">Cancel</button>
                        <button class="btn btn-primary" onclick="collectionModule.saveCollection()">
                            <i class="fas fa-save"></i> Save Collection
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHtml);
    }

    closeModal() {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.remove();
        }
    }

    closePaymentModal() {
        const modal = document.getElementById('payment-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    closeAnalysisModal() {
        const modal = document.getElementById('collection-analysis-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    closeCustomerModal() {
        const modal = document.getElementById('customer-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    async saveCollection() {
        const form = document.getElementById('collection-form');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        // Validate required fields
        if (!data.customer_id || !data.invoice_number || !data.amount || !data.due_date) {
            this.showMessage('Please fill in all required fields', 'error');
            return;
        }

        try {
            const url = this.editingCollection ? 
                `api/collection.php?action=update&id=${this.editingCollection.id}` : 
                'api/collection.php?action=create';
            
            const method = this.editingCollection ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            
            if (result.success) {
                this.closeModal();
                this.loadCollections();
                this.updateStatistics();
                this.showMessage(this.editingCollection ? 'Collection updated successfully' : 'Collection created successfully', 'success');
            } else {
                this.showMessage(result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Failed to save collection: ' + error.message, 'error');
        }
    }

    async editCollection(id) {
        try {
            const response = await fetch(`api/collection.php?action=get&id=${id}`);
            const result = await response.json();
            
            if (result.success) {
                this.editingCollection = result.data;
                this.showCollectionModal();
            } else {
                this.showMessage(result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Failed to load collection: ' + error.message, 'error');
        }
    }

    async deleteCollection(id) {
        if (!confirm('Are you sure you want to delete this collection?')) {
            return;
        }

        try {
            const response = await fetch(`api/collection.php?action=delete&id=${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();
            
            if (result.success) {
                this.loadCollections();
                this.showSuccess('Collection deleted successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to delete collection: ' + error.message);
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
            'pending': 'status-pending',
            'verified': 'status-verified',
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

    formatDate(dateString) {
        return new Date(dateString).toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    showError(message) {
        console.error(message);
        alert(message);
    }

    showSuccess(message) {
        this.showMessage(message, 'success');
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

    // New functionality methods
    async loadCustomers() {
        try {
            const response = await fetch('api/collection.php?action=customers');
            const result = await response.json();
            
            if (result.success) {
                this.customers = result.data;
            } else {
                // Fallback to sample data
                this.customers = [
                    { id: 1, name: 'ABC Corporation', email: 'contact@abc.com', phone: '555-0101' },
                    { id: 2, name: 'XYZ Industries', email: 'info@xyz.com', phone: '555-0102' },
                    { id: 3, name: 'Global Services', email: 'hello@global.com', phone: '555-0103' }
                ];
            }
        } catch (error) {
            console.error('Error loading customers:', error);
            // Use sample data
            this.customers = [
                { id: 1, name: 'ABC Corporation', email: 'contact@abc.com', phone: '555-0101' },
                { id: 2, name: 'XYZ Industries', email: 'info@xyz.com', phone: '555-0102' },
                { id: 3, name: 'Global Services', email: 'hello@global.com', phone: '555-0103' }
            ];
        }
    }

    updateStatistics() {
        const totalReceivables = this.collections.reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const collectedAmount = this.collections.filter(c => c.status === 'collected').reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const pendingAmount = this.collections.filter(c => c.status === 'pending').reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const overdueAmount = this.collections.filter(c => c.status === 'overdue').reduce((sum, c) => sum + parseFloat(c.amount), 0);

        // Update statistics display
        document.getElementById('total-receivables')?.textContent = `₱${totalReceivables.toLocaleString()}`;
        document.getElementById('collected-amount')?.textContent = `₱${collectedAmount.toLocaleString()}`;
        document.getElementById('pending-amount')?.textContent = `₱${pendingAmount.toLocaleString()}`;
        document.getElementById('overdue-amount')?.textContent = `₱${overdueAmount.toLocaleString()}`;

        // Update performance metrics
        const collectionRate = totalReceivables > 0 ? (collectedAmount / totalReceivables) * 100 : 0;
        document.getElementById('collection-rate')?.textContent = `${collectionRate.toFixed(1)}%`;
    }

    exportCollectionReport() {
        const reportData = this.collections.map(collection => ({
            'Invoice #': collection.invoice_number,
            'Customer': collection.customer_name,
            'Amount': collection.amount,
            'Due Date': collection.due_date,
            'Status': collection.status,
            'Payment Method': collection.payment_method,
            'Reference': collection.reference_number || 'N/A'
        }));

        const csvContent = [
            Object.keys(reportData[0] || {}).join(','),
            ...reportData.map(row => Object.values(row).join(','))
        ].join('\n');

        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'collection_report.csv';
        a.click();
        window.URL.revokeObjectURL(url);

        this.showMessage('Collection report exported successfully!', 'success');
    }

    showCollectionAnalysis() {
        const modal = document.getElementById('collection-analysis-modal');
        if (modal) {
            modal.style.display = 'block';
            this.loadAnalysisData();
        }
    }

    loadAnalysisData() {
        // Load analysis data and update charts
        this.updatePerformanceMetrics();
        this.updateAgingAnalysis();
        this.updateCustomerAnalysis();
    }

    updatePerformanceMetrics() {
        const totalReceivables = this.collections.reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const collectedAmount = this.collections.filter(c => c.status === 'collected').reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const collectionRate = totalReceivables > 0 ? (collectedAmount / totalReceivables) * 100 : 0;

        document.getElementById('analysis-collection-rate')?.textContent = `${collectionRate.toFixed(1)}%`;
        document.getElementById('analysis-dso')?.textContent = '45 days'; // Sample data
        document.getElementById('analysis-bad-debt')?.textContent = '2.5%'; // Sample data
    }

    updateAgingAnalysis() {
        // Update aging analysis data
        const current = this.collections.filter(c => this.getDaysOverdue(c.due_date) <= 0).reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const days30 = this.collections.filter(c => this.getDaysOverdue(c.due_date) > 0 && this.getDaysOverdue(c.due_date) <= 30).reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const days60 = this.collections.filter(c => this.getDaysOverdue(c.due_date) > 30 && this.getDaysOverdue(c.due_date) <= 60).reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const days90 = this.collections.filter(c => this.getDaysOverdue(c.due_date) > 60 && this.getDaysOverdue(c.due_date) <= 90).reduce((sum, c) => sum + parseFloat(c.amount), 0);
        const days90plus = this.collections.filter(c => this.getDaysOverdue(c.due_date) > 90).reduce((sum, c) => sum + parseFloat(c.amount), 0);

        document.getElementById('aging-current')?.textContent = `₱${current.toLocaleString()}`;
        document.getElementById('aging-30')?.textContent = `₱${days30.toLocaleString()}`;
        document.getElementById('aging-60')?.textContent = `₱${days60.toLocaleString()}`;
        document.getElementById('aging-90')?.textContent = `₱${days90.toLocaleString()}`;
        document.getElementById('aging-90plus')?.textContent = `₱${days90plus.toLocaleString()}`;
    }

    updateCustomerAnalysis() {
        // Update customer analysis
        const customerStats = {};
        this.collections.forEach(collection => {
            const customer = collection.customer_name;
            if (!customerStats[customer]) {
                customerStats[customer] = { total: 0, collected: 0, pending: 0 };
            }
            customerStats[customer].total += parseFloat(collection.amount);
            if (collection.status === 'collected') {
                customerStats[customer].collected += parseFloat(collection.amount);
            } else {
                customerStats[customer].pending += parseFloat(collection.amount);
            }
        });

        // Update top customers list
        const topCustomersList = document.getElementById('top-customers-list');
        if (topCustomersList) {
            const sortedCustomers = Object.entries(customerStats)
                .sort(([,a], [,b]) => b.total - a.total)
                .slice(0, 5);

            topCustomersList.innerHTML = sortedCustomers.map(([customer, stats]) => `
                <div class="customer-item">
                    <span class="customer-name">${customer}</span>
                    <span class="customer-amount">₱${stats.total.toLocaleString()}</span>
                </div>
            `).join('');
        }
    }

    getDaysOverdue(dueDate) {
        const today = new Date();
        const due = new Date(dueDate);
        const diffTime = today - due;
        return Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    }

    switchAnalysisTab(tabName) {
        // Remove active class from all tabs and content
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

        // Add active class to selected tab and content
        document.querySelector(`[data-tab="${tabName}"]`)?.classList.add('active');
        document.getElementById(`${tabName}-content`)?.classList.add('active');
    }

    openPaymentModal(collectionId) {
        const modal = document.getElementById('payment-modal');
        if (modal) {
            modal.style.display = 'block';
            // Pre-populate collection if ID provided
            if (collectionId) {
                const collection = this.collections.find(c => c.id === collectionId);
                if (collection) {
                    document.getElementById('payment-collection').value = collectionId;
                    document.getElementById('payment-amount').value = collection.amount;
                }
            }
        }
    }

    async savePayment() {
        const form = document.getElementById('payment-form');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        // Validate required fields
        if (!data.collection_id || !data.amount || !data.payment_date || !data.payment_method) {
            this.showMessage('Please fill in all required fields', 'error');
            return;
        }

        try {
            const response = await fetch('api/collection.php?action=payment', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            
            if (result.success) {
                this.closePaymentModal();
                this.loadCollections();
                this.updateStatistics();
                this.showMessage('Payment recorded successfully', 'success');
            } else {
                this.showMessage(result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Failed to record payment: ' + error.message, 'error');
        }
    }

    async saveCustomer() {
        const form = document.getElementById('customer-form');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);

        // Validate required fields
        if (!data.customer_name) {
            this.showMessage('Please fill in customer name', 'error');
            return;
        }

        try {
            const response = await fetch('api/collection.php?action=customer', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            
            if (result.success) {
                this.closeCustomerModal();
                this.loadCustomers();
                this.showMessage('Customer saved successfully', 'success');
            } else {
                this.showMessage(result.message, 'error');
            }
        } catch (error) {
            this.showMessage('Failed to save customer: ' + error.message, 'error');
        }
    }

    clearFilters() {
        document.getElementById('collection-status-filter').value = '';
        document.getElementById('collection-customer-filter').value = '';
        document.getElementById('collection-search').value = '';
        document.getElementById('min-amount').value = '';
        document.getElementById('max-amount').value = '';
        document.getElementById('collection-date-filter').value = '';
        this.applyFilters();
    }

    applyFilters() {
        // Apply filters to collection display
        const statusFilter = document.getElementById('collection-status-filter')?.value;
        const customerFilter = document.getElementById('collection-customer-filter')?.value;
        const searchFilter = document.getElementById('collection-search')?.value.toLowerCase();
        const minAmount = parseFloat(document.getElementById('min-amount')?.value) || 0;
        const maxAmount = parseFloat(document.getElementById('max-amount')?.value) || Infinity;
        const dateFilter = document.getElementById('collection-date-filter')?.value;

        // Filter collections based on criteria
        const filteredCollections = this.collections.filter(collection => {
            const matchesStatus = !statusFilter || collection.status === statusFilter;
            const matchesCustomer = !customerFilter || collection.customer_id === customerFilter;
            const matchesSearch = !searchFilter || 
                collection.invoice_number.toLowerCase().includes(searchFilter) ||
                collection.customer_name.toLowerCase().includes(searchFilter);
            const matchesAmount = collection.amount >= minAmount && collection.amount <= maxAmount;
            const matchesDate = !dateFilter || collection.due_date === dateFilter;

            return matchesStatus && matchesCustomer && matchesSearch && matchesAmount && matchesDate;
        });

        // Update table display with filtered results
        this.renderFilteredCollections(filteredCollections);
    }

    renderFilteredCollections(filteredCollections) {
        const tableBody = document.getElementById('collection-table-body');
        if (!tableBody) return;

        tableBody.innerHTML = '';
        
        filteredCollections.forEach(collection => {
            const row = document.createElement('tr');
            const daysOverdue = this.getDaysOverdue(collection.due_date);
            
            row.innerHTML = `
                <td>${collection.invoice_number}</td>
                <td>${collection.customer_name}</td>
                <td>₱${collection.amount.toLocaleString()}</td>
                <td>${collection.due_date}</td>
                <td>${daysOverdue > 0 ? daysOverdue : 0}</td>
                <td><span class="status-badge status-${collection.status}">${collection.status}</span></td>
                <td>₱${(collection.collected_amount || 0).toLocaleString()}</td>
                <td>
                    <button class="btn btn-sm btn-primary record-payment-btn" data-id="${collection.id}">
                        <i class="fas fa-money-bill"></i>
                    </button>
                    <button class="btn btn-sm btn-outline edit-collection-btn" data-id="${collection.id}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger delete-collection-btn" data-id="${collection.id}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            tableBody.appendChild(row);
        });
    }
}

// Initialize collection module when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('collection-content')) {
        window.collectionModule = new CollectionModule();
    }
});
