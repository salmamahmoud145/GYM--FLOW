<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Class Reservations</h1>
        <p class="gf-page-sub">Manage your upcoming group workouts, track waitlists, and view past attendance history.</p>
      </header>

      <div class="alert alert-info" style="background:var(--info-bg)">
        <strong>Reservation Policy:</strong> You may cancel or reschedule up to 2 hours before session start with full credit refund.
      </div>

      <section class="panel" id="book-panel">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; margin-bottom:14px;">
          <h2 class="panel-title" style="margin:0;">Book a Class</h2>
          <span style="font-size:0.95rem; font-weight:700;">Balance: <span id="credit-display" style="color:var(--cobalt); font-size:1.2rem;">8</span> Credits</span>
        </div>
        <form data-csrf id="book-form" class="gf-row">
          <div class="field gf-grow" style="margin-bottom:0;">
            <label for="book-class">Choose Workout Session</label>
            <select class="select" id="book-class" required></select>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:20px;">Confirm Booking</button>
        </form>
        <p id="book-msg" class="alert alert-bad hidden" style="margin-top:14px;"></p>
        <p id="book-success-msg" class="alert alert-ok hidden" style="margin-top:14px;"></p>
      </section>

      <div class="tabs" role="tablist" style="margin-top:32px;">
        <button type="button" class="tab is-active" data-tab="upcoming">Upcoming Sessions</button>
        <button type="button" class="tab" data-tab="waitlist">Waitlist</button>
        <button type="button" class="tab" data-tab="past">Completed History</button>
      </div>

      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Class Title</th>
              <th>Schedule</th>
              <th>Status</th>
              <th>Credits</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="bookings-body"></tbody>
        </table>
      </div>
    </main>
