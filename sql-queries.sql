-- ============================================================================
-- TECHNOVA IT SOLUTIONS - SQL QUERIES
-- Admin Users & Contacts Management Queries
-- ============================================================================

USE technova_db;

-- ============================================================================
-- ADMIN USERS QUERIES
-- ============================================================================

-- 1. Create a new admin user (with hashed password)
INSERT INTO admin_users (username, email, password_hash, role, is_active) 
VALUES ('admin1', 'admin@technova.com', SHA2('password123', 256), 'admin', TRUE);

-- 2. Get all active admin users
SELECT id, username, email, role, created_at, is_active 
FROM admin_users 
WHERE is_active = TRUE 
ORDER BY created_at DESC;

-- 3. Get admin user by username (for login)
SELECT id, username, email, password_hash, role, is_active 
FROM admin_users 
WHERE username = 'admin1' AND is_active = TRUE 
LIMIT 1;

-- 4. Get admin user by email
SELECT id, username, email, role, is_active 
FROM admin_users 
WHERE email = 'admin@technova.com' 
LIMIT 1;

-- 5. Update admin password
UPDATE admin_users 
SET password_hash = SHA2('newpassword123', 256), updated_at = CURRENT_TIMESTAMP 
WHERE id = 1;

-- 6. Change admin role
UPDATE admin_users 
SET role = 'admin', updated_at = CURRENT_TIMESTAMP 
WHERE username = 'admin1';

-- 7. Deactivate admin user
UPDATE admin_users 
SET is_active = FALSE, updated_at = CURRENT_TIMESTAMP 
WHERE id = 1;

-- 8. Delete admin user
DELETE FROM admin_users 
WHERE id = 1;

-- 9. Count total admin users
SELECT COUNT(*) as total_admins 
FROM admin_users 
WHERE is_active = TRUE;

-- 10. List all admin users with their role
SELECT id, username, email, role, created_at 
FROM admin_users 
ORDER BY role, created_at DESC;

-- ============================================================================
-- CONTACTS QUERIES
-- ============================================================================

-- 1. Get all contacts (with pagination)
SELECT id, name, email, phone, subject, service, status, created_at 
FROM contacts 
ORDER BY created_at DESC 
LIMIT 10 OFFSET 0;

-- 2. Get new/unread contacts
SELECT id, name, email, phone, subject, service, created_at 
FROM contacts 
WHERE status = 'new' 
ORDER BY created_at DESC;

-- 3. Get contacts by status
SELECT id, name, email, phone, subject, service, status, created_at 
FROM contacts 
WHERE status = 'replied' 
ORDER BY created_at DESC;

-- 4. Get contact detail by ID
SELECT * 
FROM contacts 
WHERE id = 1;

-- 5. Get contacts by email
SELECT id, name, email, phone, subject, service, status, created_at 
FROM contacts 
WHERE email = 'customer@example.com' 
ORDER BY created_at DESC;

-- 6. Get contacts by service type
SELECT id, name, email, phone, subject, service, status, created_at 
FROM contacts 
WHERE service = 'Web Development' 
ORDER BY created_at DESC;

-- 7. Get contacts within date range
SELECT id, name, email, phone, subject, service, status, created_at 
FROM contacts 
WHERE created_at BETWEEN '2026-01-01' AND '2026-12-31' 
ORDER BY created_at DESC;

-- 8. Update contact status to 'read'
UPDATE contacts 
SET status = 'read' 
WHERE id = 1;

-- 9. Mark contact as replied
UPDATE contacts 
SET status = 'replied', reply_message = 'Thank you for your inquiry...', replied_at = CURRENT_TIMESTAMP 
WHERE id = 1;

-- 10. Mark contact as closed
UPDATE contacts 
SET status = 'closed' 
WHERE id = 1;

-- 11. Add reply message to contact
UPDATE contacts 
SET reply_message = 'Your detailed response here...', replied_at = CURRENT_TIMESTAMP, status = 'replied' 
WHERE id = 1;

-- 12. Delete contact
DELETE FROM contacts 
WHERE id = 1;

-- 13. Delete all closed contacts
DELETE FROM contacts 
WHERE status = 'closed';

-- ============================================================================
-- STATISTICS & ANALYTICS QUERIES
-- ============================================================================

-- 1. Count contacts by status
SELECT status, COUNT(*) as count 
FROM contacts 
GROUP BY status 
ORDER BY count DESC;

-- 2. Count new/unread contacts
SELECT COUNT(*) as new_contacts 
FROM contacts 
WHERE status = 'new';

-- 3. Count replied contacts
SELECT COUNT(*) as replied_contacts 
FROM contacts 
WHERE status = 'replied';

-- 4. Count closed contacts
SELECT COUNT(*) as closed_contacts 
FROM contacts 
WHERE status = 'closed';

-- 5. Count total contacts
SELECT COUNT(*) as total_contacts 
FROM contacts;

-- 6. Contacts by service type
SELECT service, COUNT(*) as count 
FROM contacts 
GROUP BY service 
ORDER BY count DESC;

