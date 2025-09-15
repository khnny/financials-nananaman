# Financial Management System - PHP Version

A comprehensive web-based financial management system built with PHP, MySQL, and JavaScript for hotel and restaurant operations.

## Features

- **Dashboard**: Real-time financial overview with KPIs and charts
- **Disbursement Management**: Track and manage outgoing payments
- **Budget Management**: Create and monitor budgets
- **Collection Management**: Handle incoming payments
- **General Ledger**: Complete accounting system
- **Accounts Payable/Receivable**: Manage vendor and customer accounts
- **Financial Reports**: Generate comprehensive reports
- **User Authentication**: Secure login system
- **Activity Logging**: Track all system activities

## Requirements

- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Modern web browser

## Installation

1. **Start XAMPP**
   - Open XAMPP Control Panel
   - Start Apache and MySQL services

2. **Copy Project Files**
   - Copy the entire project folder to `C:\xampp\htdocs\financials`

3. **Setup Database**
   - Open your browser and go to `http://localhost/financials/setup.php`
   - This will create the database and all required tables
   - You should see "Database setup completed successfully!"

4. **Access the System**
   - Go to `http://localhost/financials/login.php`
   - Use the default admin credentials:
     - Username: `admin`
     - Password: `password`

## Project Structure

```
financials/
├── index.php                 # Main application entry point
├── login.php                 # Login page
├── logout.php                # Logout handler
├── setup.php                 # Database setup script
├── config/
│   └── database.php          # Database configuration
├── includes/
│   └── functions.php         # Utility functions
├── api/
│   ├── dashboard.php         # Dashboard API endpoints
│   ├── disbursement.php      # Disbursement API endpoints
│   └── budget.php            # Budget API endpoints
├── assets/
│   ├── css/
│   │   └── styles.css        # Main stylesheet
│   └── js/
│       ├── utils.js          # Utility functions
│       ├── module-loader.js  # Module loading system
│       ├── dashboard.js      # Dashboard functionality
│       ├── disbursement.js   # Disbursement functionality
│       └── reports.js        # Reports functionality
├── templates/
│   ├── dashboard.html        # Dashboard template
│   ├── disbursement.html     # Disbursement template
│   ├── budget.html           # Budget template
│   ├── collection.html       # Collection template
│   ├── ledger.html           # General ledger template
│   ├── accounts.html         # Accounts template
│   └── reports.html          # Reports template
└── database/
    └── schema.sql            # Database schema
```

## Database Schema

The system uses the following main tables:
- `users` - User accounts and authentication
- `disbursements` - Outgoing payments
- `budgets` - Budget allocations and tracking
- `collections` - Incoming payments
- `journal_entries` - General ledger entries
- `accounts_payable` - Vendor accounts
- `accounts_receivable` - Customer accounts
- `chart_of_accounts` - Chart of accounts
- `activity_logs` - System activity tracking

## API Endpoints

### Dashboard
- `GET /api/dashboard.php` - Get dashboard summary data

### Disbursements
- `GET /api/disbursement.php?action=list` - List disbursements
- `POST /api/disbursement.php?action=create` - Create disbursement
- `PUT /api/disbursement.php?action=update&id={id}` - Update disbursement
- `DELETE /api/disbursement.php?action=delete&id={id}` - Delete disbursement

### Budgets
- `GET /api/budget.php?action=list` - List budgets
- `POST /api/budget.php?action=create` - Create budget
- `PUT /api/budget.php?action=update&id={id}` - Update budget
- `DELETE /api/budget.php?action=delete&id={id}` - Delete budget

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- Session management for user authentication
- Activity logging for audit trails

## Customization

### Currency
The system uses Philippine Peso (₱) by default. To change currency:
1. Edit `assets/js/utils.js`
2. Modify the `currencyConfig` object
3. Update the `setCurrency()` function

### Database Configuration
Edit `config/database.php` to change database settings:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'financial_management');
define('DB_USER', 'root');
define('DB_PASS', '');
```

## Troubleshooting

### Common Issues

1. **"Connection failed" error**
   - Ensure XAMPP MySQL is running
   - Check database credentials in `config/database.php`

2. **"Access denied" error**
   - Verify MySQL username and password
   - Check if MySQL service is running

3. **"Module not found" error**
   - Ensure all files are in the correct directories
   - Check file permissions

4. **Blank pages**
   - Check PHP error logs in XAMPP
   - Enable error reporting in PHP

### Debug Mode
To enable debug mode, add this to the top of `index.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Development

### Adding New Modules
1. Create HTML template in `templates/`
2. Create JavaScript module in `assets/js/`
3. Create PHP API in `api/`
4. Add module to `module-loader.js`
5. Update navigation in `index.php`

### Database Changes
1. Modify `database/schema.sql`
2. Run `setup.php` to apply changes
3. Update API endpoints as needed

## License

This project is for educational purposes. Feel free to modify and use as needed.

## Support

For issues or questions:
1. Check the troubleshooting section
2. Review PHP error logs
3. Verify database connectivity
4. Ensure all files are properly uploaded
