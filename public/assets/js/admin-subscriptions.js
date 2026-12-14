    document.addEventListener('DOMContentLoaded', async () => {
      const subTbody = document.getElementById('sub-tbody');
      const tableWrap = subTbody.closest('table');
      if (tableWrap) {
        const run = document.createElement('button');
        run.type = 'button'; run.className = 'btn btn-sm btn-ghost'; run.textContent = 'Run expiry / un-freeze sync now';
        run.addEventListener('click', async () => {
          const r = await window.gfApi.post('api/admin/sync-lifecycle', {});
          await window.gfDialog.alert(r.ok ? 'Lifecycle sync done: ' + JSON.stringify(r.result) : (r.error || 'Sync failed.'), {
            title: r.ok ? 'Lifecycle sync complete' : 'Lifecycle sync failed',
          });
          location.reload();
        });
        tableWrap.parentNode.insertBefore(run, tableWrap);
      }
      const freezeTbody = document.getElementById('freeze-sub-tbody');
      const freezeBadge = document.getElementById('freeze-sub-badge');
      const alertBox = document.getElementById('freeze-sub-alert');

      const payTbody = document.getElementById('admin-pay-tbody');
      const payBadge = document.getElementById('reception-pay-badge');
      const payAlert = document.getElementById('admin-pay-alert');

      function badge(status) {
        const map = { active: 'badge-ok', expiring: 'badge-warn', expired: 'badge-bad', frozen: 'badge-info', cancelled: 'badge-bad' };
        return `<span class="badge ${map[status] || 'badge-off'}">${window.gfEscape(status)}</span>`;
      }

      function renderSubscriptions(users) {
        if (!users.length) {
          subTbody.innerHTML = '<tr><td colspan="6" class="muted center" style="padding:16px;">No member subscriptions found.</td></tr>';
          return;
        }
        subTbody.innerHTML = users.map(u => `
          <tr>
            <td>
              <strong>${window.gfEscape(u.name)}</strong>
              <small style="display:block; color:var(--muted);">${window.gfEscape(u.email)}</small>
            </td>
            <td><span class="badge badge-info">${window.gfEscape(u.plan || 'Premium')}</span></td>
            <td>${window.gfEscape(u.startDate || u.joined || '—')}</td>
            <td>${window.gfEscape(u.endDate || '—')}</td>
            <td>${badge(u.status || 'active')}</td>
            <td class="table-actions">
              <a href="${window.gfAsset('admin/members')}" style="font-size:0.9rem;">View Member</a>
            </td>
          </tr>
        `).join('');
      }

      function renderPayments(pending) {
        payBadge.textContent = `${pending.length} Pending`;
        payBadge.className = 'badge ' + (pending.length > 0 ? 'badge-warn' : 'badge-ok');

        if (!pending.length) {
          payTbody.innerHTML = '<tr><td colspan="6" class="muted center" style="padding:16px;">No pending reception payments.</td></tr>';
          return;
        }

        payTbody.innerHTML = pending.map(p => `
          <tr>
            <td><code>${window.gfEscape(p.id)}</code></td>
            <td>
              <strong>${window.gfEscape(p.memberName)}</strong>
              <small style="display:block; color:var(--muted);">${window.gfEscape(p.memberEmail)}</small>
            </td>
            <td><span class="badge badge-info">${window.gfEscape(p.plan)}</span></td>
            <td><strong>${window.gfEscape(p.amount)}</strong></td>
            <td>${window.gfEscape(p.date)}</td>
            <td class="table-actions">
              <button type="button" class="btn btn-sm btn-primary" data-confirm-pay="${window.gfEscape(p.id)}">Confirm Paid</button>
            </td>
          </tr>
        `).join('');
      }

      function renderFreezes(reqs) {
        const pending = reqs.filter(r => r.status === 'Pending Admin Approval');
        freezeBadge.textContent = `${pending.length} Pending`;
        freezeBadge.className = 'badge ' + (pending.length > 0 ? 'badge-warn' : 'badge-ok');

        if (!reqs.length) {
          freezeTbody.innerHTML = '<tr><td colspan="6" class="muted center" style="padding:16px;">No freeze applications submitted.</td></tr>';
          return;
        }

        freezeTbody.innerHTML = reqs.map(r => {
          const isPending = r.status === 'Pending Admin Approval';
          const badgeClass = isPending ? 'badge-warn' : (r.status === 'Approved' ? 'badge-ok' : 'badge-bad');

          return `
            <tr>
              <td>
                <strong>${window.gfEscape(r.memberName)}</strong>
                <small style="display:block; color:var(--muted);">${window.gfEscape(r.memberEmail)}</small>
              </td>
              <td>${window.gfEscape(r.memberPlan || 'Member')}</td>
              <td><strong>${window.gfEscape(r.startDate)}</strong> &rarr; <strong>${window.gfEscape(r.endDate)}</strong></td>
              <td style="max-width:260px;">${window.gfEscape(r.reason)}</td>
              <td><span class="badge ${badgeClass}">${window.gfEscape(r.status)}</span></td>
              <td class="table-actions">
                ${isPending ? `
                  <button type="button" class="btn btn-sm btn-primary" data-action="approve" data-id="${r.id}">Approve</button>
                  <button type="button" class="btn btn-sm btn-danger" data-action="reject" data-id="${r.id}">Reject</button>
                ` : `
                  <span style="font-size:0.85rem; color:var(--muted);">${window.gfEscape(r.status)}</span>
                `}
              </td>
            </tr>
          `;
        }).join('');
      }

      
      async function reloadAll() {
        const res = await window.gfApi.get('api/admin/subscriptions');
        if (!res.ok) return;
        renderSubscriptions(res.members || []);
        renderPayments(res.pendingPayments || []);
        renderFreezes(res.freezeRequests || []);
      }

      payTbody.addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-confirm-pay]');
        if (!btn) return;
        const id = btn.dataset.confirmPay;

        const res = await window.gfApi.post('api/reception/confirm-payment', {
          payment_id: id,
          confirmed_by: 'Admin Portal'
        });
        if (res.ok && res.confirmed) {
          const c = res.confirmed;
          payAlert.textContent = `Payment of ${c.amount} for ${c.memberName} (${c.plan}) confirmed! Membership activated.`;
          payAlert.classList.remove('hidden');
          await reloadAll();
          setTimeout(() => payAlert.classList.add('hidden'), 5000);
        }
      });

      freezeTbody.addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-action]');
        if (!btn) return;
        const decision = btn.dataset.action;
        const id = Number(btn.dataset.id);

        const res = await window.gfApi.post('api/admin/handle-freeze', { id, decision });
        if (res.ok) {
          alertBox.textContent = decision === 'approve'
            ? `Approved freeze request for ${res.memberName}.`
            : `Rejected freeze request for ${res.memberName}.`;
          alertBox.classList.remove('hidden');
          await reloadAll();
          setTimeout(() => alertBox.classList.add('hidden'), 5000);
        }
      });

      await reloadAll();
    });
  
