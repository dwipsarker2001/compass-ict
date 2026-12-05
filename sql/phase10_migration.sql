-- Phase 10 migration: run ONLY if you already imported an earlier database.sql
USE `compass_ict`;

INSERT IGNORE INTO `settings` (`setting_key`,`setting_value`) VALUES
('facebook_url',''),
('youtube_url',''),
('telegram_url','');  -- full https:// links; empty = icon hidden in the footer

