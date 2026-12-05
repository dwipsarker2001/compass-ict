-- Phase 5 migration: run ONLY if you already imported an earlier database.sql
USE `compass_ict`;

-- More questions for a richer question bank (Phase 5)
INSERT INTO `questions` (`id`,`subject_id`,`chapter_id`,`topic_id`,`question_type`,`question_text`,`explanation`,`difficulty`,`marks`,`created_by`) VALUES
(4,1,2,3,'mcq','নিচের কোনটি নেটওয়ার্ক টপোলজি নয়?','Star, Ring, Bus, Mesh — এগুলো টপোলজি; RAM কোনো টপোলজি নয়।','easy',1.00,1),
(5,1,2,4,'mcq','ওয়াই-ফাই কোন ধরনের যোগাযোগ মাধ্যম?','ওয়াই-ফাই একটি ওয়্যারলেস (তারবিহীন) যোগাযোগ মাধ্যম।','easy',1.00,1),
(6,1,4,6,'mcq','C প্রোগ্রামিং-এ একটি লাইন শেষ করতে কোন চিহ্ন ব্যবহার হয়?','C ভাষায় প্রতিটি স্টেটমেন্ট সেমিকোলন (;) দিয়ে শেষ করতে হয়।','easy',1.00,1),
(7,1,4,6,'mcq','int, float, char — এগুলো কী নির্দেশ করে?','এগুলো C ভাষার ডেটা টাইপ, যা ভ্যারিয়েবলের ধরন নির্ধারণ করে।','medium',1.00,1),
(8,1,3,5,'cq','বাইনারি সংখ্যা পদ্ধতি ব্যাখ্যা করো এবং (১১০১)₂ কে দশমিকে রূপান্তর করো।','বাইনারি সংখ্যা পদ্ধতিতে মাত্র দুটি অঙ্ক থাকে— ০ এবং ১। (১১০১)₂ = ৮+৪+০+১ = ১৩।','medium',5.00,1),
(9,1,1,2,'mcq','ই-লার্নিং এর মূল সুবিধা কোনটি?','ই-লার্নিং-এ সময় ও স্থান নির্বিশেষে শেখার সুযোগ পাওয়া যায়, যা এর প্রধান সুবিধা।','easy',1.00,1);

INSERT INTO `question_options` (`question_id`,`option_label`,`option_text`,`is_correct`,`order_no`) VALUES
(4,'A','Star',0,1),(4,'B','RAM',1,2),(4,'C','Ring',0,3),(4,'D','Mesh',0,4),
(5,'A','ওয়্যারড',0,1),(5,'B','ওয়্যারলেস',1,2),(5,'C','অপটিক্যাল',0,3),(5,'D','কোনোটিই নয়',0,4),
(6,'A','কমা (,)',0,1),(6,'B','সেমিকোলন (;)',1,2),(6,'C','কোলন (:)',0,3),(6,'D','ড্যাশ (-)',0,4),
(7,'A','ফাংশনের নাম',0,1),(7,'B','ডেটা টাইপ',1,2),(7,'C','লুপের ধরন',0,3),(7,'D','অপারেটর',0,4),
(9,'A','যেকোনো সময়-স্থান থেকে শেখা যায়',1,1),(9,'B','খরচ বেশি',0,2),(9,'C','ইন্টারনেট লাগে না',0,3),(9,'D','শিক্ষকের প্রয়োজন নেই',0,4);

-- More exams covering different exam types (Phase 5)
INSERT INTO `exams` (`id`,`title`,`course_id`,`subject_id`,`exam_type`,`total_marks`,`pass_marks`,`duration_minutes`,`randomize_questions`,`randomize_options`,`is_free`,`status`,`created_by`) VALUES
(2,'HSC ICT অধ্যায় ২ — চ্যাপ্টার টেস্ট',1,1,'chapter',5.00,2.00,20,1,1,0,'published',1),
(3,'HSC ICT মডেল টেস্ট ০১ (ফ্রি)',NULL,1,'model',7.00,3.00,25,1,1,1,'published',1);

INSERT INTO `exam_questions` (`exam_id`,`question_id`,`marks`,`order_no`) VALUES
(2,4,1.00,1),(2,5,1.00,2),(2,8,3.00,3),
(3,1,1.00,1),(3,2,1.00,2),(3,3,1.00,3),(3,6,1.00,4),(3,7,1.00,5),(3,9,2.00,6);

-- Demo completed attempt history for the seed student (student_id = 1 / Rifat Hasan)
-- so dashboard, results and analytics have real data right after import.
-- (question_options ids below are the actual auto-increment ids from the inserts
--  above: q1 options = 1-4, q2 = 5-8, q3 = 9-12, q4 = 13-16, q5 = 17-20.)
INSERT INTO `attempts` (`id`,`exam_id`,`student_id`,`started_at`,`submitted_at`,`time_taken_seconds`,`status`) VALUES
(1,1,1,'2026-09-18 20:00:00','2026-09-18 20:11:00',660,'submitted'),
(2,2,1,'2026-09-24 21:00:00','2026-09-24 21:16:00',960,'submitted');

INSERT INTO `answers` (`attempt_id`,`question_id`,`selected_option_id`,`is_correct`,`marks_obtained`) VALUES
(1,1,1,1,1.00),   -- Q1: chose option A (id 1) = correct
(1,2,5,0,0.00),   -- Q2: chose option A (id 5) = wrong (correct is id 6)
(1,3,11,1,1.00);  -- Q3: chose option C (id 11) = correct

INSERT INTO `answers` (`attempt_id`,`question_id`,`selected_option_id`,`is_correct`,`marks_obtained`) VALUES
(2,4,NULL,NULL,0.00),  -- Q4: skipped
(2,5,18,1,1.00);       -- Q5: chose option B (id 18) = correct
INSERT INTO `answers` (`attempt_id`,`question_id`,`answer_text`,`marks_obtained`) VALUES
(2,8,'বাইনারি সংখ্যা পদ্ধতিতে ০ ও ১ ব্যবহৃত হয়; (১১০১)২ = ১৩।',0.00);  -- Q8 (CQ): pending manual grading

INSERT INTO `results` (`attempt_id`,`exam_id`,`student_id`,`total_marks`,`obtained_marks`,`correct_count`,`wrong_count`,`skipped_count`,`accuracy_percent`,`rank_position`,`pass_status`) VALUES
(1,1,1,3.00,2.00,2,1,0,66.67,1,'pass'),
(2,2,1,5.00,1.00,1,0,1,100.00,1,'fail');
