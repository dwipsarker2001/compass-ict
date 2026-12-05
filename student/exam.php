<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exams.php';

$base = '../';
$user = require_role('student');   // must run, and every redirect below must happen, before any HTML is printed

$examId = (int) ($_GET['exam'] ?? 0);
$exam   = $examId > 0 ? get_exam($examId) : null;

if ($exam === null || $exam['status'] !== 'published') {
    flash('error', 'পরীক্ষাটি খুঁজে পাওয়া যায়নি।');
    redirect('student/exams.php');
}
if (!can_access_exam((int) $user['student_id'], $exam)) {
    flash('error', 'এই পরীক্ষাটি দেওয়ার জন্য আপনাকে কোর্সটিতে এনরোল করতে হবে।');
    redirect($exam['course_slug'] ? 'pages/course-details.php?slug=' . rawurlencode($exam['course_slug']) : 'student/exams.php');
}

$attempt = get_active_attempt((int) $user['student_id'], $examId);
$latest  = $attempt ?? get_latest_attempt((int) $user['student_id'], $examId);
if ($latest !== null && in_array($latest['status'], ['submitted', 'auto_submitted'], true)) {
    redirect('student/result-detail.php?attempt=' . (int) $latest['id']);
}

$window = exam_window_status($exam);

// --- Start a new attempt -----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start') {
    if (!csrf_verify()) {
        flash('error', 'সেশনের মেয়াদ শেষ হয়েছে। আবার চেষ্টা করুন।');
        redirect('student/exam.php?exam=' . $examId);
    }
    if ($attempt === null && $window === 'open') {
        start_attempt((int) $user['student_id'], $examId);
    }
    redirect('student/exam.php?exam=' . $examId);
}

// Re-fetch after a possible start, and compute the authoritative deadline.
$attempt = get_active_attempt((int) $user['student_id'], $examId);
$questions = $attempt !== null ? get_attempt_questions($exam, (int) $attempt['id']) : [];
$remaining = $attempt !== null ? attempt_seconds_remaining($attempt, $exam) : null;

// --- Submit (manual button, or the client auto-submits when the timer hits 0) ----
$isSubmitPost = $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit';
if ($attempt !== null && ($isSubmitPost || $remaining === 0)) {
    if ($isSubmitPost && !csrf_verify()) {
        flash('error', 'সেশনের মেয়াদ শেষ হয়েছে। আবার চেষ্টা করুন।');
        redirect('student/exam.php?exam=' . $examId);
    }
    // The timer is enforced HERE, not in the browser: a form that arrives more than a short grace
    // period after the deadline is ignored (a blocked/slowed client can't buy extra time).
    $deadlineTs = strtotime($attempt['started_at']) + ((int) $exam['duration_minutes'] * 60);
    $tooLate    = time() > $deadlineTs + 45;
    if ($isSubmitPost && !$tooLate) {
        $posted = [];
        foreach ($questions as $q) {
            $raw = $_POST['answer'][$q['id']] ?? null;
            if ($q['question_type'] === 'mcq') {
                $optionId = null;
                if (is_scalar($raw) && $raw !== '') {
                    foreach ($q['options'] as $opt) {   // accept only an option that belongs to THIS question
                        if ((int) $opt['id'] === (int) $raw) {
                            $optionId = (int) $opt['id'];
                        }
                    }
                }
                $posted[$q['id']] = ['option_id' => $optionId];
            } else {
                $posted[$q['id']] = ['text' => is_scalar($raw) ? mb_substr((string) $raw, 0, 5000) : ''];
            }
        }
    } else {
        // time ran out (tab closed, slow client…): grade what was autosaved before the deadline, nothing newer
        $posted = saved_answers_as_posted($questions, (int) $attempt['id']);
    }
    $res = evaluate_and_submit_attempt($attempt, $exam, $questions, $posted, !$isSubmitPost);
    if ($res['ok']) {
        flash('success', $isSubmitPost ? 'পরীক্ষা জমা হয়েছে।' : 'সময় শেষ — পরীক্ষাটি স্বয়ংক্রিয়ভাবে জমা হয়েছে।');
        redirect('student/result-detail.php?attempt=' . (int) $res['attempt_id']);
    }
    flash('error', 'জমা দেওয়ার সময় একটি সমস্যা হয়েছে। আবার চেষ্টা করুন।');
    redirect('student/exams.php');
}

