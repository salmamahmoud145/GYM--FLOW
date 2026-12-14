  <main class="auth-wrap">
    <div class="auth-card">
      <h1>Reset Password</h1>
      <p class="muted">Enter your registered email address and we will provide you with password reset instructions.</p>
      
      <div id="forgot-err" class="alert alert-bad hidden" role="alert"></div>
      <div id="forgot-ok" class="alert alert-ok hidden" role="alert"></div>

      <form data-csrf id="forgot-form" novalidate>
        <div class="field">
          <label for="email">Account Email Address</label>
          <input class="input" type="email" id="email" name="email" placeholder="name@gmail.com" required>
        </div>
        <div class="form-actions" style="margin-top:20px;">
          <button type="submit" class="btn btn-primary btn-block">Send Reset Instructions</button>
        </div>
      </form>
      <p class="center muted" style="margin-top:20px;">
        Remembered your password? <a href="<?= e(url('login')) ?>">Back to Sign In</a>
      </p>
    </div>
  </main>
