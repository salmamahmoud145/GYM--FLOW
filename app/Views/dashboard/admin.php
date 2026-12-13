<main class="gf-main">
      <header class="gf-page-head gf-row">
        <div class="gf-grow">
          <h1 class="gf-page-title">Executive Overview</h1>
          <p class="gf-page-sub">Real-time facility operations, membership status, class rosters, and pending member requests.</p>
        </div>
      </header>

      <div class="gf-grid gf-cols-4">
        <div class="tile tile-ink">
          <span class="tile-label">Total Members</span>
          <span class="tile-value" id="kpi-total-members">—</span>
          <span class="tile-note" style="color:#A4A9E8;">Registered in system</span>
        </div>
        <div class="tile">
          <span class="tile-label">Scheduled Sessions</span>
          <span class="tile-value" id="kpi-classes">—</span>
          <span class="tile-note muted" id="kpi-studios">Active studios</span>
        </div>
        <div class="tile tile-tape">
          <span class="tile-label">Pending Freezes</span>
          <span class="tile-value" id="kpi-pending-freezes">—</span>
          <span class="tile-note" style="font-weight:700;">Needs review below</span>
        </div>
        <div class="tile tile-cobalt">
          <span class="tile-label">Today's Check-ins</span>
          <span class="tile-value" id="kpi-checkins">—</span>
          <span class="tile-note" style="color:#D6F5E6;">Front desk &amp; attendance</span>
        </div>
      </div>

      <section class="panel" style="margin-top:32px; border-top: 6px solid var(--tape);" id="freeze-admin-section">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
          <div>
            <h2 class="panel-title" style="margin:0;">Pending Membership Freeze Requests</h2>
            <p class="muted" style="margin:4px 0 0;">Review member-submitted freeze requests. Approving a request will pause billing and update member status to frozen.</p>
          </div>
          <span class="badge badge-warn" id="pending-count-badge">0 Pending Requests</span>
        </div>

        <div id="freeze-admin-alert" class="alert alert-ok hidden" role="alert"></div>

        <div class="table-wrap">
          <table class="table" id="freeze-admin-table">
            <thead>
              <tr>
                <th>Member</th>
                <th>Plan</th>
                <th>Freeze Period</th>
                <th>Reason</th>
                <th>Submitted</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="freeze-requests-body">
              <tr><td colspan="7" class="muted">Loading requests...</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="panel chart-panel" style="margin-top:32px">
        <h2 class="panel-title">Weekly Class Bookings by Day</h2>
        <canvas id="attendance-chart" height="120"></canvas>
      </section>

      <section class="panel" style="margin-top:24px">
        <h2 class="panel-title">Administrative Quick Actions</h2>
        <div class="gf-row">
          <a class="btn btn-sm btn-primary" href="<?= e(url('admin/members')) ?>">Manage Members</a>
          <a class="btn btn-sm" href="<?= e(url('admin/subscriptions')) ?>">Subscriptions &amp; Freezes</a>
          <a class="btn btn-sm" href="<?= e(url('admin/plans')) ?>">Edit Plans &amp; Pricing</a>
          <a class="btn btn-sm" href="<?= e(url('admin/classes')) ?>">Class Scheduling</a>
          <a class="btn btn-sm" href="<?= e(url('reception/check-in')) ?>">Front-Desk Check-in</a>
          <a class="btn btn-sm" href="<?= e(url('admin/reports')) ?>">Reports &amp; Export</a>
        </div>
      </section>
    </main>
