# Manzar Computer POS System

A complete, production-ready Point of Sale system for computer retail businesses.

## Features

- **Product Management**: Add, edit, delete products with image upload
- **Inventory Management**: Real-time stock tracking with low-stock alerts
- **Billing & Invoicing**: Complete POS system with cart functionality
- **Customer Management**: Track customer purchases and history
- **Supplier Management**: Manage product suppliers
- **Reports & Analytics**: Comprehensive reporting with charts and exports
- **User Authentication**: Secure login system with role-based access
- **Responsive Design**: Works on desktop, tablet, and mobile devices

## Tech Stack

- **Frontend**: HTML5, TailwindCSS, JavaScript, Chart.js, Lucide Icons
- **Backend**: Core PHP (No Framework), MySQL, Apache (XAMPP compatible)
- **Database**: PDO with prepared statements, InnoDB engine
- **Architecture**: MVC structure with modular design

## Installation

### Prerequisites

- XAMPP (or equivalent LAMP/WAMP stack)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache web server

### Setup Instructions

1. **Extract/Clone to XAMPP htdocs**
   ```
   C:\xampp\htdocs\manzar-pos\
   ```

2. **Start XAMPP Services**
   - Start Apache
   - Start MySQL

3. **Run Installation**
   - Open browser and navigate to: `http://localhost/manzar-pos/install.php`
   - Follow the installation wizard
   - Create admin account

4. **Login to System**
   - Navigate to: `http://localhost/manzar-pos/login.php`
   - Use admin credentials created during installation

## Default Login

After installation, you can login with:
- **Email**: admin@manzarpos.com
- **Password**: admin123

*(Change these credentials after first login)*

## Database Structure

The system automatically creates the following tables:

- `users` - System users and authentication
- `products` - Product catalog and inventory
- `customers` - Customer information
- `suppliers` - Supplier management
- `invoices` - Sales invoices
- `invoice_items` - Invoice line items
- `stock_logs` - Stock movement history

## File Structure

```
manzar-pos/
├── config/
│   └── database.php          # Database configuration
├── controllers/
│   ├── ProductController.php # Product management
│   ├── BillingController.php # Billing and POS
│   ├── StockController.php   # Stock management
│   └── ReportController.php # Reports and analytics
├── models/
│   ├── Product.php          # Product data model
│   ├── Customer.php         # Customer data model
│   ├── Invoice.php          # Invoice data model
│   └── Supplier.php         # Supplier data model
├── views/
│   ├── layouts/
│   │   └── main.php         # Main layout template
│   ├── products/            # Product views
│   ├── billing/             # Billing views
│   ├── stock/               # Stock management views
│   └── reports/             # Report views
├── assets/
│   ├── js/
│   │   └── app.js          # Main JavaScript file
│   ├── css/                 # Custom CSS
│   └── images/              # Upload directories
├── includes/
│   ├── auth.php             # Authentication functions
│   └── functions.php        # Utility functions
├── api/                     # API endpoints
├── install.php              # Installation script
├── login.php                # Login page
├── dashboard.php            # Dashboard
├── products.php             # Product management
├── billing.php              # Billing/POS
├── stock.php                # Stock management
├── reports.php              # Reports
└── index.php                # Entry point
```

## Key Features

### 1. Product Management
- Auto-generated product codes
- Image upload with validation
- Category management
- Stock tracking
- Supplier association

### 2. Point of Sale (POS)
- Live product search
- Shopping cart functionality
- Discount and tax calculation
- Multiple payment methods
- Automatic invoice generation

### 3. Stock Management
- Real-time stock updates
- Low-stock alerts
- Stock movement history
- Bulk restocking
- Stock valuation reports

### 4. Reporting
- Sales reports (daily, monthly, yearly)
- Product performance analysis
- Customer purchase history
- Profit and margin reports
- Export to CSV functionality

### 5. Security Features
- Session-based authentication
- CSRF protection
- SQL injection prevention
- Input sanitization
- Role-based access control

## Configuration

### Database Settings
Edit `config/database.php` to modify:
- Database host
- Database name
- Database credentials

### Customization
- **Theme colors**: Modify CSS in `assets/css/`
- **Company info**: Update in dashboard views
- **Tax rates**: Modify in `includes/functions.php`
- **Low stock thresholds**: Set per product

## API Endpoints

The system includes RESTful API endpoints for:
- Product search
- Cart management
- Stock updates
- Report generation

## Browser Support

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## Performance Features

- Optimized database queries
- Lazy loading for large datasets
- Client-side caching
- Minimal external dependencies
- Responsive image handling

## Security Considerations

- Password hashing with PHP's `password_hash()`
- Prepared statements for all database queries
- Session timeout management
- Input validation and sanitization
- File upload security

## Troubleshooting

### Common Issues

1. **Installation Fails**
   - Check XAMPP services are running
   - Verify database credentials
   - Ensure file permissions

2. **Images Not Uploading**
   - Check `assets/images/products` directory permissions
   - Verify PHP upload limits in `php.ini`

3. **Database Connection Errors**
   - Verify MySQL service is running
   - Check database credentials
   - Ensure database exists

### Error Logs

- PHP errors: Check XAMPP logs
- Application logs: `logs/activity.log`
- Browser console: JavaScript errors

## Support

For technical support:
1. Check error logs
2. Verify system requirements
3. Review configuration files
4. Test with minimal data

## License

This project is proprietary software for Manzar Computer.

## Version History

- **v1.0** - Initial release with core POS functionality
- Complete product, billing, stock, and reporting modules
- Responsive design with modern UI
- Security features and error handling
