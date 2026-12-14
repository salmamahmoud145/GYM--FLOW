  <main class="auth-wrap">
    <div class="auth-card auth-card-wide">
      <h1>Start Your Journey</h1>
      <p class="muted">Create your personalized GymFlow membership account. Instant access to class bookings and training tracking.</p>
      
      <div id="register-error" class="alert alert-bad hidden" role="alert"></div>
      <div id="register-success" class="alert alert-ok hidden" role="alert"></div>

      <form id="register-form" data-csrf novalidate>
        <div class="form-grid">
          <div class="field">
            <label for="full_name">Full name <span class="req">*</span></label>
            <input class="input" id="full_name" name="full_name" placeholder="Alex Morgan" required>
          </div>
          <div class="field">
            <label for="phone">Phone number</label>
            <input class="input" id="phone" name="phone" type="tel" inputmode="tel" maxlength="30" placeholder="+1 (555) 000-0000">
          </div>
          <div class="field span-2">
            <label for="email">Email address <span class="req">*</span></label>
            <input class="input" id="email" name="email" type="email" placeholder="alex@gmail.com" required>
            <span class="field-hint">Your login email &amp; digital check-in identifier</span>
          </div>
          <div class="field span-2">
            <label for="plan">Select Membership Tier <span class="req">*</span></label>
            <select class="select" id="plan" name="plan" required>
<?php foreach ($plans as $p): ?>
              <option value="<?= e($p['slug']) ?>"<?= $p['slug'] === $selectedPlan ? ' selected' : '' ?>><?= e($p['name']) ?> Tier — <?= e(money($p['price'])) ?> / <?= e($p['period']) ?><?= $p['tagline'] !== '' ? ' (' . e($p['tagline']) . ')' : '' ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="password">Create password <span class="req">*</span></label>
            <input class="input" id="password" name="password" type="password" minlength="8" maxlength="72" placeholder="8+ characters" required autocomplete="new-password">
            <span class="field-hint">8–72 characters: uppercase, lowercase, number, and symbol</span>
          </div>
          <div class="field">
            <label for="password_confirm">Confirm password <span class="req">*</span></label>
            <input class="input" id="password_confirm" name="password_confirm" type="password" minlength="8" maxlength="72" placeholder="Re-enter password" required autocomplete="new-password">
          </div>
          <div class="field span-2">
            <label class="check">
              <input type="checkbox" id="terms" required checked>
              <span>I agree to the GymFlow club guidelines, liability waiver, and privacy policy</span>
            </label>
          </div>
        </div>
        <div class="form-actions" style="margin-top:20px;">
          <button type="submit" class="btn btn-primary btn-lg">Create Member Account</button>
          <a class="btn btn-ghost" href="<?= e(url('login')) ?>">Already have an account? Sign In</a>
        </div>
      </form>
    </div>
  </main>
