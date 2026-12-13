 document.addEventListener('DOMContentLoaded', async () => {
      const ul = document.getElementById('notif-list');
      const res = await window.gfApi.get('api/notifications');
      const list = res.ok ? (res.notifications || []) : [];

      if (!list.length) {
        ul.innerHTML = '<li class="muted center">No active notifications at this time.</li>';
      } else {
        ul.innerHTML = list.map(n => `
          <li>
            <span class="badge badge-${n.type === 'ok' ? 'ok' : n.type === 'warn' ? 'warn' : 'info'}">${n.type === 'ok' ? 'Success' : n.type === 'warn' ? 'Notice' : 'Update'}</span>
            <strong style="margin-left:8px;">${window.gfEscape(n.text)}</strong>
            <small style="margin-top:4px;">${window.gfEscape(n.when || 'Recent')}</small>
          </li>
        `).join('');
        window.gfApi.post('api/notifications/mark-read', {});
      }

      document.getElementById('save-prefs')?.addEventListener('click', () => {
        const msg = document.getElementById('prefs-saved');
        msg.classList.remove('hidden');
        setTimeout(() => msg.classList.add('hidden'), 3000);
      });
    });