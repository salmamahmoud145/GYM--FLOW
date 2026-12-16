<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Fitness Trainers &amp; Instructors</h1>
        <p class="gf-page-sub">Manage instructor rosters, specialties, and contact details.</p>
      </header>

      <div class="gf-split">
        <div class="table-wrap">
          <table class="table" id="trainers-table">
            <thead>
              <tr>
                <th>Trainer Name</th>
                <th>Specialty &amp; Focus</th>
                <th>Email Address</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

        <form class="panel" data-csrf id="trainer-form">
          <h2 class="panel-title">Trainer Profile</h2>
          <input type="hidden" id="t-id">
          <div class="field">
            <label for="t-name">Trainer Name</label>
            <input class="input" id="t-name" required placeholder="e.g. Sam Rivera">
          </div>
          <div class="field">
            <label for="t-spec">Specialty / Discipline</label>
            <input class="input" id="t-spec" required placeholder="e.g. Strength, HIIT, Yoga">
          </div>
          <div class="field">
            <label for="t-email">Email Address</label>
            <input class="input" type="email" id="t-email" required placeholder="trainer@gmail.com">
          </div>
          <button class="btn btn-primary btn-block" type="submit" style="margin-top:14px;">Save Trainer</button>
        </form>
      </div>

      <div class="alert alert-info" style="margin-top:20px; background:var(--info-bg);">
        Trainer scheduling automatically verifies calendar availability and prevents overlapping room conflicts.
      </div>
    </main>