$page_title  = $exam['title'] . ' | Compass ICT';
$active_side = 'exams';
include '../includes/student-header.php';   // safe to print HTML from here on

$typeLabels = ['topic' => 'টপিক টেস্ট', 'chapter' => 'চ্যাপ্টার টেস্ট', 'weekly' => 'সাপ্তাহিক পরীক্ষা', 'monthly' => 'মাসিক পরীক্ষা', 'model' => 'মডেল টেস্ট', 'full_syllabus' => 'ফুল সিলেবাস পরীক্ষা'];
?>

<?php if ($attempt === null): ?>
  <!-- ============ START SCREEN ============ -->
  <div class="dash-topbar"><div class="dash-welcome bn"><h1><?php echo e($exam['title']); ?></h1></div></div>
  <div class="panel bn" style="max-width:620px;">
    <div class="panel-badges" style="margin-bottom:16px;">
      <span><?php echo e($typeLabels[$exam['exam_type']] ?? $exam['exam_type']); ?></span>
      <span><?php echo (int) db_val('SELECT COUNT(*) FROM exam_questions WHERE exam_id = ?', [$examId]); ?> টি প্রশ্ন</span>
      <span><?php echo (int) $exam['duration_minutes']; ?> মিনিট</span>
      <span>পূর্ণমান <?php echo e((float) $exam['total_marks']); ?></span>
      <span>পাস মার্ক <?php echo e((float) $exam['pass_marks']); ?></span>
    </div>

    <?php if ($window === 'upcoming'): ?>
      <p style="color:var(--muted);">এই পরীক্ষাটি <strong><?php echo e(date('d M Y, h:i A', strtotime($exam['start_time']))); ?></strong> থেকে শুরু হবে।</p>
      <a href="exams.php" class="btn btn-ghost btn-sm">সকল পরীক্ষায় ফিরে যান</a>
    <?php elseif ($window === 'closed'): ?>
      <p style="color:var(--muted);">এই পরীক্ষার সময়সীমা শেষ হয়ে গেছে।</p>
      <a href="exams.php" class="btn btn-ghost btn-sm">সকল পরীক্ষায় ফিরে যান</a>
    <?php else: ?>
      <ul class="check-list" style="margin-bottom:20px;">
        <li><svg width="18" height="18" fill="none" stroke="#0091B9" stroke-width="3"><path d="M2 8l3 3 7-7"/></svg> শুরু করার পর টাইমার চলতে থাকবে, পরীক্ষা বন্ধ করা যাবে না।</li>
        <li><svg width="18" height="18" fill="none" stroke="#0091B9" stroke-width="3"><path d="M2 8l3 3 7-7"/></svg> সময় শেষ হলে পরীক্ষা স্বয়ংক্রিয়ভাবে জমা হয়ে যাবে।</li>
        <li><svg width="18" height="18" fill="none" stroke="#0091B9" stroke-width="3"><path d="M2 8l3 3 7-7"/></svg> প্রতিটি পরীক্ষা শুধুমাত্র একবার দেওয়া যাবে।</li>
      </ul>
      <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="start">
        <button type="submit" class="btn btn-orange btn-block">পরীক্ষা শুরু করুন</button>
      </form>
    <?php endif; ?>
  </div>

