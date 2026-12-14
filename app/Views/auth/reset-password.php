  <main class="auth-wrap">
    <div class="auth-card">
      <h1>New Password</h1>
      <p class="muted">Please choose a strong, secure password for your GymFlow account.</p>
      
      <div id="reset-err" class="alert alert-bad hidden" role="alert"></div>

      <form data-csrf id="reset-form" novalidate>
        <div class="field">
          <label for="password">New Password</label>
          <input class="input" type="password" id="password" name="password" minlength="8" maxlength="72" placeholder="At least 8 characters" required autocomplete="new-password">
        </div>
        <div class="field">
          <label for="password2">Confirm New Password</label>
          <input class="input" type="password" id="password2" placeholder="Re-enter new password" required>
        </div>
        <div class="form-actions" style="margin-top:20px;">
          <button type="submit" class="btn btn-primary btn-block">Update Password</button>
        </div>
      </form>
      <p id="reset-msg" class="alert alert-ok hidden" style="margin-top:16px;">
        Your password has been successfully updated. <a href="<?= e(url('login')) ?>" style="font-weight:700;">Click here to Log in</a>
      </p>
    </div>
  </main>
