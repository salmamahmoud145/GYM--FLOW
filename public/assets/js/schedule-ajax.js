/**
 * GymFlow Public Class Schedule & Live Spots Polling
 * Fetches classes, trainers, and studios from api/schedule.
 */
(function () {
  let classesData = [];
  let trainersData = [];
  let roomsData = [];

  function spotsLeft(c) {
    return Math.max(0, c.capacity - c.booked);
  }

  function renderRows(classes) {
    const tbody = document.querySelector('#schedule-table tbody');
    if (!tbody) return;
    if (!classes.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="muted center" style="padding:20px;">No scheduled classes match the selected filters.</td></tr>';
      return;
    }

    tbody.innerHTML = classes.map((c) => {
      const left = spotsLeft(c);
      const full = left === 0;
      const dateStr = c.date ? ` <small class="muted">(${window.gfEscape(c.date)})</small>` : '';
      return `<tr data-class-id="${c.id}" class="${full ? 'row-full' : ''}">
        <td><strong>${window.gfEscape(c.title)}</strong></td>
        <td>${window.gfEscape(c.day)}${dateStr}</td>
        <td>${window.gfEscape(c.start)} – ${window.gfEscape(c.end)}</td>
        <td>${window.gfEscape(c.trainerName || '—')}</td>
        <td>${window.gfEscape(c.roomName || '—')}</td>
        <td class="spots-cell"><span class="spots" data-spots="${c.id}">${left}</span> / ${c.capacity}</td>
        <td>${full
          ? `<a class="btn btn-sm btn-ghost" href="${window.gfAsset('bookings')}?book=${c.id}">Full · Join Waitlist</a>`
          : `<a class="btn btn-sm btn-primary" href="${window.gfAsset('bookings')}?book=${c.id}">Book (${c.credits} cr)</a>`}</td>
      </tr>`;
    }).join('');
  }

  function filterClasses() {
    const day = document.getElementById('f-day')?.value || '';
    const trainer = document.getElementById('f-trainer')?.value || '';
    const room = document.getElementById('f-room')?.value || '';
    return classesData.filter((c) =>
      (!day || c.day === day) &&
      (!trainer || String(c.trainerId) === trainer) &&
      (!room || String(c.roomId) === room)
    );
  }

  async function refreshSpots() {
    const res = await window.gfApi.get('api/schedule/spots');
    if (!res.ok || !Array.isArray(res.spots)) return;

    res.spots.forEach((s) => {
      const cls = classesData.find((x) => x.id === s.id);
      if (cls) {
        cls.booked = s.booked;
        cls.capacity = s.capacity;
      }
      const el = document.querySelector(`[data-spots="${s.id}"]`);
      if (el) {
        const left = Math.max(0, s.capacity - s.booked);
        el.textContent = left;
        el.closest('tr')?.classList.toggle('row-full', left === 0);
      }
    });

    const st = document.getElementById('ajax-status');
    if (st) st.textContent = 'Last updated: ' + new Date().toLocaleTimeString() + ' (Live MySQL)';
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const res = await window.gfApi.get('api/schedule');
    if (res.ok) {
      classesData = res.classes || [];
      trainersData = res.trainers || [];
      roomsData = res.rooms || [];
    }

    const tSel = document.getElementById('f-trainer');
    const rSel = document.getElementById('f-room');
    if (tSel) {
      tSel.innerHTML = '<option value="">All Trainers</option>' +
        trainersData.map((t) => `<option value="${t.id}">${window.gfEscape(t.name)}</option>`).join('');
    }
    if (rSel) {
      rSel.innerHTML = '<option value="">All Studios</option>' +
        roomsData.map((r) => `<option value="${r.id}">${window.gfEscape(r.name)}</option>`).join('');
    }

    renderRows(filterClasses());
    document.getElementById('apply-filters')?.addEventListener('click', () => renderRows(filterClasses()));
    const st = document.getElementById('ajax-status');
    if (st) st.textContent = 'Last updated: ' + new Date().toLocaleTimeString() + ' (Live MySQL)';
    setInterval(refreshSpots, 8000);
  });
})();