-- 7. Contacts per day (last 30 days)
SELECT DATE(created_at) as date, COUNT(*) as count 
FROM contacts 
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
GROUP BY DATE(created_at) 
ORDER BY date DESC;

-- 8. Average response time (days)
SELECT 
    AVG(DATEDIFF(replied_at, created_at)) as avg_response_days,
    MIN(DATEDIFF(replied_at, created_at)) as min_response_days,
    MAX(DATEDIFF(replied_at, created_at)) as max_response_days
FROM contacts 
WHERE status = 'replied' AND replied_at IS NOT NULL;

-- 9. Most recent 5 contacts
SELECT id, name, email, subject, service, status, created_at 
FROM contacts 
ORDER BY created_at DESC 
LIMIT 5;

-- 10. Contacts requiring attention (new + not replied)
SELECT id, name, email, phone, subject, service, created_at 
FROM contacts 
WHERE status = 'new' OR (status = 'read' AND replied_at IS NULL) 
ORDER BY created_at ASC;

-- ============================================================================
-- USEFUL BULK OPERATIONS
-- ============================================================================

-- 1. Mark all 'read' contacts without reply as needing attention
UPDATE contacts 
SET status = 'new' 
WHERE status = 'read' AND replied_at IS NULL;

-- 2. Auto-close old contacts (not replied after 30 days)
UPDATE contacts 
SET status = 'closed' 
WHERE status != 'replied' AND created_at <= DATE_SUB(NOW(), INTERVAL 30 DAY);

-- 3. Clear old messages (older than 90 days)
DELETE FROM contacts 
WHERE status = 'closed' AND created_at <= DATE_SUB(NOW(), INTERVAL 90 DAY);

-- 4. Count messages by IP address (spam detection)
SELECT ip_address, COUNT(*) as message_count, GROUP_CONCAT(name) as names 
FROM contacts 
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) 
GROUP BY ip_address 
HAVING COUNT(*) > 5 
ORDER BY message_count DESC;

-- 5. Find duplicate emails
SELECT email, COUNT(*) as count, GROUP_CONCAT(id) as ids 
FROM contacts 
GROUP BY email 
HAVING COUNT(*) > 1 
ORDER BY count DESC;

-- ============================================================================
-- SEARCH QUERIES
-- ============================================================================

-- 1. Search contacts by name
SELECT id, name, email, phone, subject, service, status, created_at 
FROM contacts 
WHERE name LIKE '%john%' 
ORDER BY created_at DESC;

-- 2. Search contacts by subject/message
SELECT id, name, email, subject, service, status, created_at 
FROM contacts 
WHERE subject LIKE '%website%' OR message LIKE '%website%' 
ORDER BY created_at DESC;

-- 3. Full-text search (name, email, subject, message)
SELECT id, name, email, phone, subject, service, status, created_at 
FROM contacts 
WHERE 
    name LIKE '%search_term%' OR 
    email LIKE '%search_term%' OR 
    subject LIKE '%search_term%' OR 
    message LIKE '%search_term%'
ORDER BY created_at DESC;

-- 4. Search by service and status
SELECT id, name, email, phone, subject, service, status, created_at 
FROM contacts 
WHERE service = 'Web Development' AND status = 'new' 
ORDER BY created_at DESC;

-- ============================================================================
-- MAINTENANCE QUERIES
-- ============================================================================

-- 1. Check table status
SHOW TABLE STATUS WHERE name IN ('admin_users', 'contacts');

-- 2. Get table structure
DESCRIBE contacts;
DESCRIBE admin_users;

-- 3. Check indexes
SHOW INDEX FROM contacts;
SHOW INDEX FROM admin_users;

-- 4. Calculate table sizes
SELECT 
    table_name,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) as size_mb
FROM information_schema.tables 
WHERE table_schema = 'technova_db' 
ORDER BY (data_length + index_length) DESC;

-- 5. Optimize tables
OPTIMIZE TABLE contacts, admin_users;

-- 6. Repair tables (if needed)
REPAIR TABLE contacts, admin_users;

-- ============================================================================
-- EXAMPLE INSERT STATEMENTS FOR TESTING
-- ============================================================================

-- Insert test contact
INSERT INTO contacts (name, email, phone, subject, service, message, ip_address, status) 
VALUES ('John Doe', 'john@example.com', '9876543210', 'Need Website', 'Web Development', 'I need a professional website for my business.', '192.168.1.1', 'new');

-- Insert test admin user
INSERT INTO admin_users (username, email, password_hash, role, is_active) 
VALUES ('testadmin', 'test@technova.com', SHA2('testpass123', 256), 'moderator', TRUE);

-- ============================================================================
-- NOTES:
-- - Always use prepared statements in PHP to prevent SQL injection
-- - Use proper indexes for faster queries
-- - Regular backups recommended
-- - Keep admin passwords hashed with strong algorithms (SHA2)
-- - Archive old contacts regularly for performance
-- ============================================================================
