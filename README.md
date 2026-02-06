# Technova IT Solutions - Complete Documentation

## 📋 Quick Start
- **Form URL:** `http://localhost/technova/contactus.html`
- **Admin Panel:** `http://localhost/technova/admin-messages-view.php`
- **Diagnostics:** `http://localhost/technova/troubleshoot-form.php`

---

## 🛠️ Contact Form System

### Files Structure
```
Core Application:
├── index.html                 - Main website homepage
├── contactus.html            - Contact form page
├── contact.php               - Form handler (PHP)
├── form-handler.js           - Client-side validation (JavaScript)
├── admin-messages-view.php   - Admin message dashboard
├── config.php                - Database & email configuration
├── db-setup.sql              - Database schema (run once)
└── troubleshoot-form.php     - Diagnostics tool

Supporting Files:
├── style.css                 - Website styling
├── script.js                 - Navigation scripts
├── verify-contact-form.php   - Alternative verification tool
├── verify-setup.php          - Setup validator
└── logs/                     - Error logging directory
```

---

## 🚀 Deployment & Setup

### Local Setup (XAMPP)
1. Start Apache and MySQL in XAMPP Control Panel
2. Import `db-setup.sql` into phpMyAdmin
3. Access form at: `http://localhost/technova/contactus.html`

### Configuration
Edit `config.php` with your settings:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'technova_db');
define('ADMIN_EMAIL', 'admin@technova.com');
define('APP_EMAIL', 'contact@technova.com');
```

### Live Server Setup
1. Upload all core files (exclude logs/, .env)
2. Update `config.php` with live database credentials
3. Run `db-setup.sql` on live database
4. Visit `troubleshoot-form.php` to verify setup
5. Test form submission from `contactus.html`

---

## 📊 Database Schema

**Table: contacts**
```sql
- id (INT, AUTO_INCREMENT, PRIMARY KEY)
- name (VARCHAR 100)
- email (VARCHAR 100)
- phone (VARCHAR 20)
- subject (VARCHAR 200)
- service (VARCHAR 100)
- message (LONGTEXT)
- ip_address (VARCHAR 45)
- created_at (TIMESTAMP)
- status (ENUM: new, read, replied, closed)
- reply_message (LONGTEXT)
- replied_at (TIMESTAMP)

Indexes: email, created_at, status
```

---

## 🔒 Security Features

- ✅ SQL Injection Prevention (Prepared Statements)
- ✅ XSS Protection (HTML Escaping)
- ✅ Form Validation (Client + Server)
- ✅ CORS Headers (Configured)
- ✅ Error Logging (No sensitive data)
- ✅ Email Notifications (User + Admin)

---

## 📧 Email Configuration

### User Confirmation Email
- Sent to: User's email address
- Subject: "We received your message - Technova IT Solutions"
- Template: HTML formatted with company branding

### Admin Notification Email
- Sent to: Admin email (configured in `config.php`)
- Subject: "New Contact Form Submission - [Subject]"
- Template: Detailed table with all submission details

---

## 🧪 Testing & Validation

### Browser Testing
1. Open: `http://localhost/technova/contactus.html`
2. Fill all required fields
3. Check browser console (F12) for errors
4. Submit and verify success message
5. Check inbox for confirmation emails

### Automated Diagnostics
Visit `http://localhost/technova/troubleshoot-form.php` to check:
- ✓ PHP version & Apache setup
- ✓ Database connection & table existence
- ✓ File permissions (logs directory)
- ✓ Mail function availability
- ✓ Form handler connectivity

### Manual Testing
```bash
# Test form submission via curl
curl -X POST \
  -F "name=Test User" \
  -F "email=test@example.com" \
  -F "subject=Test Subject" \
  -F "message=This is a test message" \
  -F "terms=on" \
  http://localhost/technova/contact.php
```

---

## 👥 Admin Panel

### Access & Authentication
The admin panel is **protected by login authentication**:

1. **Login Page:** `http://localhost/technova/admin-login.php`
   - **Default Username:** `admin`
   - **Default Password:** `admin@2026`
   - **⚠️ IMPORTANT:** Change credentials before going live!

2. **Admin Dashboard:** `http://localhost/technova/admin-messages-view.php`
   - Auto-redirects to login if not authenticated
   - Session expires after 30 minutes of inactivity
   - Login attempts are logged for security

3. **Logout:** Click the "Logout" button in top-right corner

### Security Features
- ✅ Session-based authentication
- ✅ Login attempt tracking (max 5 attempts)
- ✅ 30-minute session timeout
- ✅ All login/logout attempts logged
- ✅ Secure password storage (change default password!)

