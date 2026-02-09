# Secure Login, Registration, and User Data System

A production-ready authentication system with modern security practices and minimalist design.

## Features

### Security Features
- **Password Hashing**: Bcrypt with cost factor 12
- **CSRF Protection**: Token-based CSRF prevention
- **Session Security**: Secure session management with regeneration
- **Brute Force Protection**: Account lockout after 5 failed attempts (15 minutes)
- **SQL Injection Prevention**: PDO prepared statements
- **XSS Protection**: Input sanitization and output encoding
- **Rate Limiting**: API request throttling
- **Security Logging**: Comprehensive audit trail
- **Password Requirements**: Strong password policy enforcement

### User Features
- User registration with validation
- Secure login/logout
- User dashboard with account information
- Security activity log
- Password strength indicator
- Session timeout protection

### Design Features
- Minimalist, modern interface
- Dark theme with high contrast
- Responsive design
- Smooth animations
- Custom typography (Archivo + JetBrains Mono)
- Accessible form controls

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- mod_rewrite enabled (for Apache)

### Setup Steps

1. **Clone/Download the project**
   ```bash
   # Extract files to your web server directory
   # Example: /var/www/html/secure-auth
   ```

2. **Configure Database**
   ```bash
   # Import the database schema
   mysql -u root -p < database/schema.sql
   ```

3. **Update Database Configuration**
   Edit `config/database.php` with your database credentials:
   ```php
   private $host = 'localhost';
   private $db_name = 'secure_auth_system';
   private $username = 'your_username';
   private $password = 'your_password';
   ```

4. **Set File Permissions**
   ```bash
   # For Linux/Unix systems
   chmod 755 /path/to/project
   chmod 644 /path/to/project/*.php
   chmod 644 /path/to/project/assets/css/*.css
   chmod 644 /path/to/project/assets/js/*.js
   ```

5. **Configure Web Server**

   **Apache (.htaccess)**
   ```apache
   RewriteEngine On
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteCond %{REQUEST_FILENAME} !-d
   RewriteRule ^(.*)$ index.html [L]
   ```

   **Nginx**
   ```nginx
   location / {
       try_files $uri $uri/ /index.html;
   }
   
   location ~ \.php$ {
       fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
       fastcgi_index index.php;
       include fastcgi_params;
   }
   ```

6. **Test Installation**
   - Navigate to `http://your-domain/`
   - Default admin credentials:
     - Username: `admin`
     - Password: `Admin@123`
   - **IMPORTANT**: Change the admin password immediately!

## Project Structure

```
secure-auth-system/
├── api/
│   ├── auth.php           # Authentication API endpoint
│   └── get_csrf.php       # CSRF token generator
├── assets/
│   ├── css/
│   │   └── style.css      # Application styles
│   └── js/
│       └── app.js         # Frontend logic
├── config/
│   └── database.php       # Database configuration
├── database/
│   └── schema.sql         # Database schema
├── includes/
│   └── SessionManager.php # Session management
├── models/
│   └── User.php           # User model
└── index.html             # Main application page
```

## Database Schema

### users
- `id`: Primary key
- `username`: Unique username (3-50 chars)
- `email`: Unique email address
- `password`: Bcrypt hashed password
- `full_name`: User's full name
- `created_at`: Registration timestamp
- `last_login`: Last successful login
- `login_attempts`: Failed login counter
- `account_locked_until`: Lock expiration time
- `is_active`: Account status flag

### security_logs
- `id`: Primary key
- `user_id`: Foreign key to users
- `event_type`: Type of event (login, registration, etc.)
- `description`: Event description
- `ip_address`: Client IP address
- `user_agent`: Browser/client information
- `created_at`: Event timestamp

## API Documentation

### Authentication Endpoint
**URL**: `/api/auth.php`
**Method**: `POST`
**Content-Type**: `application/json`

#### Register User
```json
{
    "action": "register",
    "csrf_token": "token_here",
    "username": "johndoe",
    "email": "john@example.com",
    "password": "SecurePass123!",
    "full_name": "John Doe"
}
```

**Response**:
```json
{
    "success": true,
    "message": "Registration successful",
    "user_id": 1
}
```

#### Login
```json
{
    "action": "login",
    "csrf_token": "token_here",
    "username": "johndoe",
    "password": "SecurePass123!"
}
```

**Response**:
```json
{
    "success": true,
    "message": "Login successful",
    "user": {
        "id": 1,
        "username": "johndoe",
        "email": "john@example.com",
        "full_name": "John Doe"
    }
}
```

#### Logout
```json
{
    "action": "logout",
    "csrf_token": "token_here"
}
```

#### Check Session
```json
{
    "action": "check_session",
    "csrf_token": "token_here"
}
```

#### Get Security Logs
```json
{
    "action": "get_security_logs",
    "csrf_token": "token_here"
}
```

## Security Implementation Details

