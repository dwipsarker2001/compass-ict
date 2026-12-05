-- Phase 8 migration: run ONLY if you already imported an earlier database.sql
-- (adds demo rows only — Phase 8 needs no new tables)
USE `compass_ict`;

-- Phase 8 demo data: one completed course (with certificate), reviews, a notification
UPDATE `enrollments` SET `progress_percent`=100, `status`='completed' WHERE `student_id`=1 AND `course_id`=2;
INSERT INTO `certificates` (`student_id`,`course_id`,`certificate_code`,`issued_date`) VALUES
(1,2,'CICT-2026-DEMO0001','2026-09-26');
INSERT INTO `reviews` (`student_id`,`course_id`,`rating`,`review_text`,`status`) VALUES
(1,2,5,'Grammar-এর ক্লাসগুলো খুব গোছানো, প্রতিটি টপিকের পর প্র্যাকটিস টেস্ট দেওয়ায় আত্মবিশ্বাস বেড়েছে।','approved'),
(1,1,4,'লাইভ ক্লাসে প্রশ্ন করলে সরাসরি উত্তর পাওয়া যায়, রেকর্ডিংও কাজে লাগে।','pending');
INSERT INTO `notifications` (`user_id`,`title`,`message`,`link`) VALUES
(2,'কোর্স সম্পন্ন — সার্টিফিকেট প্রস্তুত!','HSC English 1st & 2nd Paper','student/certificates.php');

