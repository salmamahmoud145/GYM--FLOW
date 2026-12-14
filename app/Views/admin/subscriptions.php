<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Member Subscriptions</h1>
        <p class="gf-page-sub">Monitor member subscription lifecycles, renewal dates, active plan tiers, and manage membership freeze applications and reception fees.</p>
      </header>

      <section class="panel" style="margin-bottom:32px;">
        <h2 class="panel-title" style="font-size:1.5rem;">Active Subscriptions</h2>
        <div class="table-wrap">
          <table class="table" id="subscriptions-table">
            <thead>
              <tr>
                <th>Member</th>
                <th>Plan Tier</th>
                <th>Start Date</th>
                <th>Expiry / Renewal</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="sub-tbody">
              <tr><td colspan="6" class="muted">Loading subscriptions...</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="panel" style="margin-bottom:32px; border-top:6px solid var(--cobalt);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
          <div>
            <h2 class="panel-title" style="margin:0; font-size:1.5rem;">Pending Reception Payments</h2>
            <p class="muted" style="margin:4px 0 0;">Verify payments collected in-person or at the front desk before plan activation.</p>
          </div>
          <span class="badge" id="reception-pay-badge">0 Pending</span>
        </div>

        <div id="admin-pay-alert" class="alert alert-ok hidden" role="alert"></div>

        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Transaction ID</th>
                <th>Member Name &amp; Email</th>
                <th>Requested Plan</th>
                <th>Amount</th>
                <th>Date Logged</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="admin-pay-tbody"></tbody>
          </table>
        </div>
      </section>

      <section class="panel" style="border-top:6px solid var(--tape);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
          <div>
            <h2 class="panel-title" style="margin:0; font-size:1.5rem;">Membership Freeze Applications</h2>
            <p class="muted" style="margin:4px 0 0;">Review hold requests submitted by members.</p>
          </div>
          <span class="badge" id="freeze-sub-badge">0 Pending</span>
        </div>

        <div id="freeze-sub-alert" class="alert alert-ok hidden" role="alert"></div>

        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Member</th>
                <th>Plan</th>
                <th>Requested Hold</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="freeze-sub-tbody"></tbody>
          </table>
        </div>
      </section>
    </main>
