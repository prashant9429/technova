# Email Configuration Guide for Technova Admin Panel

## Current Issue
Email sending is not working because:
- Windows XAMPP doesn't have a built-in SMTP mail service
- PHP's `mail()` function requires sendmail or an SMTP relay
- The localhost mail server is not configured

## Solution Options

### Option 1: Using Gmail SMTP (Recommended for Development)

1. **Create a Gmail App Password:**
   - Go to https://myaccount.google.com/apppasswords
   - Select "Mail" and "Windows Computer"
   - Copy the 16-character password

2. **Update `email-config.php`:**
   ```php
   define('SMTP_HOST', 'smtp.gmail.com');
   define('SMTP_PORT', 587);
   define('SMTP_USERNAME', 'your-email@gmail.com');
   define('SMTP_PASSWORD', 'your-16-char-app-password');
   define('SMTP_FROM_EMAIL', 'your-email@gmail.com');
   ```

3. **Enable Less Secure App Access (if not using App Passwords):**
   - https://myaccount.google.com/lesssecureapps

### Option 2: Using SendGrid (Recommended for Production)

1. **Sign up at SendGrid:** https://sendgrid.com
2. **Get your API key**
3. **Use SendGrid SMTP:**
   ```php
   define('SMTP_HOST', 'smtp.sendgrid.net');
   define('SMTP_PORT', 587);
   define('SMTP_USERNAME', 'apikey');
   define('SMTP_PASSWORD', 'your-sendgrid-api-key');
   ```

### Option 3: Using Your Domain's Mail Server

If you have hosting with cPanel, etc:
```php
define('SMTP_HOST', 'mail.yourdomain.com');
define('SMTP_PORT', 587); // or 465 for SSL
define('SMTP_USERNAME', 'your-email@yourdomain.com');
define('SMTP_PASSWORD', 'your-email-password');
```

### Option 4: Testing with Mock Email (Development Only)

For testing purposes, emails can be saved to a file instead of sending:

In `admin-messages-view.php`, modify the send_email action to log emails to a file:
```php
// Save email to file for testing
file_put_contents('logs/email-' . date('Y-m-d-H-i-s') . '.txt', 
    "To: $to\nSubject: $email_subject\n\n" . strip_tags($html_body));
```

## How to Configure for Your Setup

1. **Edit `email-config.php`** in the root directory
2. **Enter your SMTP credentials**
3. **Test by sending an email from the admin panel**
4. **Check the Firebase logs if there are issues**

## For Contact Form Emails

The contact form in `contact.php` also uses PHP's mail() function. Apply the same configuration there.

## Troubleshooting

### "Cannot connect to SMTP"
- Check SMTP host and port are correct
- Ensure firewall isn't blocking port 587 or 465
- Try with a different SMTP provider

### "Authentication failed"
- Verify username and password are correct
- Check if you're using App Password (for Gmail)
- Ensure the email account allows SMTP access

### Still not working?
- Check XAMPP error logs: `C:\xampp\apache\logs\error.log`
- Check PHP error logs: `C:\xampp\php\logs\php_error.log`
- Use a mail testing service like Mailtrap.io

## Quick Test

Run this to test your email configuration:
```bash
C:\xampp\php\php.exe -r "
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'test@gmail.com');
define('SMTP_PASSWORD', 'password');
mail('recipient@example.com', 'Test', 'This is a test', 'From: sender@gmail.com');
echo 'Mail sent!';
"
```

## Next Steps

1. Choose your SMTP provider (Gmail, SendGrid, or your hosting provider)
2. Get your credentials
3. Update `email-config.php`
4. Test by sending a message to a customer
5. Check if email arrives in their inbox

For production deployment, always use a reliable email service like SendGrid or your hosting provider's mail service.
