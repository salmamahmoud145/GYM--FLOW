 document.addEventListener('DOMContentLoaded', async () => {
      const form = document.getElementById('checkin-form');
      const alertBox = document.getElementById('checkin-alert');
      const pendingWrap = document.getElementById('checkin-pending-payment-wrap');
      const feed = document.getElementById('visit-feed');
      const queueBody = document.getElementById('reception-queue-body');
      const queueBadge = document.getElementById('reception-queue-badge');
      const payAlert = document.getElementById('reception-pay-alert');

      async function renderReceptionQueue() {
        const res = await window.gfApi.get('api/reception/pending-payments');
        const pending = res.ok ? (res.pendingPayments || []) : [];

        queueBadge.textContent = `${pending.length} Pending`;
        queueBadge.className = 'badge ' + (pending.length > 0 ? 'badge-warn' : 'badge-ok');

        if (!pending.length) {
          queueBody.innerHTML = '<tr><td colspan="6" class="muted center" style="padding:18px;">No pending reception payments at this time.</td></tr>';
          return;
        }

        queueBody.innerHTML = pending.map(p => `
          <tr data-pay-id="${window.gfEscape(p.id)}">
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

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('hidden');
        pendingWrap.classList.add('hidden');

        const q = document.getElementById('member-q').value.trim();
        const res = await window.gfApi.post('api/reception/check-in', { query: q });

        if (!res.ok) {
          alertBox.className = 'alert alert-bad';
          alertBox.innerHTML = `<strong>Not Found:</strong> ${window.gfEscape(res.error || 'Member not found.')}`;
          alertBox.classList.remove('hidden');
          return;
        }

        const user = res.member;
        if (user.status === 'frozen') {
          alertBox.className = 'alert alert-warn';
          alertBox.innerHTML = `<strong>Access Warning:</strong> ${window.gfEscape(user.name)}'s membership is currently <strong>Frozen / On Hold</strong>. Please refer to administration.`;
          alertBox.classList.remove('hidden');
          return;
        }
        if (user.status === 'cancelled' || user.status === 'expired') {
          alertBox.className = 'alert alert-bad';
          alertBox.innerHTML = `<strong>Membership ${window.gfEscape(user.status)}:</strong> ${window.gfEscape(user.name)}'s account is not active.`;
          alertBox.classList.remove('hidden');
        } else {
          alertBox.className = 'alert alert-ok';
          alertBox.innerHTML = `<strong>Success!</strong> Checked in: <strong>${window.gfEscape(user.name)}</strong> (${window.gfEscape(user.plan)} Plan). Welcome to GymFlow!`;
          alertBox.classList.remove('hidden');
        }

        if (res.pendingPayment) {
          const p = res.pendingPayment;
          pendingWrap.className = 'panel';
          pendingWrap.style.cssText = 'border: 2px solid var(--tape); background:var(--chalk); padding:16px; margin-top:16px;';
          pendingWrap.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
              <div>
                <strong style="color:var(--stop);">Fee Awaiting Payment:</strong>
                <p style="margin:4px 0 0; font-size:0.95rem;">${window.gfEscape(p.plan)} Membership &mdash; <strong>${window.gfEscape(p.amount)}</strong> (Ref: <code>${window.gfEscape(p.id)}</code>)</p>
              </div>
              <button type="button" class="btn btn-sm btn-primary" data-confirm-pay="${window.gfEscape(p.id)}">Confirm Fee Received (${window.gfEscape(p.amount)})</button>
            </div>
          `;
          pendingWrap.classList.remove('hidden');
        }

        if (feed.children.length === 1 && feed.textContent.includes('Waiting for first check-in')) {
          feed.innerHTML = '';
        }

        const li = document.createElement('li');
        li.innerHTML = `
          <strong>${window.gfEscape(user.name)}</strong> &middot; <span class="badge badge-info">${window.gfEscape(user.plan)}</span>
          <small>${new Date().toLocaleTimeString([], { hour:'2-digit', minute:'2-digit', second:'2-digit' })} &mdash; Main Gate</small>
        `;
        feed.prepend(li);
        form.reset();
      });

      document.body.addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-confirm-pay]');
        if (!btn) return;
        const payId = btn.dataset.confirmPay;

        const res = await window.gfApi.post('api/reception/confirm-payment', {
          payment_id: payId,
          confirmed_by: 'Front Desk Staff'
        });

        if (res.ok && res.confirmed) {
          const c = res.confirmed;
          payAlert.textContent = `Payment of ${c.amount} for ${c.memberName} (${c.plan}) has been confirmed! Membership is now Active.`;
          payAlert.classList.remove('hidden');
          await renderReceptionQueue();
          pendingWrap.classList.add('hidden');
          setTimeout(() => payAlert.classList.add('hidden'), 5000);
        }
      });

      await renderReceptionQueue();
    });
  
