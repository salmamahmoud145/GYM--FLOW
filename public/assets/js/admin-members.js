(function () {
  let membersList = [];

  function badge(status) {
    const map = { active: 'badge-ok', expiring: 'badge-warn', expired: 'badge-bad', frozen: 'badge-info', cancelled: 'badge-bad' };
    return `<span class="badge ${map[status] || 'badge-off'}">${window.gfEscape(status)}</span>`;
  }

  function render(filter) {
    const tbody = document.querySelector('#members-table tbody');
    if (!tbody) return;
    const searchInput = document.getElementById('search');
    const status = document.getElementById('status-filter')?.value || '';
    const q = (typeof filter === 'string' ? filter : (searchInput?.value || '')).toLowerCase();

    const filtered = membersList.filter((r) =>
      (!status || r.status === status) &&
      (!q || r.name.toLowerCase().includes(q) || r.email.toLowerCase().includes(q))
    );

    if (!filtered.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="muted center" style="padding:20px;">No matching members found.</td></tr>';
      return;
    }

    tbody.innerHTML = filtered.map((r) => `
      <tr data-id="${r.id}">
        <td><strong>${window.gfEscape(r.name)}</strong></td>
        <td>${window.gfEscape(r.email)}</td>
        <td><span class="badge badge-info">${window.gfEscape(r.plan)}</span></td>
        <td>${badge(r.status)}</td>
        <td>${window.gfEscape(r.joined)}</td>
        <td class="table-actions">
          <button type="button" class="btn btn-sm btn-ghost" data-edit="${r.id}">Edit</button>
          <button type="button" class="btn btn-sm btn-ghost danger" data-del="${r.id}">Deactivate</button>
        </td>
      </tr>
    `).join('');
  }

  async function loadMembers() {
    const res = await window.gfApi.get('api/admin/members');
    if (res.ok) {
      membersList = res.members || [];
    }
    render();
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const modal = document.getElementById('member-modal');
    const form = document.getElementById('member-form');

    await loadMembers();

    document.getElementById('search')?.addEventListener('input', (e) => render(e.target.value));
    document.getElementById('status-filter')?.addEventListener('change', () => render());

    document.getElementById('btn-add-member')?.addEventListener('click', () => {
      document.getElementById('modal-title').textContent = 'Add New Member';
      form.reset();
      document.getElementById('m-id').value = '';
      modal.classList.remove('hidden');
    });

    document.getElementById('modal-close')?.addEventListener('click', () => modal.classList.add('hidden'));

    document.querySelector('#members-table tbody')?.addEventListener('click', async (e) => {
      const edit = e.target.closest('[data-edit]');
      const del = e.target.closest('[data-del]');

      if (edit) {
        e.preventDefault();
        const r = membersList.find((x) => x.id === +edit.dataset.edit);
        if (!r) return;
        document.getElementById('modal-title').textContent = 'Edit Member Profile';
        document.getElementById('m-id').value = r.id;
        document.getElementById('m-name').value = r.name;
        document.getElementById('m-email').value = r.email;
        document.getElementById('m-plan').value = r.plan;
        document.getElementById('m-status').value = r.status;
        modal.classList.remove('hidden');
      }

      if (del) {
        e.preventDefault();
        const memberId = +del.dataset.del;
        if (await window.gfDialog.confirm('Are you sure you want to deactivate this member account?', {
          title: 'Deactivate member?',
          confirmText: 'Deactivate member',
          cancelText: 'Keep member',
        })) {
          const res = await window.gfApi.post('api/admin/deactivate-member', { id: memberId });
          if (res.ok) {
            membersList = res.members || [];
            render();
          } else {
            await window.gfDialog.alert(res.error || 'Could not deactivate member.', { title: 'Unable to deactivate member' });
          }
        }
      }
    });

    form?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(form);
      const res = await window.gfApi.post('api/admin/save-member', {
        id: fd.get('id'),
        name: String(fd.get('name')).trim(),
        email: String(fd.get('email')).trim(),
        plan: String(fd.get('plan')),
        status: String(fd.get('status'))
      });

      if (!res.ok) {
        await window.gfDialog.alert(res.error || 'Could not save member.', { title: 'Unable to save member' });
        return;
      }

      if (res.temporaryPassword) {
        await window.gfDialog.alert('Account created. Temporary password (shown once, give it to the member securely):\n\n' + res.temporaryPassword, {
          title: 'Member account created',
          confirmText: 'Done',
        });
      }
      membersList = res.members || [];
      modal.classList.add('hidden');
      render();
    });
  });
})();
