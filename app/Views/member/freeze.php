<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Freeze Membership</h1>
        <p class="gf-page-sub">Temporarily pause your billing and membership period for medical reasons, injury, or travel. Requests are reviewed and verified by the club administration.</p>
      </header>

      <section id="freeze-status-section" class="hidden" style="margin-bottom:32px;">
        <div class="panel" style="border-left: 6px solid var(--cobalt);">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
            <h2 class="panel-title" style="margin:0; font-size:1.5rem;">Current Freeze Request Status</h2>
            <span id="current-status-badge" class="badge"></span>
          </div>
          <div class="gf-grid gf-cols-3" style="margin-top:16px;">
            <div class="tile tile-flat" style="padding:14px; background:var(--chalk);">
              <span class="tile-label" style="font-size:0.85rem;">Start Date</span>
              <strong id="disp-start" style="font-size:1.25rem;">—</strong>
            </div>
            <div class="tile tile-flat" style="padding:14px; background:var(--chalk);">
              <span class="tile-label" style="font-size:0.85rem;">End Date</span>
              <strong id="disp-end" style="font-size:1.25rem;">—</strong>
            </div>
            <div class="tile tile-flat" style="padding:14px; background:var(--chalk);">
              <span class="tile-label" style="font-size:0.85rem;">Submitted On</span>
              <span id="disp-submitted" style="font-weight:700; font-size:1.1rem;">—</span>
            </div>
          </div>
          <div style="margin-top:16px; padding:12px 16px; background:var(--paper); border:2px solid var(--concrete);">
            <strong style="display:block; font-size:0.9rem; color:var(--muted); margin-bottom:4px;">Stated Reason:</strong>
            <p id="disp-reason" style="margin:0; font-style:italic;">—</p>
          </div>
          <div id="disp-admin-notes-wrap" class="hidden" style="margin-top:12px; padding:12px 16px; background:var(--info-bg); border:var(--line);">
            <strong style="color:var(--ink);">Admin Note:</strong>
            <span id="disp-admin-notes"></span>
          </div>
          <div id="new-req-btn-wrap" class="hidden" style="margin-top:16px;">
            <button type="button" class="btn btn-sm btn-accent" id="btn-show-form">Submit New Request</button>
          </div>
        </div>
      </section>

      <section id="freeze-form-section">
        <form class="panel" style="max-width:620px" data-csrf id="freeze-form">
          <h2 class="panel-title" style="font-size:1.5rem;">Request Membership Pause</h2>
          <p class="muted" style="margin-bottom:20px;">Please specify the dates and reason for your requested hold. Freezes can range from 14 days up to 90 consecutive days.</p>
          
          <div id="form-error" class="alert alert-bad hidden" role="alert"></div>
          <div id="freeze-ok" class="alert alert-ok hidden" role="alert">
            <p style="margin:0;">Your freeze request has been submitted successfully and is currently <strong>Pending Admin Approval</strong>.</p>
          </div>

          <div class="form-grid">
            <div class="field">
              <label for="freeze-start">Pause start date <span class="req">*</span></label>
              <input class="input" type="date" id="freeze-start" name="start" required>
            </div>
            <div class="field">
              <label for="freeze-end">Pause end date <span class="req">*</span></label>
              <input class="input" type="date" id="freeze-end" name="end" required>
            </div>
          </div>

          <div class="field">
            <label for="freeze-reason">Reason for freeze <span class="req">*</span></label>
            <textarea class="textarea" id="freeze-reason" name="reason" placeholder="Please describe why you need to pause your membership (e.g., medical leave, surgery recovery, temporary work relocation)..." required></textarea>
            <span class="field-hint">Medical freezes may require documentation upon return.</span>
          </div>

          <div class="form-actions" style="margin-top:20px;">
            <button type="submit" class="btn btn-primary btn-lg" id="submit-freeze-btn">Submit Freeze Request</button>
            <a class="btn btn-ghost" href="<?= e(url('dashboard/member')) ?>">Cancel</a>
          </div>
        </form>
      </section>

      <section style="margin-top:40px;">
        <h2 class="panel-title" style="font-size:1.4rem;">Freeze Request History</h2>
        <div class="table-wrap">
          <table class="table" id="freeze-history-table">
            <thead>
              <tr>
                <th>Submitted</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Reason</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="freeze-history-body">
              <tr><td colspan="5" class="muted">Loading request history...</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </main>