<?php else: ?>
  <!-- ============ LIVE EXAM ============ -->
  <?php
  $existingAnswers = db_all('SELECT question_id, selected_option_id, answer_text, is_marked_for_review FROM answers WHERE attempt_id = ?', [$attempt['id']]);
  $savedByQ = [];
  foreach ($existingAnswers as $a) { $savedByQ[(int) $a['question_id']] = $a; }
  ?>
  <form method="post" action="" id="examForm" data-save-url="exam-save.php" data-exam="<?php echo (int) $examId; ?>">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="submit">

    <div class="exam-topbar">
      <span class="exam-title"><?php echo e($exam['title']); ?></span>
      <span class="exam-timer" id="examTimer" data-remaining="<?php echo (int) $remaining; ?>">--:--</span>
    </div>

    <div class="exam-body">
      <div>
        <div id="questionsWrap">
          <?php foreach ($questions as $i => $q): $saved = $savedByQ[$q['id']] ?? null; $marked = !empty($saved['is_marked_for_review']); ?>
          <div class="panel q-card" data-qindex="<?php echo $i; ?>" data-qid="<?php echo (int) $q['id']; ?>" data-type="<?php echo e($q['question_type']); ?>" id="q-<?php echo $i; ?>">
            <div class="q-meta bn"><?php echo $i + 1; ?> / <?php echo count($questions); ?> নং প্রশ্ন • <?php echo e((float) $q['exam_marks']); ?> নম্বর • <?php echo $q['question_type'] === 'mcq' ? 'MCQ' : 'CQ'; ?></div>
            <h4 class="bn" style="font-weight:700; margin:0 0 16px;"><?php echo nl2br(e($q['question_text'])); ?></h4>

            <?php if ($q['question_type'] === 'mcq'): ?>
              <?php foreach ($q['options'] as $opt): $checked = $saved && (int) $saved['selected_option_id'] === (int) $opt['id']; ?>
              <label class="q-opt bn<?php echo $checked ? ' selected' : ''; ?>">
                <input type="radio" name="answer[<?php echo (int) $q['id']; ?>]" value="<?php echo (int) $opt['id']; ?>"<?php echo $checked ? ' checked' : ''; ?>>
                <strong><?php echo e($opt['option_label']); ?>.</strong> <?php echo e($opt['option_text']); ?>
              </label>
              <?php endforeach; ?>
            <?php else: ?>
              <textarea name="answer[<?php echo (int) $q['id']; ?>]" rows="6" class="bn" style="width:100%; border:1.5px solid var(--line); border-radius:10px; padding:12px; font-family:inherit;" placeholder="আপনার উত্তর লিখুন..."><?php echo e($saved['answer_text'] ?? ''); ?></textarea>
            <?php endif; ?>

            <input type="hidden" name="marked[<?php echo (int) $q['id']; ?>]" value="<?php echo $marked ? 1 : 0; ?>" class="marked-input">
            <div class="q-tools">
              <button type="button" class="btn btn-ghost btn-sm bn js-mark"><?php echo $marked ? '🚩 চিহ্ন সরান' : '🚩 রিভিউয়ের জন্য চিহ্নিত করুন'; ?></button>
              <button type="button" class="btn btn-ghost btn-sm bn js-clear">উত্তর মুছুন</button>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="exam-nav-btns">
          <button type="button" class="btn btn-ghost bn" id="prevQ">← আগের প্রশ্ন</button>
          <span class="save-status bn" id="saveStatus" aria-live="polite"></span>
          <button type="button" class="btn btn-deep bn" id="nextQ">পরের প্রশ্ন →</button>
        </div>
      </div>

      <div class="exam-side">
        <div class="panel">
          <div class="panel-head bn"><h3>প্রশ্ন নেভিগেশন</h3></div>
          <div class="q-grid" id="qGrid">
            <?php foreach ($questions as $i => $q): ?>
            <button type="button" data-target="q-<?php echo $i; ?>"><?php echo $i + 1; ?></button>
            <?php endforeach; ?>
          </div>
          <div class="legend bn">
            <span><i style="background:var(--blue-deep);"></i> উত্তর দেওয়া হয়েছে</span>
            <span><i style="background:var(--yellow);"></i> রিভিউয়ের জন্য চিহ্নিত</span>
            <span><i style="background:var(--line);"></i> উত্তর দেওয়া হয়নি</span>
          </div>
          <button type="submit" class="btn btn-orange btn-block bn" style="margin-top:18px;" onclick="return confirm('আপনি কি নিশ্চিতভাবে পরীক্ষা জমা দিতে চান?');">পরীক্ষা জমা দিন</button>
        </div>
      </div>
    </div>
  </form>
<?php endif; ?>

<?php
$extra_js = ['assets/js/exam.js'];
include '../includes/dash-footer.php';
?>
