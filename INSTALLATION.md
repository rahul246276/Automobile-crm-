# Installation Guide - Automobile CRM

## Quick Setup Guide

### Step 1: Database Setup

1. Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)
2. Create a new database (or use existing)
3. Click on "Import" tab
4. Choose the file `database/schema.sql`
5. Click "Go" to import

**OR** use command line:
```bash
mysql -u root -p < database/schema.sql
```

### Step 2: Configure Database

If your MySQL settings are different, edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Your MySQL password
define('DB_NAME', 'automobile_crm');
```

### Step 3: Access the Application

1. Start XAMPP/WAMP/LAMP server
2. Make sure Apache and MySQL are running
3. Open browser and go to: `http://localhost/AutoMobile/`
4. You will be redirected to login page

### Step 4: Login

**Default Credentials:**
- Username: `admin`
- Password: `admin123`

⚠️ **IMPORTANT**: Change the default password immediately after first login!

### Step 5: Create Users

1. Login as admin
2. Go to "Users" menu
3. Click "Add User"
4. Create users for different roles:
   - Sales Executives
   - Service Advisors
   - Technicians
   - Accountants

## Troubleshooting

### Database Connection Error

If you see "Connection failed" error:
1. Check if MySQL service is running
2. Verify database credentials in `config/database.php`
3. Make sure database `automobile_crm` exists

### Blank Page / Error 500

1. Check PHP error logs
2. Verify PHP version (requires PHP 7.4+)
3. Check file permissions
4. Make sure `session_start()` is working

### AJAX Not Working

1. Check browser console for errors
2. Verify `api/get_vehicles.php` is accessible
3. Check if JavaScript is enabled

## File Permissions

Ensure these directories are writable (if needed):
- `assets/` (for future file uploads)

## Testing

After installation, test these features:
1. ✅ Login/Logout
2. ✅ Create a customer
3. ✅ Add a vehicle
4. ✅ Create a lead
5. ✅ Create a sales order
6. ✅ Create a service job card
7. ✅ Record a payment
8. ✅ View reports

## Next Steps

1. Customize business settings
2. Add your logo/branding (edit `includes/header.php`)
3. Set up email notifications (future enhancement)
4. Configure backup schedule for database

## Support

For technical support, check:
- PHP error logs
- MySQL error logs
- Browser console (F12)

---

**Happy Selling & Servicing! 🚗**

