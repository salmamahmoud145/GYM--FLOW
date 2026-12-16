    document.addEventListener('DOMContentLoaded', async () => {
      let rooms = [];

      async function loadRooms() {
        const res = await window.gfApi.get('api/admin/rooms');
        if (res.ok) rooms = res.rooms || [];
        document.getElementById('rooms-body').innerHTML = rooms.map(r =>
          `<tr><td><strong>${window.gfEscape(r.name)}</strong></td><td><span class="spots">${r.capacity}</span> athletes</td><td><button type="button" class="btn btn-sm btn-ghost" data-r="${r.id}">Edit</button> <button type="button" class="btn btn-sm btn-ghost" data-del="${r.id}">Delete</button></td></tr>`
        ).join('');
      }

      await loadRooms();

      document.getElementById('rooms-body').addEventListener('click', async e => {
        const del = e.target.closest('[data-del]');
        if (del) {
          if (!await window.gfDialog.confirm('Delete this studio? Only unused studios can be deleted.', {
            title: 'Delete studio?',
            confirmText: 'Delete studio',
            cancelText: 'Keep studio',
          })) return;
          const d = await window.gfApi.post('api/admin/delete-room', { id: +del.dataset.del });
          if (!d.ok) await window.gfDialog.alert(d.error || 'Could not delete studio.', { title: 'Unable to delete studio' });
          await loadRooms();
          return;
        }
        const a = e.target.closest('[data-r]');
        if (!a) return;
        e.preventDefault();
        const r = rooms.find(x => x.id === +a.dataset.r);
        if (!r) return;
        document.getElementById('r-id').value = r.id;
        document.getElementById('r-name').value = r.name;
        document.getElementById('r-cap').value = r.capacity;
      });

      document.getElementById('room-form').addEventListener('submit', async e => {
        e.preventDefault();
        const id = document.getElementById('r-id').value;
        const res = await window.gfApi.post('api/admin/save-room', {
          id: id ? Number(id) : null,
          name: document.getElementById('r-name').value.trim(),
          capacity: Number(document.getElementById('r-cap').value)
        });
        if (!res.ok) {
          await window.gfDialog.alert(res.error || 'Could not save studio.', { title: 'Unable to save studio' });
          return;
        }
        e.target.reset();
        document.getElementById('r-id').value = '';
        await loadRooms();
      });
    });
  
