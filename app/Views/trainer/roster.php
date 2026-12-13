<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Class Roster &amp; Attendance</h1>
        <p class="gf-page-sub">Mark member attendance, track no-shows, and manage active session rosters.</p>
      </header>

      <div class="field" style="max-width:440px; margin-bottom:24px;">
        <label for="session">Select Assigned Session</label>
        <select class="select" id="session">
          <option value="">Loading sessions...</option>
        </select>
      </div>

      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Member Name</th>
              <th>Reservation Status</th>
              <th>Attendance Status</th>
            </tr>
          </thead>
          <tbody id="roster-body">
            <tr><td colspan="3" class="muted">Loading roster...</td></tr>
          </tbody>
        </table>
      </div>

      <div style="margin-top:24px;">
        <button type="button" class="btn btn-primary" id="save-roster">Save Attendance Roster</button>
      </div>
      <p id="roster-ok" class="alert alert-ok hidden" style="margin-top:16px;">Attendance roster saved successfully.</p>
      <p id="roster-err" class="alert alert-bad hidden" style="margin-top:16px;"></p>
    </main>
