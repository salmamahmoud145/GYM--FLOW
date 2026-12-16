(function () {
  let trainersList = [];

  function render() {
    const tbody = document.querySelector('#trainers-table tbody');
    if (!tbody) return;
    tbody.innerHTML = trainersList.map((t) => `
      <tr>
        <td><strong>${window.gfEscape(t.name)}</strong></td>
        <td>${window.gfEscape(t.specialty)}</td>
        <td>${window.gfEscape(t.email)}</td>
        <td><span class="badge ${t.status === 'active' ? 'badge-ok' : 'badge-off'}">${window.gfEscape(t.status)}</span></td>
        <td><a href="#" data-edit="${t.id}">Edit</a></td>
      </tr>
    `).join('');
  }

  async function loadTrainers() {
    const res = await window.gfApi.get('api/admin/trainers');
    if (res.ok) {
      trainersList = res.trainers || [];
    }
    render();
  }

  document.addEventListener('DOMContentLoaded', async () => {
    await loadTrainers();

    document.querySelector('#trainers-table')?.addEventListener('click', (e) => {
      const a = e.target.closest('[data-edit]');
      if (!a) return;
      e.preventDefault();
      const t = trainersList.find((x) => x.id === +a.dataset.edit);
      if (!t) return;
      document.getElementById('t-id').value = t.id;
      document.getElementById('t-name').value = t.name;
      document.getElementById('t-spec').value = t.specialty;
      document.getElementById('t-email').value = t.email;
    });

    document.getElementById('trainer-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const id = document.getElementById('t-id').value;
      const res = await window.gfApi.post('api/admin/save-trainer', {
        id: id ? Number(id) : null,
        name: document.getElementById('t-name').value.trim(),
        specialty: document.getElementById('t-spec').value.trim(),
        email: document.getElementById('t-email').value.trim()
      });
      if (!res.ok) {
        await window.gfDialog.alert(res.error || 'Could not save trainer.', { title: 'Unable to save trainer' });
        return;
      }
      if (res.temporaryPassword) {
        await window.gfDialog.alert('Trainer account created. Temporary password (shown once):\n\n' + res.temporaryPassword, {
          title: 'Trainer account created',
          confirmText: 'Done',
        });
      }
      e.target.reset();
      document.getElementById('t-id').value = '';
      await loadTrainers();
    });
  });
})();
