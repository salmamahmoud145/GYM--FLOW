<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Welcome back</h1>
        <p class="gf-page-sub" id="member-greet">Ready for your next high-performance training session?</p>
      </header>

      <div id="dash-freeze-alert" class="alert hidden" style="margin-bottom:24px;"></div>

      <div class="gf-grid gf-cols-4">
        <div class="tile">
          <span class="tile-label">Class Credits</span>
          <span class="tile-value" id="dash-credits">—</span>
          <span class="tile-note muted">Available for booking</span>
        </div>
        <div class="tile tile-tape">
          <span class="tile-label">Active Bookings</span>
          <span class="tile-value" id="dash-bookings" style="font-size:3.2rem">0</span>
          <span class="tile-note" style="font-weight:700;">Upcoming sessions</span>
        </div>
        <div class="tile">
          <span class="tile-label">Current Plan</span>
          <span class="tile-value" id="dash-plan" style="font-size:2.2rem">—</span>
          <span class="tile-note muted" id="dash-status">—</span>
        </div>
        <div class="tile tile-cobalt">
          <span class="tile-label">Attended Sessions</span>
          <span class="tile-value" id="dash-streak" style="font-size:3.2rem">0</span>
          <span class="tile-note" style="color:#D6F5E6;">Keep the momentum!</span>
        </div>
      </div>

      <div class="gf-row" style="margin-top:28px">
        <a class="btn btn-primary" href="<?= e(url('schedule')) ?>">Browse Class Schedule</a>
        <a class="btn btn-accent" href="<?= e(url('bookings')) ?>">My Bookings</a>
        <a class="btn btn-ghost" href="<?= e(url('member/profile')) ?>">Edit Profile</a>
        <a class="btn btn-ghost" href="<?= e(url('member/freeze')) ?>">Freeze Membership</a>
      </div>

      <section class="panel" style="margin-top:32px">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
          <h2 class="panel-title" style="margin:0;">Recent Notifications</h2>
          <a href="<?= e(url('notifications')) ?>" style="font-size:0.9rem;">View All</a>
        </div>
        <ul class="feed" id="dash-feed">
          <li class="muted">Loading notifications...</li>
        </ul>
      </section>
    </main>
