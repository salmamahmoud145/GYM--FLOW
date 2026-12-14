<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Member Profile</h1>
        <p class="gf-page-sub">Update your contact information, emergency phone, and view your current membership standing.</p>
      </header>

      <div class="gf-split">
        <section class="panel">
          <h2 class="panel-title">Personal Details</h2>
          <form data-csrf id="profile-form">
            <div class="form-grid">
              <div class="field">
                <label for="name">Full name</label>
                <input class="input" id="name" name="name" required>
              </div>
              <div class="field">
                <label for="phone">Phone number</label>
                <input class="input" id="phone" name="phone" type="tel" inputmode="tel" maxlength="30" placeholder="+1 (555) 000-0000">
              </div>
              <div class="field span-2">
                <label for="email">Email address</label>
                <input class="input" id="email" name="email" type="email" readonly style="background:var(--chalk); cursor:not-allowed;">
                <span class="field-hint">Email address is verified. Contact the reception desk for changes.</span>
              </div>
              <div class="field span-2">
                <label for="emergency">Emergency contact</label>
                <input class="input" id="emergency" name="emergency" placeholder="Name &amp; Phone (e.g. Sarah Smith — +1 555-0199)">
              </div>
            </div>
            <div class="form-actions" style="margin-top:20px;">
              <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
          </form>
          <p id="profile-saved" class="alert alert-ok hidden" style="margin-top:16px;">Profile changes saved successfully.</p>
          <p id="profile-error" class="alert alert-bad hidden" style="margin-top:16px;"></p>
        </section>

        <aside class="panel panel-flat" style="border:var(--line); box-shadow:var(--hard-sm);">
          <div class="gf-row">
            <span class="avatar" id="avatar-initials">ME</span>
            <div>
              <strong id="profile-display-name">Member</strong>
              <p class="muted" id="profile-joined-text" style="margin:0">Active Member</p>
            </div>
          </div>
          <dl class="kv" style="margin-top:20px">
            <dt>Current Plan</dt>
            <dd id="profile-plan-badge"><span class="badge badge-ok">Premium</span></dd>
            <dt>Class Credits</dt>
            <dd id="credit-balance">8</dd>
            <dt>Membership Status</dt>
            <dd id="profile-status-badge"><span class="badge badge-ok">Active</span></dd>
            <dt>Renewal Date</dt>
            <dd id="profile-renewal">2026-08-12</dd>
          </dl>
          <a class="btn btn-sm btn-block" style="margin-top:24px;" href="<?= e(url('member/subscription')) ?>">Manage Subscription</a>
        </aside>
      </div>
    </main>
