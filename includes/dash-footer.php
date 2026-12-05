<?php
/**
 * Closes the dash-main / dash-shell wrapper opened by student-header.php or admin-header.php.
 * Expects (optional): $base, $extra_js (array of script paths relative to $base)
 */
$base = $base ?? '../';
$extra_js = $extra_js ?? [];
?>
  </div>
</main>
<script src="<?php echo $base; ?>assets/js/main.js"></script>
<?php foreach ($extra_js as $js): ?>
<script src="<?php echo (strpos($js,'http')===0) ? $js : $base . $js; ?>"></script>
<?php endforeach; ?>
</body>
</html>
