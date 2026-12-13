<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Reception Check-in Desk</h1>
        <p class="gf-page-sub">Fast front-desk member check-in, keycard verification, and reception fee confirmation.</p>
      </header>

      <div class="gf-split">
        <form class="panel" data-csrf id="checkin-form">
          <h2 class="panel-title">Member Verification</h2>
          <div class="field">
            <label for="member-q">Member Email Address or ID</label>
            <input class="input" id="member-q" placeholder="e.g. member@gmail.com or 3" required>
            <span class="field-hint">Checks real-time membership standing, freeze holds, and pending fees</span>
          </div>
          <button class="btn btn-primary btn-lg" type="submit" style="margin-top:14px;">Verify &amp; Check In</button>
          
          <div id="checkin-alert" class="alert hidden" style="margin-top:20px;"></div>
          <div id="checkin-pending-payment-wrap" class="hidden" style="margin-top:20px;"></div>
        </form>

        <div class="panel panel-flat" style="border:var(--line); box-shadow:var(--hard-sm);">
          <h3 style="text-transform:uppercase; font-size:1.3rem;">Session Check-in Log</h3>
          <ul class="feed" id="visit-feed" style="margin-top:16px;">
            <li class="muted">Waiting for first check-in of the session...</li>
          </ul>
        </div>
      </div>

      <section class="panel" style="margin-top:36px; border-top:6px solid var(--tape);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; margin-bottom:16px;">
          <div>
            <h2 class="panel-title" style="margin:0; font-size:1.5rem;">Reception Payments Queue</h2>
            <p class="muted" style="margin:4px 0 0;">Confirm in-person payments collected at the reception desk to activate member plans.</p>
          </div>
          <span class="badge" id="reception-queue-badge">0 Pending</span>
        </div>

        <div id="reception-pay-alert" class="alert alert-ok hidden"></div>

        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Transaction ID</th>
                <th>Member</th>
                <th>Requested Tier</th>
                <th>Amount Due</th>
                <th>Date Logged</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="reception-queue-body">
              <tr><td colspan="6" class="muted">Loading pending reception payments...</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </main>
