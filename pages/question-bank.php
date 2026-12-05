<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exams.php';

$base = '../';
$page_title = 'প্রশ্ন ব্যাংক | Compass ICT with Kamran Sir';
$active = 'question-bank';

$filters = [
    'level'      => (string) ($_GET['level'] ?? ''),
    'subject'    => (string) ($_GET['subject'] ?? ''),
    'chapter'    => (string) ($_GET['chapter'] ?? ''),
    'topic'      => (string) ($_GET['topic'] ?? ''),
    'type'       => (string) ($_GET['type'] ?? ''),
    'difficulty' => (string) ($_GET['difficulty'] ?? ''),
];
$page = max(1, (int) ($_GET['page'] ?? 1));

$chapters = db_all('SELECT id, title FROM chapters ORDER BY order_no, id');
$topics   = db_all('SELECT id, chapter_id, title FROM topics ORDER BY chapter_id, order_no, id');
$result   = search_questions($filters, $page, 8);

include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / প্রশ্ন ব্যাংক</div>
    <h1 class="bn-head">প্রশ্ন ব্যাংক</h1>
    <p style="color:#DCEAF6; margin-bottom:0;" class="bn">বিষয়, অধ্যায় ও ধরন অনুযায়ী অনুশীলন করুন — সব প্রশ্নে ব্যাখ্যাসহ উত্তর দেওয়া আছে।</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <form class="filter-bar bn" method="get" action="">
      <select name="level" onchange="this.form.submit()">
        <option value="">সকল লেভেল</option>
        <option value="hsc"<?php echo $filters['level'] === 'hsc' ? ' selected' : ''; ?>>HSC</option>
        <option value="degree"<?php echo $filters['level'] === 'degree' ? ' selected' : ''; ?>>Degree</option>
        <option value="honours"<?php echo $filters['level'] === 'honours' ? ' selected' : ''; ?>>Honours</option>
      </select>
      <select name="subject" onchange="this.form.submit()">
        <option value="">সকল বিষয়</option>
        <option value="ict"<?php echo $filters['subject'] === 'ict' ? ' selected' : ''; ?>>ICT</option>
        <option value="english"<?php echo $filters['subject'] === 'english' ? ' selected' : ''; ?>>English</option>
        <option value="bangla"<?php echo $filters['subject'] === 'bangla' ? ' selected' : ''; ?>>Bangla</option>
      </select>
      <select name="chapter" onchange="this.form.submit()">
        <option value="">সকল অধ্যায়</option>
        <?php foreach ($chapters as $ch): ?>
        <option value="<?php echo (int) $ch['id']; ?>"<?php echo $filters['chapter'] == $ch['id'] ? ' selected' : ''; ?>><?php echo e($ch['title']); ?></option>
        <?php endforeach; ?>
      </select>
      <select name="topic" onchange="this.form.submit()">
        <option value="">সকল টপিক</option>
        <?php foreach ($topics as $tp): if ($filters['chapter'] !== '' && (int) $filters['chapter'] !== (int) $tp['chapter_id']) { continue; } ?>
        <option value="<?php echo (int) $tp['id']; ?>"<?php echo $filters['topic'] == $tp['id'] ? ' selected' : ''; ?>><?php echo e($tp['title']); ?></option>
        <?php endforeach; ?>
      </select>
      <select name="type" onchange="this.form.submit()">
        <option value="">MCQ ও CQ</option>
        <option value="mcq"<?php echo $filters['type'] === 'mcq' ? ' selected' : ''; ?>>শুধু MCQ</option>
        <option value="cq"<?php echo $filters['type'] === 'cq' ? ' selected' : ''; ?>>শুধু CQ</option>
      </select>
      <select name="difficulty" onchange="this.form.submit()">
        <option value="">সকল লেভেল</option>
        <option value="easy"<?php echo $filters['difficulty'] === 'easy' ? ' selected' : ''; ?>>সহজ</option>
        <option value="medium"<?php echo $filters['difficulty'] === 'medium' ? ' selected' : ''; ?>>মধ্যম</option>
        <option value="hard"<?php echo $filters['difficulty'] === 'hard' ? ' selected' : ''; ?>>কঠিন</option>
      </select>
      <noscript><button type="submit" class="btn btn-deep btn-sm">ফিল্টার করুন</button></noscript>
    </form>

    <p class="bn" style="color:var(--muted); margin-bottom:18px;"><?php echo e($result['total']); ?> টি প্রশ্ন পাওয়া গেছে।</p>

    <?php if (!$result['items']): ?>
      <div class="panel bn" style="text-align:center; color:var(--muted);">এই ফিল্টারে কোনো প্রশ্ন পাওয়া যায়নি।</div>
    <?php endif; ?>

    <div class="bn" style="display:flex; flex-direction:column; gap:18px;">
      <?php foreach ($result['items'] as $i => $q): $qno = ($page - 1) * 8 + $i + 1; ?>
      <div class="panel qb-item">
        <div class="panel-badges" style="margin-bottom:10px;">
          <span><?php echo $q['question_type'] === 'mcq' ? 'MCQ' : 'CQ'; ?></span>
          <span><?php echo ['easy' => 'সহজ', 'medium' => 'মধ্যম', 'hard' => 'কঠিন'][$q['difficulty']]; ?></span>
          <span><?php echo e($q['subject_name']); ?></span>
          <?php if ($q['chapter_title']): ?><span><?php echo e($q['chapter_title']); ?></span><?php endif; ?>
          <span><?php echo e((float) $q['marks']); ?> নম্বর</span>
        </div>
        <h4 style="font-weight:700; margin:0 0 12px;"><?php echo $qno; ?>. <?php echo nl2br(e($q['question_text'])); ?></h4>

        <?php if ($q['question_type'] === 'mcq'): ?>
        <ul class="qb-options">
          <?php foreach ($q['options'] as $opt): ?>
          <li data-correct="<?php echo (int) $opt['is_correct']; ?>">
            <span class="opt-label"><?php echo e($opt['option_label']); ?></span> <?php echo e($opt['option_text']); ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <details class="qb-answer">
          <summary class="bn">উত্তর ও ব্যাখ্যা দেখুন</summary>
          <?php if ($q['question_type'] === 'mcq'):
            $correct = null;
            foreach ($q['options'] as $opt) { if ((int) $opt['is_correct'] === 1) { $correct = $opt; } }
          ?>
            <p style="margin:10px 0 4px;"><strong>সঠিক উত্তর:</strong> <?php echo $correct ? e($correct['option_label'] . '. ' . $correct['option_text']) : '—'; ?></p>
          <?php endif; ?>
          <p style="margin:4px 0 0; color:var(--muted);"><?php echo nl2br(e($q['explanation'] ?: 'ব্যাখ্যা শীঘ্রই যুক্ত করা হবে।')); ?></p>
        </details>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($result['pages'] > 1): ?>
    <div class="pagination bn">
      <?php for ($p = 1; $p <= $result['pages']; $p++): $qs = array_filter(array_merge($filters, ['page' => $p])); ?>
        <a href="?<?php echo e(http_build_query($qs)); ?>" class="<?php echo $p === $page ? 'active' : ''; ?>"><?php echo $p; ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
