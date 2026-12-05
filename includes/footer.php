<?php $base = $base ?? ''; ?>
</main>

<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="<?php echo $base; ?>index.php" class="brand" style="margin-bottom:14px;">
          <svg class="brand-mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <circle cx="50" cy="50" r="46" fill="none" stroke="#FFFFFF" stroke-width="4"/>
            <circle cx="50" cy="50" r="3" fill="#FFD500"/>
            <path d="M50 12 L60 50 L50 88 L40 50 Z" fill="#FF6500"/>
            <path d="M12 50 L50 43 L88 50 L50 57 Z" fill="#BAE4F0" opacity=".85"/>
          </svg>
          <span class="brand-text"><strong>COMPASS ICT</strong><small>with Kamran Sir</small></span>
        </a>
        <p>আপনার শেখার সঠিক দিকনির্দেশনা — Learn → Practice → Test → Analyze → Improve।</p>
        <div class="social-row">
        <?php foreach (['facebook_url' => ['Facebook', 'f'], 'youtube_url' => ['YouTube', '▶'], 'telegram_url' => ['Telegram', '✈']] as $__k => [$__label, $__icon]):
            $__u = setting($__k);
            if (preg_match('#^https://#i', $__u)): ?>
        <a href="<?php echo e($__u); ?>" aria-label="<?php echo e($__label); ?>" target="_blank" rel="noopener noreferrer"><?php echo $__icon; ?></a>
        <?php endif; endforeach; ?>
      </div>
      </div>
      <div>
        <h5>Quick Links</h5>
        <ul class="footer-links">
          <li><a href="<?php echo $base; ?>index.php">Home</a></li>
          <li><a href="<?php echo $base; ?>pages/courses.php">Courses</a></li>
          <li><a href="<?php echo $base; ?>pages/exams.php">Exams</a></li>
          <li><a href="<?php echo $base; ?>pages/question-bank.php">Question Bank</a></li>
          <li><a href="<?php echo $base; ?>pages/about.php">About</a></li>
          <li><a href="<?php echo $base; ?>pages/contact.php">Contact</a></li>
        </ul>
      </div>
      <div>
        <h5>Academic</h5>
        <ul class="footer-links">
          <li><a href="<?php echo $base; ?>pages/courses.php?level=hsc">HSC</a></li>
          <li><a href="<?php echo $base; ?>pages/courses.php?level=degree">Degree</a></li>
          <li><a href="<?php echo $base; ?>pages/courses.php?level=honours">Honours</a></li>
        </ul>
        <h5 style="margin-top:22px;">Subjects</h5>
        <ul class="footer-links">
          <li><a href="<?php echo $base; ?>pages/courses.php?subject=ict">ICT</a></li>
          <li><a href="<?php echo $base; ?>pages/courses.php?subject=english">English</a></li>
          <li><a href="<?php echo $base; ?>pages/courses.php?subject=bangla">Bangla</a></li>
        </ul>
      </div>
      <div>
        <h5>Support</h5>
        <ul class="footer-links">
          <li><a href="<?php echo $base; ?>pages/faq.php">FAQ</a></li>
          <li><a href="<?php echo $base; ?>pages/contact.php">Contact</a></li>
          <li><a href="<?php echo $base; ?>pages/privacy-policy.php">Privacy Policy</a></li>
          <li><a href="<?php echo $base; ?>pages/terms.php">Terms &amp; Conditions</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">© <?php echo date('Y'); ?> Compass ICT with Kamran Sir. All Rights Reserved.</div>
  </div>
</footer>

<script src="<?php echo $base; ?>assets/js/main.js"></script>
</body>
</html>
