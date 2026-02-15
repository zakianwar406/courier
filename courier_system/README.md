# Courier Management System

A comprehensive web-based courier management system built with core PHP, MySQL, Bootstrap, and jQuery.

## Features

### Admin Panel
- Complete dashboard with statistics
- Create and manage shipments
- Create and manage agents
- Manage customer details
- View all shipments with filtering
- Download reports (Date-wise, City-wise, All shipments)
- Send email notifications
- Update shipment status
- Track shipments

### Agent Panel
- Branch-specific dashboard
- Create new shipments for their branch
- View shipments (from/to their city only)
- Download branch reports
- Send email notifications

### Customer/User Panel
- User registration and login
- Track shipments by consignment number
- View tracking history with timeline
- View shipment details
- Print tracking information

## Technologies Used

- **Backend:** Core PHP 7.4+
- **Database:** MySQL/MariaDB
- **Frontend:** HTML5, CSS3, Bootstrap 5.3, jQuery
- **Icons:** Font Awesome 6.4
- **DataTables:** For advanced table features
- **Email:** PHPMailer for sending notifications

## Installation Steps

### 1. Prerequisites
- Apache/Nginx web server
- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.2+
- Composer (for PHPMailer)

### 2. Database Setup

1. Import the SQL file:
```bash
mysql -u root -p
CREATE DATABASE courier_management_system;
USE courier_management_system;
SOURCE path/to/courier_management_system.sql;
```

2. The database includes:
   - Pre-configured admin account (username: `admin`, password: `admin123`)
   - Sample courier types and companies
   - All required tables and stored procedures

### 3. Install Dependencies

Navigate to the project directory and install PHPMailer:

```bash
cd courier_system
composer require phpmailer/phpmailer
```

### 4. Configure Database Connection

Edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_username');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'courier_management_system');
```

### 5. Configure Email Settings

Edit `config/email.php`:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_FROM_EMAIL', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'Swift Courier Services');
```

**Note for Gmail:**
- Enable 2-Factor Authentication
- Generate an App Password (Google Account → Security → App Passwords)
- Use the App Password instead of your regular password

### 6. Set Permissions

```bash
chmod 755 courier_system
chmod 644 courier_system/config/*.php
```

### 7. Access the Application

Open your browser and navigate to:
```
http://localhost/courier_system/
```

## Default Login Credentials

### Admin
- **URL:** `http://localhost/courier_system/admin/login.php`
- **Username:** admin
- **Password:** admin123

### Agent
First create an agent account from the admin panel.

### Customer
Register through the customer registration page.

## Directory Structure

```
courier_system/
├── admin/                  # Admin panel files
│   ├── login.php
│   ├── dashboard.php
│   ├── new_shipment.php
│   ├── view_shipments.php
│   ├── create_agent.php
│   ├── reports.php
│   └── ...
├── agent/                  # Agent panel files
│   ├── login.php
│   ├── dashboard.php
│   └── ...
├── user/                   # Customer panel files
│   ├── register.php
│   ├── login.php
│   ├── track.php
│   └── ...
├── config/                 # Configuration files
│   ├── database.php
│   └── email.php
├── includes/               # Common includes
│   ├── functions.php
│   ├── admin_header.php
│   ├── admin_footer.php
│   └── agent_header.php
├── assets/                 # Static assets
│   ├── css/
│   ├── js/
│   └── images/
├── vendor/                 # Composer dependencies
├── index.php              # Home page
├── composer.json
└── README.md
```

## Key Features Explained

### Email Notifications
The system uses PHPMailer to send email notifications for:
- Shipment booking confirmation
- Status updates (In Transit, Out for Delivery, Delivered)
- Delivery notifications to receivers

### Consignment Number Format
Auto-generated format: `CN + YYYYMMDD + 6-digit sequential number`
Example: `CN20260212000001`

### Pricing Calculation
- Base price per courier type
- Weight-based charges (price per kg)
- Packing charges (5% of freight)
- Insurance (1% of declared value)
- Tax/GST (configurable, default 18%)

### Reports
Download shipment reports in Excel format:
- Date-wise reports
- City-wise reports
- Complete shipment list

### Access Control
- Admin: Full access to all features
- Agent: Branch-specific access (only their city)
- Customer: Can only track their shipments

## Security Features

- Password hashing using MD5 (Note: Consider upgrading to bcrypt)
- SQL injection prevention using prepared statements
- Input sanitization
- Session-based authentication
- Activity logging

## Customization

### Adding Courier Types
Access the database and insert into `courier_types` table:
```sql
INSERT INTO courier_types (type_name, description, base_price, price_per_kg) 
VALUES ('Super Express', '4-hour delivery', 500.00, 100.00, 1);
```

### Adding Courier Companies
```sql
INSERT INTO courier_companies (company_name, company_code, contact_number, email) 
VALUES ('ABC Courier', 'ABC', '1800-123-456', 'support@abc.com', 1);
```

### Modifying Tax Rate
Update in `system_settings` table:
```sql
UPDATE system_settings SET setting_value = '18' WHERE setting_key = 'tax_percentage';
```

## Troubleshooting

### Email not sending
1. Check SMTP credentials in `config/email.php`
2. Ensure port 587 is open
3. For Gmail, use App Password
4. Check `error_log` for detailed errors

### Database connection failed
1. Verify credentials in `config/database.php`
2. Ensure MySQL service is running
3. Check if database exists

### Permission denied errors
```bash
chmod -R 755 courier_system/
```

## Browser Support

- Chrome (recommended)
- Firefox
- Safari
- Edge
- Opera

## Mobile Responsive

All pages are fully responsive and work on:
- Desktop (1920px+)
- Laptop (1366px)
- Tablet (768px)
- Mobile (320px+)

## Future Enhancements

- SMS integration
- Payment gateway integration
- Barcode/QR code generation
- Driver app for delivery tracking
- API for third-party integration
- Advanced analytics dashboard
- Multi-language support

## Support

For issues and questions:
- Email: support@swiftcourier.com
- Phone: 1800-COURIER

## License

This project is proprietary software. All rights reserved.

## Credits

Developed using:
- Bootstrap 5.3
- Font Awesome 6.4
- jQuery 3.6
- DataTables 1.13
- PHPMailer

---

**Version:** 1.0.0  
**Last Updated:** February 2026
