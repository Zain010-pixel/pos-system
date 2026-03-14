# Manzar POS - Setup Instructions

## Quick Setup Guide

### 1. Prerequisites
- XAMPP installed on Windows
- Apache and MySQL services running

### 2. Installation Steps

1. **Extract files to XAMPP htdocs**
   ```
   C:\xampp\htdocs\manzar-pos\
   ```

2. **Start XAMPP Services**
   - Open XAMPP Control Panel
   - Start Apache
   - Start MySQL

3. **Run Installation**
   - Open web browser
   - Go to: `http://localhost/manzar-pos/install.php`
   - Follow the setup wizard
   - Create admin account

4. **Login to System**
   - Go to: `http://localhost/manzar-pos/login.php`
   - Login with created admin credentials

### 3. Default Credentials (if not changed during install)
- **Email**: admin@manzarpos.com
- **Password**: admin123

### 4. First Steps After Login
1. Add suppliers
2. Add products with initial stock
3. Add customers
4. Start billing

## File Permissions

Ensure the following directories are writable:
- `assets/images/products/`
- `assets/images/uploads/`
- `logs/` (if created)

## Database Configuration

The system automatically:
- Creates database `manzar_pos`
- Creates all required tables
- Sets up foreign key constraints
- Creates default admin user

## Troubleshooting

### Installation Issues
1. **Database Connection Failed**
   - Check MySQL service is running
   - Verify XAMPP MySQL port (usually 3306)

2. **File Upload Issues**
   - Check folder permissions
   - Verify PHP upload limits in `php.ini`

3. **Blank Pages**
   - Check PHP error logs
   - Ensure all files are uploaded correctly

### Common Errors
- **404 Errors**: Verify Apache is running and .htaccess is working
- **Database Errors**: Check MySQL service and credentials
- **Permission Errors**: Check folder write permissions

## Configuration Files

- `config/database.php` - Database settings
- `.htaccess` - Apache configuration and security

## Security Notes

1. Change default admin password after first login
2. Keep XAMPP updated
3. Regular backups recommended
4. Use HTTPS in production (additional setup required)

## Support

For technical issues:
1. Check XAMPP error logs
2. Verify file permissions
3. Test with minimal data
4. Review configuration files

## Browser Compatibility

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## Performance Tips

1. Regular database maintenance
2. Clear old logs periodically
3. Optimize images before upload
4. Use latest browser versions

## Backup Strategy

1. Export database regularly
2. Backup uploaded images
3. Save configuration files
4. Document custom changes
