  <div class="gf-container">
    <header class="gf-page-head">
      <h1 class="gf-page-title">Weekly Class Schedule</h1>
      <p class="gf-page-sub">Explore our comprehensive group training sessions. Filter by day, trainer, or studio to find your next workout.</p>
    </header>

    <div class="gf-toolbar">
      <div class="field">
        <label for="f-day">Day of the Week</label>
        <select class="select" id="f-day">
          <option value="">All Days</option>
          <option>Mon</option><option>Tue</option><option>Wed</option><option>Thu</option><option>Fri</option><option>Sat</option>
        </select>
      </div>
      <div class="field">
        <label for="f-trainer">Master Trainer</label>
        <select class="select" id="f-trainer"><option value="">All Trainers</option></select>
      </div>
      <div class="field">
        <label for="f-room">Studio / Space</label>
        <select class="select" id="f-room"><option value="">All Studios</option></select>
      </div>
      <button type="button" class="btn btn-primary" id="apply-filters">Filter Schedule</button>
    </div>

    <div class="table-wrap">
      <table class="table" id="schedule-table">
        <thead>
          <tr>
            <th>Workout Class</th>
            <th>Day</th>
            <th>Time Slot</th>
            <th>Instructor</th>
            <th>Studio Location</th>
            <th>Available Spots</th>
            <th>Reservation</th>
          </tr>
        </thead>
        <tbody>
          <tr><td colspan="7" class="muted">Loading schedule...</td></tr>
        </tbody>
      </table>
    </div>
    <p class="muted" id="ajax-status" style="margin-top:14px; font-size:0.88rem;">Live schedule active</p>
  </div>