### 1. Password Security
- **Hashing Algorithm**: Bcrypt (PASSWORD_BCRYPT)
- **Cost Factor**: 12 (configurable)
- **Requirements**:
  - Minimum 8 characters
  - At least 1 uppercase letter
  - At least 1 lowercase letter
  - At least 1 number
  - At least 1 special character

### 2. Session Security
- **HTTPOnly Cookies**: Prevents JavaScript access
- **SameSite**: Set to 'Strict'
- **Session Regeneration**: On login and periodically (5 min)
- **Session Timeout**: 1 hour of inactivity
- **Session Fixation Prevention**: ID regeneration

### 3. CSRF Protection
- Token generated per session
- Token verified on all state-changing operations
- Tokens stored in session, not cookies
- Hash comparison using `hash_equals()`

### 4. SQL Injection Prevention
- PDO with prepared statements
- No string concatenation in queries
- Parameterized queries for all user input
- Error mode set to exception

### 5. XSS Prevention
- Input sanitization using `htmlspecialchars()`
- `strip_tags()` for HTML removal
- Content-Type headers set correctly
- X-XSS-Protection header enabled

### 6. Brute Force Protection
- Login attempt tracking per user
- Account lockout after 5 failed attempts
- 15-minute lockout duration
- Automatic unlock after timeout
- Failed attempts logged

### 7. Rate Limiting
- Maximum 10 API requests per minute per session
- Request timestamps tracked in session
- Old requests cleaned automatically
- 429 status code on limit exceeded

### 8. Security Headers
```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
X-XSS-Protection: 1; mode=block
```

### 9. Input Validation
- Server-side validation for all inputs
- Client-side validation for UX
- Email format validation
- Username character whitelist
- Password complexity requirements

### 10. Audit Logging
- All authentication events logged
- IP address tracking
- User agent recording
- Timestamp for each event
- Failed login attempt logging

## Password Requirements

Users must create passwords that meet these criteria:
- Minimum 8 characters long
- Contains at least one uppercase letter (A-Z)
- Contains at least one lowercase letter (a-z)
- Contains at least one number (0-9)
- Contains at least one special character (!@#$%^&*)

## Customization

### Changing Security Constants
Edit `models/User.php`:
```php
const MAX_LOGIN_ATTEMPTS = 5;        // Maximum failed logins
const LOCKOUT_TIME = 900;             // Lockout duration (seconds)
const PASSWORD_MIN_LENGTH = 8;        // Minimum password length
```

Edit `includes/SessionManager.php`:
```php
const SESSION_LIFETIME = 3600;                 // Session timeout (seconds)
const SESSION_REGENERATE_INTERVAL = 300;       // ID regeneration interval
```

### Styling
Edit `assets/css/style.css` to customize:
- Colors (CSS variables in `:root`)
- Typography
- Spacing
- Animations

### Branding
- Update page title in `index.html`
- Modify authentication headers
- Change color scheme in CSS

## Testing

### Test Accounts
After installation, you can create test accounts or use:
- Username: `admin`
- Password: `Admin@123`

### Security Testing Checklist
- [ ] SQL injection attempts fail
- [ ] XSS attempts are sanitized
- [ ] CSRF tokens are validated
- [ ] Brute force protection activates
- [ ] Session timeout works
- [ ] Password requirements enforced
- [ ] Rate limiting functions
- [ ] Security logs are created

## Troubleshooting

### Database Connection Issues
1. Verify MySQL service is running
2. Check database credentials in `config/database.php`
3. Ensure database exists and schema is imported
4. Check MySQL user permissions

### Session Issues
1. Verify PHP session configuration
2. Check session directory permissions
3. Ensure cookies are enabled in browser
4. Clear browser cache and cookies

### CSRF Token Errors
1. Clear browser cookies
2. Reload the page to get new token
3. Check browser console for errors
4. Verify session is working

### Login Failures
1. Check account is not locked
2. Wait 15 minutes if locked
3. Verify password meets requirements
4. Check security logs for details

## Production Deployment

### Pre-Deployment Checklist
- [ ] Change default admin password
- [ ] Update database credentials
- [ ] Enable HTTPS (set cookie_secure = 1)
- [ ] Configure proper file permissions
- [ ] Set up database backups
- [ ] Configure error logging
- [ ] Set display_errors = Off in php.ini
- [ ] Enable firewall rules
- [ ] Set up monitoring/alerts

### Security Recommendations
1. Use HTTPS in production
2. Keep PHP and MySQL updated
3. Regular security audits
4. Monitor security logs
5. Implement backup strategy
6. Use strong database passwords
7. Restrict database access
8. Keep software dependencies updated

## Browser Support
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## License
This project is provided as-is for educational and commercial use.

## Support
For issues or questions, please check:
1. This documentation
2. Security logs (`security_logs` table)
3. PHP error logs
4. Browser console for client errors
