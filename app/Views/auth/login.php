  <main class="auth-wrap">
    <div class="auth-card">
      <h1>Log in</h1>
      <p class="muted">Access your personalized GymFlow dashboard, schedules, and bookings.</p>
      
      <div id="register-success-alert" class="alert alert-ok hidden" role="alert"></div>
      <div id="lockout-alert" class="alert alert-bad hidden" role="alert"></div>
      <div id="login-error" class="field-error hidden" role="alert"></div>

      <form id="login-form" data-csrf novalidate data-redirect="<?= e($redirect ?? '') ?>">
        <div class="field">
          <label for="email">Email address</label>
          <input class="input" type="email" id="email" name="email" placeholder="name@gmail.com" required autocomplete="username">
        </div>
        <div class="field">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <label for="password">Password</label>
            <a href="<?= e(url('forgot-password')) ?>" style="font-size:0.88rem;">Forgot password?</a>
          </div>
          <input class="input" type="password" id="password" name="password" maxlength="72" placeholder="••••••••" required autocomplete="current-password">
        </div>
        <div class="field">
          <label class="check"><input type="checkbox" name="remember" checked> Remember me on this device</label>
        </div>
        <div class="form-actions" style="margin-top:16px;">
          <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </div>
      </form>

      <div style="border-top:2px solid var(--concrete); margin-top:24px; padding-top:18px;">
        <p class="muted center" style="margin:0;">
          Don't have a membership yet? <a href="<?= e(url('register')) ?>"><strong>Join GymFlow today</strong></a>
        </p>
      </div>
    </div>
  </main>
