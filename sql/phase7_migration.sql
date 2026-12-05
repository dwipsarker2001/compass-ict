-- Phase 7 migration: run ONLY if you already imported an earlier database.sql
USE `compass_ict`;

ALTER TABLE `payments`
  ADD COLUMN `course_id` INT UNSIGNED DEFAULT NULL AFTER `student_id`,
  ADD COLUMN `rejection_note` VARCHAR(255) DEFAULT NULL AFTER `status`,
  ADD KEY `idx_payments_course` (`course_id`),
  ADD CONSTRAINT `fk_payments_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE SET NULL;

INSERT IGNORE INTO `settings` (`setting_key`,`setting_value`) VALUES
('bkash_number','01XXXXXXXXX'),
('nagad_number','01XXXXXXXXX'),
('payment_note','টাকা পাঠানোর পর প্রাপ্ত Transaction ID (TrxID) নিচে লিখুন। আমরা যাচাই করে সাধারণত কয়েক ঘণ্টার মধ্যে কোর্স চালু করে দিই।');
