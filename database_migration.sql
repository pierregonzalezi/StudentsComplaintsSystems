-- database_migration.sql
-- Run these statements in your MySQL database (e.g., university_complaints)

-- 1. Modify users table role to allow 'staff'
ALTER TABLE users MODIFY COLUMN role ENUM('student', 'staff', 'admin', 'moderator') DEFAULT 'student';

-- 2. Add google_id and avatar columns for OAuth
ALTER TABLE users ADD COLUMN google_id VARCHAR(255) UNIQUE AFTER email;
ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER profile_picture;

-- 3. Add staff_role column
ALTER TABLE users ADD COLUMN staff_role ENUM('hod', 'librarian', 'finance', 'registrar', 'facilities', 'ict', 'admin') DEFAULT NULL AFTER role;

-- 4. Allow password to be NULL (for Google OAuth users who don't need local passwords)
ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NULL;

-- 5. Add assigned_to column to complaints table
ALTER TABLE complaints ADD COLUMN assigned_to INT(11) NULL AFTER confidence_score;

-- 6. Add foreign key constraint for assigned_to
ALTER TABLE complaints ADD CONSTRAINT fk_complaints_assigned_to FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL;
