(function () {
  let classesList = [];
  let trainersList = [];
  let roomsList = [];

  function renderList() {
    const tbody = document.getElementById('class-list');
    if (!tbody) return;
    tbody.innerHTML = classesList.map((c) => `
      <tr>
        <td><strong>${window.gfEscape(c.title)}</strong></td>
        <td>${window.gfEscape(c.day)} ${window.gfEscape(c.start)}–${window.gfEscape(c.end)}</td>
        <td>${window.gfEscape(c.trainerName)}</td>
        <td>${window.gfEscape(c.roomName)}</td>
        <td>${c.capacity} (${c.credits} cr)</td>
        <td><button type="button" class="btn btn-sm btn-ghost" data-retire="${c.id}">Retire</button></td>
      </tr>
    `).join('');
  }

  async function loadClasses() {
    const res = await window.gfApi.get('api/admin/classes');
    if (!res.ok) return;
    classesList = res.classes || [];
    trainersList = res.trainers || [];
    roomsList = res.rooms || [];

    const tSel = document.getElementById('c-trainer');
    const rSel = document.getElementById('c-room');
    if (tSel) {
      tSel.innerHTML = trainersList.map((t) => `<option value="${t.id}">${window.gfEscape(t.name)}</option>`).join('');
    }
    if (rSel) {
      rSel.innerHTML = roomsList.map((r) => `<option value="${r.id}">${window.gfEscape(r.name)}</option>`).join('');
    }
    renderList();
  }

  document.addEventListener('DOMContentLoaded', async () => {
    await loadClasses();

    document.getElementById('class-list')?.addEventListener('click', async (e) => {
      const b = e.target.closest('[data-retire]');
      if (!b || !await window.gfDialog.confirm('Retire this class? All future sessions are cancelled and booked members are refunded.', {
        title: 'Retire class?',
        confirmText: 'Retire class',
        cancelText: 'Keep class',
      })) return;
      const res = await window.gfApi.post('api/admin/deactivate-class', { id: Number(b.dataset.retire) });
      if (!res.ok) await window.gfDialog.alert(res.error || 'Could not retire class.', { title: 'Unable to retire class' });
      await loadClasses();
    });

    document.getElementById('class-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('conflict-alert');
      alertBox.classList.add('hidden');

      const res = await window.gfApi.post('api/admin/save-class', {
        title: document.getElementById('c-title').value.trim(),
        day: document.getElementById('c-day').value,
        start: document.getElementById('c-start').value,
        end: document.getElementById('c-end').value,
        trainerId: Number(document.getElementById('c-trainer').value),
        roomId: Number(document.getElementById('c-room').value),
        capacity: Number(document.getElementById('c-cap').value),
        credits: Number(document.getElementById('c-credits').value),
        repeat: document.getElementById('c-repeat')?.checked ?? true
      });

      if (!res.ok) {
        alertBox.textContent = res.error || 'Conflict: unable to schedule class.';
        alertBox.classList.remove('hidden');
        return;
      }

      e.target.reset();
      await loadClasses();
    });
  });
})();
