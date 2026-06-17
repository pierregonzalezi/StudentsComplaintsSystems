CREATE DATABASE university_complaints;
USE university_complaints;

-- 1. Users Table (including Google OAuth support & Staff role fields)
CREATE TABLE `users` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `student_id` VARCHAR(20) DEFAULT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('student', 'staff', 'admin', 'moderator') DEFAULT 'student',
  `staff_role` ENUM('hod', 'librarian', 'finance', 'registrar', 'facilities', 'ict', 'admin') DEFAULT NULL,
  `password` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Complaints Table (with Assigned To support)
CREATE TABLE `complaints` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NULL,
  `is_anonymous` TINYINT(1) DEFAULT 0,
  `complaint_text` TEXT NOT NULL,
  `category` VARCHAR(80) NULL,
  `urgency_level` ENUM('critical','high','medium','low') NULL,
  `confidence_score` DECIMAL(5,4) NULL,
  `classification_source` ENUM('ml','manual','fallback') DEFAULT 'ml',
  `model_version` VARCHAR(50) DEFAULT NULL,
  `classified_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `assigned_to` INT(11) NULL,
  `status` ENUM('pending','in_progress','resolved') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL
);

-- 3. Solutions Table
CREATE TABLE `solutions` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `complaint_id` INT(11) NOT NULL,
  `posted_by` INT(11) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `upvotes_count` INT(11) DEFAULT 0,
  `downvotes_count` INT(11) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`complaint_id`) REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`posted_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- 4. Appointments Table
CREATE TABLE `appointments` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `complaint_id` INT(11) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `admin_user_id` INT(11) NULL,
  `appointment_date` DATETIME NOT NULL,
  `meeting_type` ENUM('online','in_person','phone') NOT NULL,
  `reason` TEXT NULL,
  `status` ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `meeting_link` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`complaint_id`) REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
);

-- 5. Notifications Table
CREATE TABLE `notifications` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `type` ENUM('like','comment','solution','appointment','urgency_alert') NOT NULL,
  `reference_id` INT(11) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- 6. Activities Logs Table
CREATE TABLE `activities_logs` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);


-- AI classification logs (useful for debugging, auditing, and re-training)
CREATE TABLE `complaint_classification_logs` (
  `id` INT(11) PRIMARY KEY AUTO_INCREMENT,
  `complaint_id` INT(11) NULL,
  `complaint_text` TEXT NOT NULL,
  `predicted_category` VARCHAR(80) NOT NULL,
  `predicted_urgency` ENUM('critical','high','medium','low') NOT NULL,
  `category_confidence` DECIMAL(5,4) NULL,
  `urgency_confidence` DECIMAL(5,4) NULL,
  `model_version` VARCHAR(50) NOT NULL DEFAULT 'v1',
  `source` ENUM('ml','fallback','manual') DEFAULT 'ml',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`complaint_id`) REFERENCES `complaints`(`id`) ON DELETE SET NULL
);

CREATE INDEX `idx_complaints_category_urgency` ON `complaints` (`category`, `urgency_level`);
CREATE INDEX `idx_complaints_status_assigned` ON `complaints` (`status`, `assigned_to`);

-- Seed Data (All passwords default to 'password')
INSERT INTO `users` (`id`, `email`, `full_name`, `student_id`, `department`, `role`, `staff_role`, `password`) VALUES
(1, 'admin@ines.ac.rw', 'System Admin', NULL, 'IT Support', 'admin', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(2, 'mod@ines.ac.rw', 'Moderator One', NULL, 'Student Affairs', 'moderator', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(3, 'john.doe@student.ines.ac.rw', 'John Doe', 'STU001', 'Computer Science', 'student', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(4, 'jane.smith@student.ines.ac.rw', 'Jane Smith', 'STU002', 'Civil Engineering', 'student', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(5, 'hod@ines.ac.rw', 'HOD Computer Science', NULL, 'Computer Science', 'staff', 'hod', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(6, 'librarian@ines.ac.rw', 'Head Librarian', NULL, 'Library Department', 'staff', 'librarian', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(7, 'ict@ines.ac.rw', 'ICT Administrator', NULL, 'ICT Support', 'staff', 'ict', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO `complaints` (`id`, `user_id`, `is_anonymous`, `complaint_text`, `category`, `urgency_level`, `confidence_score`, `assigned_to`, `status`) VALUES
(1, 3, 0, 'The Wi-Fi in the main library has been down for two days. I cannot complete my research assignment.', 'ICT', 'medium', 0.8500, 7, 'in_progress'),
(2, 4, 1, 'Some students are playing loud music in the dormitory after 10 PM. Please enforce quiet hours.', 'Hostel and Restaurant', 'low', 0.7000, 5, 'pending'),
(3, 3, 0, 'I noticed a broken window in classroom A2. It looks unsafe.', 'Facilities and Maintenance', 'high', 0.9200, 7, 'pending');

INSERT INTO `solutions` (`id`, `complaint_id`, `posted_by`, `title`, `content`) VALUES
(1, 1, 1, 'Temporary Fix', 'While we fix the main Wi-Fi, you can use the guest network in the cafeteria.');
