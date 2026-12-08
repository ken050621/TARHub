/* 
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Other/SQLTemplate.sql to edit this template
 */
/**
 * Author:  Loh Sin Yung
 * Created: 8 Dec 2026
 */

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_staff_id` VARCHAR(20) NOT NULL UNIQUE,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `account_type` ENUM('student', 'dsa_officer', 'facility_admin', 'finance_staff') NOT NULL DEFAULT 'student',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `societies` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `society_account_id` INT UNSIGNED NULL,
    `society_code` VARCHAR(30) NOT NULL UNIQUE,
    `society_name` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(80) NOT NULL DEFAULT 'Academic & Tech',
    `status` ENUM('PENDING', 'ACTIVE', 'RENEWAL_PENDING', 'SUSPENDED') NOT NULL DEFAULT 'PENDING',
    `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026/2027',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `society_members` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `society_id` INT UNSIGNED NOT NULL,
    `committee_role` ENUM('ordinary_member', 'president', 'vice_president', 'secretary', 'treasurer', 'committee') NOT NULL DEFAULT 'ordinary_member',
    `status` ENUM('PENDING', 'ACTIVE', 'REJECTED') NOT NULL DEFAULT 'PENDING',
    `joined_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_user_society` (`user_id`, `society_id`),
    CONSTRAINT `fk_sm_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sm_society` FOREIGN KEY (`society_id`) REFERENCES `societies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Users (Password for all accounts: Password123!)
INSERT IGNORE INTO `users` (`id`, `student_staff_id`, `full_name`, `email`, `password_hash`, `account_type`) VALUES
(1, '25WMR09850', 'Loh Sin Yung', 'sinyung@student.tarc.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
(2, '25WMR09834', 'Lee Kai Sheng', 'kaisheng@student.tarc.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
(3, '25WMR09853', 'Moo Tai Seng', 'taiseng@student.tarc.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
(4, 'DSA1001', 'Ms. Malarvili (DSA)', 'dsa@tarc.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dsa_officer');

-- Note: Hash above corresponds to 'password'. Update via registration or run PHP password_hash('Password123!', PASSWORD_DEFAULT) if needed.

-- Seed Societies (Linked to Module 5 society_account_id = 1)
INSERT IGNORE INTO `societies` (`id`, `society_account_id`, `society_code`, `society_name`, `description`, `category`, `status`, `academic_year`) VALUES
(1, 1, 'CSS-TARUMT', 'Computer Science Society', 'Official student society for FOCS computing and IT students at TAR UMT.', 'Academic & Technology', 'ACTIVE', '2026/2027'),
(2, NULL, 'ROBO-CLUB', 'TAR UMT Robotics & IoT Club', 'Hands-on embedded systems, ESP32, and autonomous robotics club.', 'Engineering & Innovation', 'PENDING', '2026/2027');

-- Seed Committee & Members
INSERT IGNORE INTO `society_members` (`id`, `user_id`, `society_id`, `committee_role`, `status`, `joined_at`) VALUES
(1, 1, 1, 'president', 'ACTIVE', NOW()),
(2, 2, 1, 'treasurer', 'ACTIVE', NOW()),
(3, 3, 1, 'ordinary_member', 'PENDING', NULL);
