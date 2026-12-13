document.addEventListener('DOMContentLoaded', async () => {
      const s = window.gfSession();
      if (s) {
        document.getElementById('trainer-greet').textContent = `Welcome, ${s.name} — Manage your assigned classes and member attendance.`;
      }

      const res = await window.gfApi.get('api/trainer/dashboard');
      if (!res.ok) return;

      document.getElementById('t-sessions-count').textContent = res.sessionCount ?? 0;
      document.getElementById('t-athletes-count').textContent = res.totalAthletes ?? 0;
      document.getElementById('t-rosters-count').textContent = res.pendingRosters ?? 0;

      const sessions = res.sessions || [];
      const tbody = document.getElementById('t-sessions-body');
      if (!sessions.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="muted center" style="padding:18px;">No upcoming sessions assigned.</td></tr>';
        return;
      }

      tbody.innerHTML = sessions.map(sess => `
        <tr>
          <td><strong>${window.gfEscape(sess.title)}</strong></td>
          <td>${window.gfEscape(sess.day)} ${window.gfEscape(sess.start)}–${window.gfEscape(sess.end)} <small class="muted">(${window.gfEscape(sess.date)})</small></td>
          <td>${window.gfEscape(sess.room)}</td>
          <td>${sess.athleteCount} athlete(s)</td>
          <td><a class="btn btn-sm btn-primary" href="${window.gfAsset('trainer/roster')}?session=${sess.id}">Mark Attendance</a></td>
        </tr>
      `).join('');
    });