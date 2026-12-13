<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">My Membership Subscription</h1>
        <p class="gf-page-sub">View your current membership tier, billing cycle dates, or manage your enrollment status.</p>
      </header>

      <div id="sub-alert-box" class="alert alert-info">
        <p style="margin:0;">Loading your membership details...</p>
      </div>

      <div id="pending-pay-alert" class="alert alert-warn hidden"></div>

      <div class="gf-grid gf-cols-3" style="margin-bottom:24px">
        <div class="tile tile-cobalt" id="tile-status-card">
          <span class="tile-label">Plan Tier</span>
          <span class="tile-value" id="sub-plan-val" style="font-size:2.4rem">—</span>
          <span class="tile-note" style="color:#D6F5E6;" id="sub-status-val">—</span>
        </div>
        <div class="tile">
          <span class="tile-label">Commencement Date</span>
          <span class="tile-value" id="sub-start-val" style="font-size:2rem">—</span>
          <span class="tile-note muted">Initial membership start</span>
        </div>
        <div class="tile tile-tape">
          <span class="tile-label">Next Renewal Date</span>
          <span class="tile-value" id="sub-end-val" style="font-size:2rem">—</span>
          <span class="tile-note" style="font-weight:700;">Billing cycle</span>
        </div>
      </div>

      <div id="active-management-bar" class="panel panel-flat" style="margin-bottom:28px; background:var(--paper); border:var(--line); padding:18px 22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div style="max-width:680px;">
          <h3 style="margin:0 0 4px; font-size:1.15rem; text-transform:uppercase;">Subscription Management</h3>
          <p class="muted" style="margin:0; font-size:0.92rem; line-height:1.45;">
            To change your membership tier or stop recurring access, you must cancel your active membership first. This prevents duplicate billing and allows you to select a new plan immediately.
          </p>
        </div>
        <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm" id="btn-renew-card">Renew (card)</button>
          <button type="button" class="btn btn-ghost btn-sm" id="btn-renew-reception">Renew (pay at reception)</button>
          <button type="button" class="btn btn-danger btn-sm" id="btn-cancel-membership">Cancel Active Membership</button>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('member/freeze')) ?>">Request Freeze</a>
        </div>
      </div>

      <section class="panel">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; margin-bottom:18px;">
          <div>
            <h2 class="panel-title" id="plans-section-title" style="margin:0;">Enroll In / Change Membership Plan</h2>
            <p class="muted" id="plans-section-sub" style="margin:4px 0 0;">Compare available membership tiers and select your preferred plan.</p>
          </div>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('member/freeze')) ?>">Need a temporary pause? Request Freeze &rarr;</a>
        </div>

        <div class="gf-grid gf-cols-3" id="subscribe-plans"></div>

        <div id="plan-select-notice" class="alert hidden" style="margin-top:20px;"></div>

        <div class="form-actions" style="margin-top:24px;">
          <a class="btn btn-primary btn-lg is-disabled" id="subscribe-continue" href="<?= e(url('member/payment')) ?>">Continue to Payment</a>
          <a class="btn btn-ghost" href="<?= e(url('member/freeze')) ?>">Request Membership Freeze</a>
        </div>
      </section>
    </main>
