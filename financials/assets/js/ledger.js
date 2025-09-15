// General Ledger Module
class LedgerModule {
    constructor() {
        this.journalEntries = [];
        this.accounts = [];
        this.currentPage = 1;
        this.totalPages = 1;
        this.init();
    }

    init() {
        this.loadAccounts();
        this.loadJournalEntries();
        this.setupEventListeners();
    }

    setupEventListeners() {
        document.addEventListener('click', (e) => {
            if (e.target.matches('#add-entry-btn')) {
                this.showAddEntryForm();
            }
            
            if (e.target.matches('#save-entry-btn')) {
                this.saveJournalEntry();
            }
            
            if (e.target.matches('#cancel-entry-btn')) {
                this.hideAddEntryForm();
            }
            
            if (e.target.matches('.view-entry-btn')) {
                const id = e.target.dataset.id;
                this.viewJournalEntry(id);
            }
            
            if (e.target.matches('.delete-entry-btn')) {
                const id = e.target.dataset.id;
                this.deleteJournalEntry(id);
            }
            
            if (e.target.matches('.add-line-btn')) {
                this.addJournalLine();
            }
            
            if (e.target.matches('.remove-line-btn')) {
                e.target.closest('.journal-line').remove();
                this.calculateTotals();
            }
            
            if (e.target.matches('.page-link')) {
                const page = parseInt(e.target.dataset.page);
                this.loadJournalEntries(page);
            }
        });

        // Auto-calculate totals when amounts change
        document.addEventListener('input', (e) => {
            if (e.target.matches('.debit-amount, .credit-amount')) {
                this.calculateTotals();
            }
        });
    }

    async loadAccounts() {
        try {
            const response = await fetch('api/accounts.php?action=chart');
            const result = await response.json();
            
            if (result.success) {
                this.accounts = result.data;
            }
        } catch (error) {
            console.error('Failed to load accounts:', error);
        }
    }