### Features
- View all contact submissions
- Filter by status (new, read, replied, closed)
- Search by name/email/subject
- Mark messages as read/replied/closed
- Add admin replies to messages
- Delete submissions
- View statistics (total, new, pending)
- Current user info displayed

### Changing Admin Credentials
Edit `admin-login.php` and update these lines:
```php
$ADMIN_USERNAME = 'admin';        // Change username
$ADMIN_PASSWORD = 'admin@2026';   // Change password (use strong password!)
```

Or use environment variables in production (see `.env.example`).

---

## 🐛 Troubleshooting

### Form Not Submitting
**Issue:** "Could not reach the server" error
- **Check:** Open page via `http://localhost/` not `file://`
- **Fix:** Use XAMPP/local server to serve the files

### Cannot Access Admin Panel
**Issue:** Admin page shows login page
- **Check:** You must login first at `admin-login.php`
- **Fix:** Use default credentials: username=`admin`, password=`admin@2026`
- **Note:** If locked out, clear browser cookies

### Database Connection Failed
**Issue:** Form shows database error
- **Check:** Database credentials in `config.php`
- **Fix:** Verify database exists and user has permissions
- **Run:** `troubleshoot-form.php` for automated diagnosis

### Emails Not Sending
**Issue:** Form submits but no email received
- **Check:** PHP mail() function availability
- **Fix:** Configure SMTP in hosting panel or PHP
- **Note:** Check spam folder first

### Admin Panel Not Loading
**Issue:** Admin page shows error
- **Check:** Database connection working
- **Check:** Authentication session valid (not expired)
- **Fix:** Login again at `admin-login.php`
- **Run:** `db-setup.sql` if missing

---

## 📝 Form Fields

| Field | Type | Required | Validation |
|-------|------|----------|-----------|
| Name | Text | Yes | Min 2 chars |
| Email | Email | Yes | Valid email format |
| Phone | Tel | No | Optional, format checked |
| Subject | Text | Yes | Min 3 chars |
| Service | Select | No | Dropdown options |
| Message | Textarea | Yes | 10-5000 chars |
| Terms | Checkbox | Yes | Must accept |

---

## 🔄 Form Submission Flow

1. **User submits form** → Client-side validation (form-handler.js)
2. **Fetch POST to contact.php** → Server-side validation
3. **Database insertion** → Prepared statement saves data
4. **Email sent** → Confirmation to user + notification to admin
5. **JSON response** → Form shows success/error message
6. **Admin views** → Messages appear in admin-messages-view.php

---

## 📱 Responsive Design

All pages are mobile-responsive:
- ✓ Works on desktop, tablet, mobile
- ✓ Touch-friendly form fields
- ✓ Readable on all screen sizes
- ✓ Fast loading on slow connections

---

## 🔐 File Permissions

Important: Ensure correct permissions on live server:
```bash
# Logs directory must be writable
chmod 755 logs/

# Config file should be readable (not world-writable)
chmod 644 config.php

# Database file (if SQLite) should be writable
chmod 644 database.db
```

---

## 📞 Support & Maintenance

### Regular Checks
- Monitor `logs/` for errors (daily)
- Review admin panel for new messages (daily)
- Check email delivery (weekly)
- Review contact statistics (monthly)

### Backups
- Back up database regularly
- Archive contact submissions monthly
- Keep config.php secure

### Updates
- Keep PHP version current
- Update MySQL/MariaDB
- Test after any server updates
- Monitor form success rate

---

## 🎯 Next Steps

1. **Deploy to Live Server**
   - Upload files via FTP
   - Configure `config.php`
   - Run `db-setup.sql`

2. **Test on Live Server**
   - Submit test form
   - Check admin panel
   - Verify emails
   - Run diagnostics

3. **Monitor Performance**
   - Track success rate
   - Review error logs
   - Check email delivery
   - Collect analytics

---

## 📄 Related Files

- `db-setup.sql` - Database schema & initial setup
- `sql-queries.sql` - Useful SQL queries
- `.env` / `.env.example` - Environment variables
- `server.js` - Node.js development server (optional)

---

## ✅ Final Checklist

Before going live:
- [ ] All fields validated correctly
- [ ] Database connection tested
- [ ] Emails configured & tested
- [ ] Admin panel accessible
- [ ] Diagnostics page passes all checks
- [ ] CORS headers configured
- [ ] Error logging working
- [ ] File permissions set correctly
- [ ] Backup created
- [ ] Team trained on admin panel

---

**Version:** 1.0  
**Last Updated:** February 5, 2026  
**Status:** ✅ Production Ready

For questions or issues, refer to troubleshoot-form.php or check the logs/ directory for detailed error messages.
