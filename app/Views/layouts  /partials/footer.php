<?php  ?>
  <footer class="gf-footer">
    <div class="gf-container" style="padding:0">
      <div class="gf-row" style="justify-content:space-between; flex-wrap:wrap; gap:16px;">
        <div>
          <strong style="color:#fff; font-size:1.15rem; letter-spacing:0.02em;">GYMFLOW</strong>
          <p style="margin:4px 0 0; color:#A4A9E8; font-size:0.9rem;">Modern Fitness &amp; Gym Membership Management. Empowering Your Peak Performance.</p>
        </div>
        <div class="gf-row" style="gap:20px;">
          <a href="<?= e(url()) ?>">Home</a>
          <a href="<?= e(url('plans')) ?>">Memberships</a>
          <a href="<?= e(url('schedule')) ?>">Class Schedule</a>
          <a href="<?= e(url('login')) ?>">Member Portal</a>
        </div>
      </div>
      <div style="border-top:1px solid rgba(255,255,255,0.15); margin-top:20px; padding-top:16px; font-size:0.85rem; color:#858BBF; display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px;">
        <span>&copy; <?= date('Y') ?> GymFlow. All rights reserved.</span>
        <span>Premium Athletic Facilities &amp; Digital Experience</span>
      </div>
    </div>
  </footer>
<?php foreach ($preScripts as $src): ?>
  <script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
  <script src="<?= e(asset('js/api.js')) ?>"></script>
  <script src="<?= e(asset('js/layout.js')) ?>"></script>
<?php foreach ($pageScripts as $src): ?>
  <script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
