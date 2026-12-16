<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Class Master Schedule</h1>
        <p class="gf-page-sub">Schedule weekly recurring group classes with automatic trainer and room conflict detection.</p>
      </header>

      <div id="conflict-alert" class="alert alert-bad hidden"></div>

      <form class="panel" data-csrf id="class-form">
        <h2 class="panel-title">Add / Schedule Workout Class</h2>
        <div class="form-grid">
          <div class="field">
            <label for="c-title">Class Title</label>
            <input class="input" id="c-title" placeholder="e.g. Morning HIIT" required>
          </div>
          <div class="field">
            <label for="c-day">Day of Week</label>
            <select class="select" id="c-day">
              <option>Mon</option><option>Tue</option><option>Wed</option><option>Thu</option><option>Fri</option><option>Sat</option><option>Sun</option>
            </select>
          </div>
          <div class="field">
            <label for="c-start">Start Time</label>
            <input class="input" type="time" id="c-start" required>
          </div>
          <div class="field">
            <label for="c-end">End Time</label>
            <input class="input" type="time" id="c-end" required>
          </div>
          <div class="field">
            <label for="c-trainer">Assigned Trainer</label>
            <select class="select" id="c-trainer"></select>
          </div>
          <div class="field">
            <label for="c-room">Studio Location</label>
            <select class="select" id="c-room"></select>
          </div>
          <div class="field">
            <label for="c-cap">Capacity (Spots)</label>
            <input class="input" type="number" id="c-cap" min="1" value="20">
          </div>
          <div class="field">
            <label for="c-credits">Credit Cost</label>
            <input class="input" type="number" id="c-credits" min="1" value="1">
          </div>
          <div class="field span-2">
            <label class="check"><input type="checkbox" id="c-repeat" checked> Repeat schedule weekly</label>
          </div>
        </div>
        <button class="btn btn-primary btn-lg" type="submit" style="margin-top:16px;">Publish Class</button>
      </form>

      <div class="table-wrap" style="margin-top:32px">
        <table class="table">
          <thead>
            <tr>
              <th>Class Title</th>
              <th>Schedule Time</th>
              <th>Instructor</th>
              <th>Studio</th>
              <th>Capacity</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="class-list"></tbody>
        </table>
      </div>
    </main>
