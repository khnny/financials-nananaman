// Financial Management System JavaScript

// Global variables
let currentModule = 'dashboard';
let disbursements = [];
let budgets = [];
let collections = [];
let ledgerEntries = [];

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    loadSampleData();
    setupEventListeners();
    updateCurrentDate();
    renderDashboard();
});

// Initialize the application
function initializeApp() {
    const today = new Date();
    const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
    
    document.getElementById('ledger-start-date').value = formatDate(firstDay);
    document.getElementById('ledger-end-date').value = formatDate(today);
    document.getElementById('payment-due-date').value = formatDate(today);
    document.getElementById('collection-due-date').value = formatDate(today);
    document.getElementById('ledger-date').value = formatDate(today);
}

// Setup event listeners
function setupEventListeners() {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', function() {
            const module = this.dataset.module;
            switchModule(module);
        });
    });
    
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const tab = this.dataset.tab;
            switchAccountsTab(tab);
        });
    });
    
    document.getElementById('payment-status-filter').addEventListener('change', filterDisbursements);
    document.getElementById('vendor-search').addEventListener('input', filterDisbursements);
    
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    });
}

// Switch between modules
function switchModule(moduleName) {
    document.querySelectorAll('.module-content').forEach(content => {
        content.classList.remove('active');
    });
    
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    
    document.getElementById(moduleName).classList.add('active');
    document.querySelector(`[data-module="${moduleName}"]`).classList.add('active');
    document.getElementById('current-module').textContent = getModuleDisplayName(moduleName);
    currentModule = moduleName;
    renderModuleContent(moduleName);
}

// Get module display name
function getModuleDisplayName(moduleName) {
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

// Switch accounts tabs
function switchAccountsTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
    document.getElementById(`${tabName}-content`).classList.add('active');
}

// Render module-specific content
function renderModuleContent(moduleName) {
    switch(moduleName) {
        case 'disbursement':
            renderDisbursements();
            break;
        case 'budget':
            renderBudgets();
            break;
        case 'collection':
            renderCollections();
            break;
        case 'ledger':
            renderLedger();
            break;
        case 'accounts':
            renderAccounts();
            break;
    }
}

// Load sample data
function loadSampleData() {
    disbursements = [
        {
            id: 'D001',
            vendor: 'ABC Supplies',
            amount: 2500.00,
            type: 'vendor',
            status: 'pending',
            dueDate: '2024-02-15',
            description: 'Office supplies and equipment'
        },
        {
            id: 'D002',
            vendor: 'XYZ Cleaning Services',
            amount: 1800.00,
            type: 'supplier',
            status: 'paid',
            dueDate: '2024-02-10',
            description: 'Monthly cleaning services'
        }
    ];
    
    budgets = [
        {
            department: 'HR Department',
            allocated: 100000,
            spent: 85000,
            remaining: 15000,
            utilization: 85
        },
        {
            department: 'Logistics',
            allocated: 100000,
            spent: 45000,
            remaining: 55000,
            utilization: 45
        }
    ];
    
    collections = [
        {
            id: 'C001',
            customer: 'Room 302 - John Doe',
            amount: 2450.00,
            source: 'hotel',
            status: 'paid',
            dueDate: '2024-02-12',
            description: 'Room charges and amenities'
        }
    ];
    
    ledgerEntries = [
        {
            date: '2024-02-12',
            description: 'Room 302 Payment',
            account: 'cash',
            debit: 2450.00,
            credit: 0,
            balance: 2450.00,
            reference: 'C001'
        }
    ];
}

