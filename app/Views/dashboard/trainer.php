<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Trainer Hub</h1>
        <p class="gf-page-sub" id="trainer-greet">View your assigned classes, manage attendee rosters, and track member session participation.</p>
      </header>

      <div class="gf-grid gf-cols-3">
        <div class="tile tile-cobalt">
          <span class="tile-label">Assigned Sessions</span>
          <span class="tile-value" id="t-sessions-count">—</span>
          <span class="tile-note" style="color:#D6F5E6;" id="t-sessions-note">Upcoming scheduled classes</span>
        </div>
        <div class="tile">
          <span class="tile-label">Registered Athletes</span>
          <span class="tile-value" id="t-athletes-count">—</span>
          <span class="tile-note muted">Across assigned classes</span>
        </div>
        <div class="tile tile-tape">
          <span class="tile-label">Pending Rosters</span>
          <span class="tile-value" id="t-rosters-count">—</span>
          <span class="tile-note" style="font-weight:700;">Sessions ready to mark</span>
        </div>
      </div>

      <div class="gf-row" style="margin-top:28px">
        <a class="btn btn-primary btn-lg" href="<?= e(url('trainer/roster')) ?>">Open Attendance Roster</a>
        <a class="btn btn-ghost" href="<?= e(url('schedule')) ?>">View Full Schedule</a>
      </div>

      <section class="panel" style="margin-top:32px;">
        <h2 class="panel-title">My Assigned Sessions</h2>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Class</th>
                <th>Schedule</th>
                <th>Studio</th>
                <th>Enrolled</th>
                <th>Roster</th>
              </tr>
            </thead>
            <tbody id="t-sessions-body">
              <tr><td colspan="5" class="muted">Loading sessions...</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </main>
