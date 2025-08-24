# WiFi CCTV Advanced - Pure PHP System

A complete, framework-free PHP system for managing WiFi and CCTV network infrastructure. No build steps, no dependencies, just pure PHP that works anywhere.

## ✨ Features

- **Pure PHP** - No frameworks, no build steps, no dependencies
- **Modern UI** - Beautiful interface using Tailwind CSS (CDN)
- **Role-based Access Control** - Admin, Super Admin, and User roles
- **Equipment Management** - Full CRUD for network infrastructure
- **User Management** - Add, edit, and manage system users
- **Reports & Analytics** - Equipment statistics and export options
- **Responsive Design** - Works on desktop, tablet, and mobile
- **Session-based Authentication** - Secure login/logout system

## 🚀 Quick Start

### 1. Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB 10.2+)
- Web server (Apache/Nginx) or XAMPP/WAMP

### 2. Setup
1. **Copy files** to your web server directory
2. **Create database** and import schema:
   ```sql
   mysql -u root -p
   CREATE DATABASE wifi_cctv_advanced;
   USE wifi_cctv_advanced;
   source database/schema.sql;
   ```
3. **Configure database** in `config/database.php`
4. **Access the system** at `http://your-domain/new_system/`

### 3. Default Login
- **Email:** `admin@example.com`
- **Password:** `admin123`

## 📁 File Structure

```
new_system/
├── config/
│   └── database.php          # Database connection
├── includes/
│   └── functions.php         # All system functions
├── pages/                    # Page content
│   ├── dashboard.php         # Dashboard page
│   ├── equipment.php         # Equipment management
│   ├── users.php            # User management
│   └── reports.php          # Reports & analytics
├── database/
│   └── schema.sql           # Database schema
├── index.php                # Main application
├── login.php                # Login page
├── logout.php               # Logout handler
└── README.md                # This file
```

## 🔧 Configuration

### Database Settings
Edit `config/database.php`:
```php
private $host = "localhost";
private $db_name = "wifi_cctv_advanced";
private $username = "your_username";
private $password = "your_password";
```

### Customization
- **Colors:** Modify Tailwind classes in the PHP files
- **Logo:** Replace the WiFi icon with your own
- **Branding:** Update titles and descriptions

## 🎯 System Pages

### Dashboard
- Equipment count statistics
- User count
- Equipment by type breakdown
- Recent equipment activity
- Quick action buttons

### Equipment Management
- List all equipment with search
- Add new equipment
- Edit existing equipment
- Delete equipment (admin only)
- Equipment details and specifications

### User Management
- List all users
- Add new users
- Edit user roles
- Delete users (admin only)
- Role-based permissions

### Reports & Analytics
- Equipment distribution charts
- Statistical summaries
- Export to CSV
- Print reports
- Recent activity timeline

## 🛡️ Security Features

- **Password Hashing** - Uses PHP's built-in `password_hash()`
- **SQL Injection Prevention** - Prepared statements throughout
- **XSS Protection** - Input sanitization with `htmlspecialchars()`
- **Session Management** - Secure PHP sessions
- **Role-based Access Control** - Different permissions per role
- **Input Validation** - Server-side validation for all forms

## 📱 Responsive Design

- **Mobile-first** approach
- **Tailwind CSS** for styling (loaded via CDN)
- **Font Awesome** icons (loaded via CDN)
- **Flexible layouts** that adapt to screen size

## 🚀 Deployment

### Local Development
1. Use XAMPP, WAMP, or similar
2. Place files in `htdocs` folder
3. Access via `http://localhost/new_system/`

### Production Server
1. Upload all files to your web server
2. Configure database connection
3. Set proper file permissions
4. Access via your domain

### Shared Hosting
1. Upload via FTP/cPanel
2. Create MySQL database
3. Import schema
4. Update database config
5. Ready to use!

## 🔄 No Build Process

- **Zero dependencies** - Just PHP and MySQL
- **No npm install** - Everything loads from CDN
- **No build commands** - Edit and refresh
- **Instant deployment** - Copy files and go

## 🎨 Customization

### Adding New Pages
1. Create new file in `pages/` folder
2. Add navigation link in `index.php`
3. Include your page logic

### Adding New Features
1. Add functions to `includes/functions.php`
2. Create database tables if needed
3. Build UI in your page files

### Styling Changes
- Modify Tailwind classes directly in PHP files
- Add custom CSS if needed
- Update color schemes and layouts

## 🐛 Troubleshooting

### Common Issues
1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running

2. **Page Not Found**
   - Check file permissions
   - Verify .htaccess configuration

3. **Login Issues**
   - Clear browser cookies
   - Check database for user records

### Debug Mode
Add this to any PHP file for debugging:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📈 Performance

- **Lightweight** - No heavy frameworks
- **Fast Loading** - Minimal server processing
- **Efficient Queries** - Optimized database queries
- **CDN Resources** - External libraries load quickly

## 🔮 Future Enhancements

- **Image Upload** - Equipment photo management
- **Advanced Search** - Filter and sort equipment
- **API Endpoints** - REST API for mobile apps
- **Email Notifications** - System alerts and reports
- **Backup System** - Automated database backups

## 📞 Support

This is a self-contained system. For issues:
1. Check the troubleshooting section
2. Verify database connectivity
3. Check PHP error logs
4. Ensure all files are uploaded correctly

## 📄 License

This system is provided as-is for educational and commercial use. Modify and distribute as needed.

---

**Built with ❤️ using pure PHP - Simple, Fast, Reliable**
