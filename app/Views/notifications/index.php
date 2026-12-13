<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Notifications &amp; Alerts</h1>
        <p class="gf-page-sub">Club announcements, reservation updates, and membership notifications.</p>
      </header>

      <ul class="panel feed" id="notif-list" style="margin-bottom:28px;">
        <li class="muted">Loading notifications...</li>
      </ul>

      <form class="panel" data-csrf id="prefs-form">
        <h2 class="panel-title" style="font-size:1.4rem;">Notification Preferences</h2>
        <div style="display:flex; flex-direction:column; gap:12px; margin:16px 0;">
          <label class="check"><input type="checkbox" checked> Class booking &amp; waitlist status updates</label>
          <label class="check"><input type="checkbox" checked> Membership renewal &amp; billing reminders</label>
          <label class="check"><input type="checkbox" checked> Freeze request approval notifications</label>
          <label class="check"><input type="checkbox"> Special events and fitness workshops</label>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="button" id="save-prefs">Save Preferences</button>
        </div>
        <p id="prefs-saved" class="alert alert-ok hidden" style="margin-top:14px;">Notification preferences saved.</p>
      </form>
    </main>
