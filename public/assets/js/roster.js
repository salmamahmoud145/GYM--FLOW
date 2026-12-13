document.addEventListener('DOMContentLoaded', async () => {
      const sel = document.getElementById('session');
      const tbody = document.getElementById('roster-body');
      const okBox = document.getElementById('roster-ok');
      const errBox = document.getElementById('roster-err');

      async function loadRoster(sessionId) {
        if (!sessionId) {
          tbody.innerHTML = '<tr><td colspan="3" class="muted center" style="padding:18px;">No session selected.</td></tr>';
          return;
        }
        const res = await window.gfApi.get(`api/trainer/roster?session_id=${encodeURIComponent(sessionId)}`);
        if (!res.ok) {
          tbody.innerHTML = `<tr><td colspan="3" class="muted center">${window.gfEscape(res.error || 'Could not load roster.')}</td></tr>`;
          return;
        }
        const roster = res.roster || [];
        if (!roster.length) {
          tbody.innerHTML = '<tr><td colspan="3" class="muted center" style="padding:20px;">No members booked in this session yet.</td></tr>';
          return;
        }

        tbody.innerHTML = roster.map(r => `
          <tr data-booking-id="${r.bookingId}">
            <td>
              <strong>${window.gfEscape(r.memberName)}</strong>
              <small style="display:block; color:var(--muted);">${window.gfEscape(r.memberEmail)}</small>
            </td>
            <td><span class="badge ${r.bookingStatus === 'no_show' ? 'badge-warn' : 'badge-ok'}">${window.gfEscape(r.bookingStatus)}</span></td>
            <td>
              <select class="select att-select" style="max-width:180px">
                <option value="present" ${r.attendanceStatus === 'present' ? 'selected' : ''}>Present</option>
                <option value="late" ${r.attendanceStatus === 'late' ? 'selected' : ''}>Late Arrival</option>
                <option value="absent" ${r.attendanceStatus === 'absent' ? 'selected' : ''}>Absent / No-show</option>
              </select>
            </td>
          </tr>
        `).join('');
      }

      const sessRes = await window.gfApi.get('api/trainer/sessions');
      const sessions = sessRes.ok ? (sessRes.sessions || []) : [];

      if (!sessions.length) {
        sel.innerHTML = '<option value="">No assigned sessions</option>';
        tbody.innerHTML = '<tr><td colspan="3" class="muted center" style="padding:20px;">No scheduled sessions found.</td></tr>';
        return;
      }

      sel.innerHTML = sessions.map(s => `<option value="${s.id}">${window.gfEscape(s.label)}</option>`).join('');
      const urlSess = new URLSearchParams(window.location.search).get('session');
      if (urlSess && sessions.some(s => String(s.id) === String(urlSess))) {
        sel.value = urlSess;
      }

      await loadRoster(sel.value);

      sel.addEventListener('change', () => loadRoster(sel.value));

      document.getElementById('save-roster').addEventListener('click', async () => {
        okBox.classList.add('hidden');
        errBox.classList.add('hidden');

        const entries = Array.from(tbody.querySelectorAll('tr[data-booking-id]')).map(tr => ({
          bookingId: Number(tr.dataset.bookingId),
          status: tr.querySelector('.att-select').value
        }));

        const saveRes = await window.gfApi.post('api/trainer/save-roster', {
          session_id: Number(sel.value),
          entries
        });

        if (!saveRes.ok) {
          errBox.textContent = saveRes.error || 'Could not save attendance.';
          errBox.classList.remove('hidden');
          return;
        }

        okBox.classList.remove('hidden');
        await loadRoster(sel.value);
        setTimeout(() => okBox.classList.add('hidden'), 4000);
      });
    });
  
