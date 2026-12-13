<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Executive Reports &amp; Analytics</h1>
        <p class="gf-page-sub">Comprehensive performance tracking, check-in frequency, facility utilization, and membership revenue insights.</p>
      </header>

      <div class="gf-toolbar">
        <div class="field">
          <label for="report-type">Report Category</label>
          <select class="select" id="report-type">
            <option value="membership">Membership Activity &amp; Growth</option>
            <option value="usage">Facility Usage &amp; Check-ins</option>
            <option value="revenue">Payments &amp; Revenue Overview</option>
          </select>
        </div>
        <div class="field">
          <label for="date-from">From Date</label>
          <input class="input" type="date" id="date-from">
        </div>
        <div class="field">
          <label for="date-to">To Date</label>
          <input class="input" type="date" id="date-to">
        </div>
        <button type="button" class="btn btn-primary" id="run-report">Generate Report</button>
        <button type="button" class="btn btn-accent" id="export-csv">Export CSV</button>
        <button type="button" class="btn btn-ghost" id="export-pdf">Print / PDF</button>
      </div>

      <div class="table-wrap">
        <table class="table" id="report-table">
          <thead>
            <tr>
              <th>Performance Metric</th>
              <th>Current Value</th>
              <th>Strategic Notes &amp; Status</th>
            </tr>
          </thead>
          <tbody id="report-body"></tbody>
        </table>
      </div>
    </main>