// Render functions
function renderDisbursements() {
    const tbody = document.getElementById('disbursement-table-body');
    tbody.innerHTML = '';
    
    disbursements.forEach(disbursement => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${disbursement.id}</td>
            <td>${disbursement.vendor}</td>
            <td>${formatCurrency(disbursement.amount)}</td>
            <td>${capitalizeFirst(disbursement.type)}</td>
            <td><span class="status-badge status-${disbursement.status}">${capitalizeFirst(disbursement.status)}</span></td>
            <td>${formatDate(new Date(disbursement.dueDate))}</td>
            <td>
                <button class="btn btn-secondary btn-sm" onclick="editDisbursement('${disbursement.id}')">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-secondary btn-sm" onclick="deleteDisbursement('${disbursement.id}')">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderBudgets() {
    const tbody = document.getElementById('budget-table-body');
    tbody.innerHTML = '';
    
    budgets.forEach(budget => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${budget.department}</td>
            <td>${formatCurrency(budget.allocated)}</td>
            <td>${formatCurrency(budget.spent)}</td>
            <td>${formatCurrency(budget.remaining)}</td>
            <td>
                <div class="budget-progress">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: ${budget.utilization}%"></div>
                    </div>
                    <span class="budget-text">${budget.utilization}%</span>
                </div>
            </td>
            <td>
                <button class="btn btn-secondary btn-sm" onclick="editBudget('${budget.department}')">
                    <i class="fas fa-edit"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderCollections() {
    const tbody = document.getElementById('collection-table-body');
    tbody.innerHTML = '';
    
    collections.forEach(collection => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${collection.id}</td>
            <td>${collection.customer}</td>
            <td>${formatCurrency(collection.amount)}</td>
            <td>${capitalizeFirst(collection.source)}</td>
            <td><span class="status-badge status-${collection.status}">${capitalizeFirst(collection.status)}</span></td>
            <td>${formatDate(new Date(collection.dueDate))}</td>
            <td>
                <button class="btn btn-secondary btn-sm" onclick="editCollection('${collection.id}')">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-secondary btn-sm" onclick="deleteCollection('${collection.id}')">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderLedger() {
    const tbody = document.getElementById('ledger-table-body');
    tbody.innerHTML = '';
    
    ledgerEntries.forEach(entry => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${formatDate(new Date(entry.date))}</td>
            <td>${entry.description}</td>
            <td>${capitalizeFirst(entry.account.replace('-', ' '))}</td>
            <td>${entry.debit > 0 ? formatCurrency(entry.debit) : '-'}</td>
            <td>${entry.credit > 0 ? formatCurrency(entry.credit) : '-'}</td>
            <td>${formatCurrency(entry.balance)}</td>
            <td>${entry.reference}</td>
        `;
        tbody.appendChild(row);
    });
}

function renderAccounts() {
    // This will be implemented to show accounts payable/receivable data
}

function renderDashboard() {
    updateDashboardMetrics();
}

function updateDashboardMetrics() {
    const totalRevenue = collections.reduce((sum, col) => sum + col.amount, 0);
    const totalExpenses = disbursements.reduce((sum, dis) => sum + dis.amount, 0);
    const netProfit = totalRevenue - totalExpenses;
    
    document.getElementById('total-revenue').textContent = formatCurrency(totalRevenue);
    document.getElementById('total-expenses').textContent = formatCurrency(totalExpenses);
    document.getElementById('net-profit').textContent = formatCurrency(netProfit);
}

// Filter disbursements
function filterDisbursements() {
    const statusFilter = document.getElementById('payment-status-filter').value;
    const vendorSearch = document.getElementById('vendor-search').value.toLowerCase();
    
    const filtered = disbursements.filter(disbursement => {
        const statusMatch = !statusFilter || disbursement.status === statusFilter;
        const vendorMatch = !vendorSearch || disbursement.vendor.toLowerCase().includes(vendorSearch);
        return statusMatch && vendorMatch;
    });
    
    renderFilteredDisbursements(filtered);
}

function renderFilteredDisbursements(filteredDisbursements) {
    const tbody = document.getElementById('disbursement-table-body');
    tbody.innerHTML = '';
    
    filteredDisbursements.forEach(disbursement => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${disbursement.id}</td>
            <td>${disbursement.vendor}</td>
            <td>$${disbursement.amount.toFixed(2)}</td>
            <td>${capitalizeFirst(disbursement.type)}</td>
            <td><span class="status-badge status-${disbursement.status}">${capitalizeFirst(disbursement.status)}</span></td>
            <td>${formatDate(new Date(disbursement.dueDate))}</td>
            <td>
                <button class="btn btn-secondary btn-sm" onclick="editDisbursement('${disbursement.id}')">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-secondary btn-sm" onclick="deleteDisbursement('${disbursement.id}')">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

// Modal functions
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Submit functions
function submitPayment() {
    const vendor = document.getElementById('payment-vendor').value;
    const amount = parseFloat(document.getElementById('payment-amount').value);
    const type = document.getElementById('payment-type').value;
    const dueDate = document.getElementById('payment-due-date').value;
    const description = document.getElementById('payment-description').value;
    
    if (!vendor || !amount || !type || !dueDate) {
        alert('Please fill in all required fields');
        return;
    }
    
    const newPayment = {
        id: 'D' + (disbursements.length + 1).toString().padStart(3, '0'),
        vendor: vendor,
        amount: amount,
        type: type,
        status: 'pending',
        dueDate: dueDate,
        description: description
    };
    
    disbursements.push(newPayment);
    
    closeModal('payment-modal');
    document.getElementById('payment-form').reset();
    renderDisbursements();
    updateDashboardMetrics();
    showNotification('Payment created successfully!', 'success');
}

function submitBudget() {
    const department = document.getElementById('budget-department').value;
    const amount = parseFloat(document.getElementById('budget-amount').value);
    const year = document.getElementById('budget-year').value;
    const description = document.getElementById('budget-description').value;
    
    if (!department || !amount || !year) {
        alert('Please fill in all required fields');
        return;
    }
    
    const newBudget = {
        department: department,
        allocated: amount,
        spent: 0,
        remaining: amount,
        utilization: 0
    };
    
    budgets.push(newBudget);
    
    closeModal('budget-modal');
    document.getElementById('budget-form').reset();
    renderBudgets();
    showNotification('Budget created successfully!', 'success');
}

function submitCollection() {
    const customer = document.getElementById('collection-customer').value;
    const amount = parseFloat(document.getElementById('collection-amount').value);
    const source = document.getElementById('collection-source').value;
    const dueDate = document.getElementById('collection-due-date').value;
    const description = document.getElementById('collection-description').value;
    
    if (!customer || !amount || !source || !dueDate) {
        alert('Please fill in all required fields');
        return;
    }
    
    const newCollection = {
        id: 'C' + (collections.length + 1).toString().padStart(3, '0'),
        customer: customer,
        amount: amount,
        source: source,
        status: 'pending',
        dueDate: dueDate,
        description: description
    };
    
    collections.push(newCollection);
    
    closeModal('collection-modal');
    document.getElementById('collection-form').reset();
    renderCollections();
    updateDashboardMetrics();
    showNotification('Collection created successfully!', 'success');
}

function submitLedgerEntry() {
    const date = document.getElementById('ledger-date').value;
    const description = document.getElementById('ledger-description').value;
    const account = document.getElementById('ledger-account').value;
    const debit = parseFloat(document.getElementById('ledger-debit').value) || 0;
    const credit = parseFloat(document.getElementById('ledger-credit').value) || 0;
    const reference = document.getElementById('ledger-reference').value;
    
    if (!date || !description || !account) {
        alert('Please fill in all required fields');
        return;
    }
    
    if (debit === 0 && credit === 0) {
        alert('Please enter either a debit or credit amount');
        return;
    }
    
    const newEntry = {
        date: date,
        description: description,
        account: account,
        debit: debit,
        credit: credit,
        balance: debit - credit,
        reference: reference
    };
    
    ledgerEntries.push(newEntry);
    
    closeModal('ledger-modal');
    document.getElementById('ledger-form').reset();
    renderLedger();
    showNotification('Ledger entry added successfully!', 'success');
}

// Utility functions
function formatDate(date) {
    if (typeof date === 'string') {
        date = new Date(date);
    }
    return date.toISOString().split('T')[0];
}

function capitalizeFirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function updateCurrentDate() {
    const now = new Date();
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    };
    document.getElementById('current-date').textContent = now.toLocaleDateString('en-US', options);
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#d1fae5' : '#dbeafe'};
        color: ${type === 'success' ? '#059669' : '#3b82f6'};
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 500;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Placeholder functions
function editDisbursement(id) {
    showNotification('Edit functionality coming soon!', 'info');
}

function deleteDisbursement(id) {
    if (confirm('Are you sure you want to delete this disbursement?')) {
        disbursements = disbursements.filter(d => d.id !== id);
        renderDisbursements();
        updateDashboardMetrics();
        showNotification('Disbursement deleted successfully!', 'success');
    }
}

function editBudget(department) {
    showNotification('Edit budget functionality coming soon!', 'info');
}

function editCollection(id) {
    showNotification('Edit collection functionality coming soon!', 'info');
}

function deleteCollection(id) {
    if (confirm('Are you sure you want to delete this collection?')) {
        collections = collections.filter(c => c.id !== id);
        renderCollections();
        updateDashboardMetrics();
        showNotification('Collection deleted successfully!', 'success');
    }
}

function exportLedger() {
    showNotification('Export functionality coming soon!', 'info');
}

function generateReport(reportType) {
    showNotification(`${reportType} report generation coming soon!`, 'info');
}

// Add small button styles
document.head.insertAdjacentHTML('beforeend', `
    <style>
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.75rem;
        }
        
        .notification {
            font-family: 'Inter', sans-serif;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
`);
