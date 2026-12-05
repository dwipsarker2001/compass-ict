-- Phase 13 migration: run ONLY if you already imported an earlier database.sql
USE `compass_ict`;

INSERT IGNORE INTO `settings` (`setting_key`,`setting_value`) VALUES
('instructor_bio',''),
('instructor_experience_years','');   -- fill in Admin → Settings; empty = hidden

UPDATE `admins` SET `bio` = 'Compass ICT with Kamran Sir-এর ইন্সট্রাক্টর।' WHERE `bio` LIKE '১০+ বছরের%';
