# 🚗 Automobile CRM System

A comprehensive Customer Relationship Management system for automobile dealerships and service centers, combining sales and service operations in a single platform.

## Features

### 🔐 Authentication & Access Control
- Secure login system with role-based access
- Multiple user roles: Admin, Sales Executive, Service Advisor, Technician, Accountant
- Session management

### 👤 Customer Management
- Central customer database
- Customer profiles with contact details
- Customer history tracking
- Search and filter capabilities

### 🚘 Vehicle Management
- Vehicle registration and tracking
- Ownership details
- Service history
- Insurance and registration tracking

### 📞 Sales CRM
- Lead management with pipeline tracking
- Lead sources tracking (walk-in, website, phone, referral, etc.)
- Sales pipeline stages (New Enquiry → Contacted → Test Drive → Negotiation → Closed)
- Follow-up scheduling
- Conversion tracking

### 🛒 Sales Orders
- Sales order creation
- Vehicle catalog management
- Pricing and discount management
- Delivery status tracking
- Sales invoices

### 🛠️ Service CRM
- Service booking and job card creation
- Issue documentation
- Service priority levels
- Estimated delivery dates
- Technician assignment

### 🔧 Technician Management
- Technician profiles
- Work assignment
- Productivity tracking

### 💰 Billing & Payments
- Sales invoices
- Service invoices
- Multiple payment methods (Cash, Card, UPI, Cheque, Bank Transfer)
- Payment status tracking
- Tax calculations (18% GST)

### 📊 Reports & Analytics
- Sales reports (revenue, conversion rates, executive performance)
- Service reports (job counts, technician efficiency, service revenue)
- Lead conversion reports
- Financial summaries

## Installation

### Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- XAMPP/WAMP/LAMP server
- Web browser

### Setup Steps

1. **Database Setup**
   - Start your MySQL server
   - Import the database schema:
     ```sql
     mysql -u root -p < database/schema.sql
     ```
   - Or use phpMyAdmin to import `database/schema.sql`

2. **Configuration**
   - The database configuration is set in `config/database.php`
   - Default settings:
     - Host: localhost
     - User: root
     - Password: (empty)
     - Database: automobile_crm

3. **Access the Application**
   - Place the project in your web server directory (e.g., `htdocs/AutoMobile`)
   - Access via: `http://localhost/AutoMobile/`
   - Default login credentials:
     - Username: `admin`
     - Password: `admin123`

## Default Users

The system comes with default users:
- **Admin**: admin / admin123
- **Sales Executive**: sales1 / admin123
- **Service Advisor**: service1 / admin123
- **Technician**: tech1 / admin123

⚠️ **Important**: Change default passwords after first login!

## User Roles & Permissions

### Admin
- Full system access
- User management
- All reports and analytics
- All modules access

### Sales Executive
- Lead management
- Sales order creation
- Customer management
- Vehicle management

### Service Advisor
- Service job card creation
- Technician assignment
- Service management
- Customer and vehicle access

### Technician
- View assigned jobs
- Update work progress
- Service items management

### Accountant
- Payment recording
- Financial reports
- Sales and service reports

## Project Structure

```
AutoMobile/
├── api/                 # API endpoints
├── assets/
│   ├── css/            # Stylesheets
│   └── js/             # JavaScript files
├── config/             # Configuration files
├── database/           # Database schema
├── includes/           # Header and footer includes
├── *.php              # Main application files
└── README.md          # This file
```

## Technology Stack

- **Backend**: PHP
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript
- **Icons**: Font Awesome

## Key Features

### 1. Lead Management Pipeline
- Track leads through multiple stages
- Assign leads to sales executives
- Schedule follow-ups
- Track conversion rates

### 2. Service Workflow
- Create job cards
- Assign technicians
- Track service items (parts, labor, services)
- Update service status
- Generate service invoices

### 3. Financial Management
- Track payments for sales and services
- Generate invoices with tax calculations
- Multiple payment methods
- Payment status tracking

### 4. Comprehensive Reporting
- Sales performance reports
- Service analytics
- Lead conversion reports
- Financial summaries
- Date range filtering

## Security Features

- Password hashing (bcrypt)
- SQL injection protection (prepared statements)
- XSS protection (input sanitization)
- Session management
- Role-based access control

## Future Enhancements

- Customer mobile app
- Online service booking
- Inventory management
- WhatsApp integration
- Multi-branch support
- AI-based lead scoring
- Email notifications
- SMS reminders

## Support

For issues or questions, please contact your system administrator.

## License

This is a proprietary system. All rights reserved.

---

**Built with ❤️ for Automobile Businesses**