    async loadJournalEntries(page = 1) {
        try {
            const response = await fetch(`api/ledger.php?action=list&page=${page}&limit=10`);
            const result = await response.json();
            
            if (result.success) {
                this.journalEntries = result.data;
                this.currentPage = result.pagination.page;
                this.totalPages = result.pagination.pages;
                this.renderJournalEntries();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to load journal entries: ' + error.message);
        }
    }

    renderJournalEntries() {
        const container = document.getElementById('ledger-content');
        if (!container) return;

        const html = `
            <div class="module-header">
                <h2><i class="fas fa-book"></i> General Ledger</h2>
                <button id="add-entry-btn" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Journal Entry
                </button>
            </div>

            <div class="journal-entries-list">
                ${this.journalEntries.map(entry => `
                    <div class="journal-entry-card">
                        <div class="entry-header">
                            <h3>${entry.entry_number}</h3>
                            <span class="status-badge ${this.getStatusClass(entry.status)}">${entry.status}</span>
                        </div>
                        <div class="entry-details">
                            <div class="entry-item">
                                <label>Date:</label>
                                <span>${this.formatDate(entry.entry_date)}</span>
                            </div>
                            <div class="entry-item">
                                <label>Description:</label>
                                <span>${entry.description}</span>
                            </div>
                            <div class="entry-item">
                                <label>Total Debit:</label>
                                <span class="amount">₱${this.formatNumber(entry.total_debit)}</span>
                            </div>
                            <div class="entry-item">
                                <label>Total Credit:</label>
                                <span class="amount">₱${this.formatNumber(entry.total_credit)}</span>
                            </div>
                        </div>
                        <div class="entry-actions">
                            <button class="btn btn-sm btn-outline view-entry-btn" data-id="${entry.id}">
                                <i class="fas fa-eye"></i> View Details
                            </button>
                            <button class="btn btn-sm btn-danger delete-entry-btn" data-id="${entry.id}">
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

    showAddEntryForm() {
        const container = document.getElementById('ledger-content');
        const formHtml = `
            <div class="modal-overlay">
                <div class="modal large-modal">
                    <div class="modal-header">
                        <h3>Add Journal Entry</h3>
                        <button id="cancel-entry-btn" class="btn-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="journal-entry-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="entry_date">Entry Date</label>
                                    <input type="date" id="entry_date" name="entry_date" required>
                                </div>
                                <div class="form-group">
                                    <label for="entry_number">Entry Number</label>
                                    <input type="text" id="entry_number" name="entry_number" readonly>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" rows="2" required></textarea>
                            </div>
                            
                            <div class="journal-lines">
                                <div class="lines-header">
                                    <h4>Journal Lines</h4>
                                    <button type="button" class="btn btn-sm btn-outline add-line-btn">
                                        <i class="fas fa-plus"></i> Add Line
                                    </button>
                                </div>
                                
                                <div class="lines-table">
                                    <div class="table-header">
                                        <div>Account</div>
                                        <div>Description</div>
                                        <div>Debit</div>
                                        <div>Credit</div>
                                        <div>Action</div>
                                    </div>
                                    
                                    <div class="journal-lines-container">
                                        <div class="journal-line">
                                            <select name="account_id[]" class="account-select" required>
                                                <option value="">Select Account</option>
                                                ${this.accounts.map(account => 
                                                    `<option value="${account.id}">${account.account_code} - ${account.account_name}</option>`
                                                ).join('')}
                                            </select>
                                            <input type="text" name="line_description[]" placeholder="Description">
                                            <input type="number" name="debit_amount[]" class="debit-amount" step="0.01" min="0">
                                            <input type="number" name="credit_amount[]" class="credit-amount" step="0.01" min="0">
                                            <button type="button" class="btn btn-sm btn-danger remove-line-btn">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="totals">
                                    <div class="total-item">
                                        <label>Total Debit:</label>
                                        <span id="total-debit">₱0.00</span>
                                    </div>
                                    <div class="total-item">
                                        <label>Total Credit:</label>
                                        <span id="total-credit">₱0.00</span>
                                    </div>
                                    <div class="total-item">
                                        <label>Difference:</label>
                                        <span id="total-difference">₱0.00</span>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button id="save-entry-btn" class="btn btn-primary">Save Entry</button>
                        <button id="cancel-entry-btn" class="btn btn-secondary">Cancel</button>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', formHtml);
        
        // Generate entry number
        document.getElementById('entry_number').value = this.generateEntryNumber();
        
        // Set today's date
        document.getElementById('entry_date').value = new Date().toISOString().split('T')[0];
    }

    hideAddEntryForm() {
        const modal = document.querySelector('.modal-overlay');
        if (modal) {
            modal.remove();
        }
    }

    addJournalLine() {
        const container = document.querySelector('.journal-lines-container');
        const newLine = document.createElement('div');
        newLine.className = 'journal-line';
        newLine.innerHTML = `
            <select name="account_id[]" class="account-select" required>
                <option value="">Select Account</option>
                ${this.accounts.map(account => 
                    `<option value="${account.id}">${account.account_code} - ${account.account_name}</option>`
                ).join('')}
            </select>
            <input type="text" name="line_description[]" placeholder="Description">
            <input type="number" name="debit_amount[]" class="debit-amount" step="0.01" min="0">
            <input type="number" name="credit_amount[]" class="credit-amount" step="0.01" min="0">
            <button type="button" class="btn btn-sm btn-danger remove-line-btn">
                <i class="fas fa-trash"></i>
            </button>
        `;
        container.appendChild(newLine);
    }

    calculateTotals() {
        const debitInputs = document.querySelectorAll('.debit-amount');
        const creditInputs = document.querySelectorAll('.credit-amount');
        
        let totalDebit = 0;
        let totalCredit = 0;
        
        debitInputs.forEach(input => {
            totalDebit += parseFloat(input.value) || 0;
        });
        
        creditInputs.forEach(input => {
            totalCredit += parseFloat(input.value) || 0;
        });
        
        document.getElementById('total-debit').textContent = `₱${this.formatNumber(totalDebit)}`;
        document.getElementById('total-credit').textContent = `₱${this.formatNumber(totalCredit)}`;
        
        const difference = totalDebit - totalCredit;
        const differenceElement = document.getElementById('total-difference');
        differenceElement.textContent = `₱${this.formatNumber(Math.abs(difference))}`;
        
        if (difference === 0) {
            differenceElement.className = 'balanced';
        } else {
            differenceElement.className = 'unbalanced';
        }
    }

    generateEntryNumber() {
        const today = new Date();
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, '0');
        const day = String(today.getDate()).padStart(2, '0');
        const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
        return `JE${year}${month}${day}${random}`;
    }

    async saveJournalEntry() {
        const form = document.getElementById('journal-entry-form');
        const formData = new FormData(form);
        
        // Validate that debits equal credits
        const totalDebit = parseFloat(document.getElementById('total-debit').textContent.replace('₱', '').replace(',', ''));
        const totalCredit = parseFloat(document.getElementById('total-credit').textContent.replace('₱', '').replace(',', ''));
        
        if (totalDebit !== totalCredit) {
            this.showError('Total debits must equal total credits');
            return;
        }
        
        // Validate that at least one line has an amount
        const debitAmounts = Array.from(document.querySelectorAll('.debit-amount')).map(input => parseFloat(input.value) || 0);
        const creditAmounts = Array.from(document.querySelectorAll('.credit-amount')).map(input => parseFloat(input.value) || 0);
        
        if (debitAmounts.every(amount => amount === 0) && creditAmounts.every(amount => amount === 0)) {
            this.showError('At least one line must have an amount');
            return;
        }

        const data = {
            entry_number: formData.get('entry_number'),
            entry_date: formData.get('entry_date'),
            description: formData.get('description'),
            lines: []
        };

        // Collect journal lines
        const accountIds = formData.getAll('account_id[]');
        const descriptions = formData.getAll('line_description[]');
        const debitAmounts2 = formData.getAll('debit_amount[]');
        const creditAmounts2 = formData.getAll('credit_amount[]');

        for (let i = 0; i < accountIds.length; i++) {
            if (accountIds[i] && (parseFloat(debitAmounts2[i]) > 0 || parseFloat(creditAmounts2[i]) > 0)) {
                data.lines.push({
                    account_id: accountIds[i],
                    description: descriptions[i],
                    debit_amount: parseFloat(debitAmounts2[i]) || 0,
                    credit_amount: parseFloat(creditAmounts2[i]) || 0
                });
            }
        }

        try {
            const response = await fetch('api/ledger.php?action=create', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            
            if (result.success) {
                this.hideAddEntryForm();
                this.loadJournalEntries();
                this.showSuccess('Journal entry created successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to save journal entry: ' + error.message);
        }
    }

    async viewJournalEntry(id) {
        // Implementation for viewing journal entry details
        this.showError('View functionality not implemented yet');
    }

    async deleteJournalEntry(id) {
        if (!confirm('Are you sure you want to delete this journal entry?')) {
            return;
        }

        try {
            const response = await fetch(`api/ledger.php?action=delete&id=${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();
            
            if (result.success) {
                this.loadJournalEntries();
                this.showSuccess('Journal entry deleted successfully');
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to delete journal entry: ' + error.message);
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
            'draft': 'status-draft',
            'posted': 'status-posted',
            'reversed': 'status-reversed'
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

// Initialize ledger module when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('ledger-content')) {
        new LedgerModule();
    }
});
