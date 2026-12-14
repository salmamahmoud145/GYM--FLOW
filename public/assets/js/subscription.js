    document.addEventListener('DOMContentLoaded', async () => {
      const res = await window.gfApi.get('api/member/subscription');
      if (!res.ok) return;

      const m = res.membership;
      const planName = m.plan || 'None';
      const status = m.status || 'active';
      const startDate = m.startDate || '-';
      const endDate = m.endDate || '-';

      const alertBox = document.getElementById('sub-alert-box');
      const manageBar = document.getElementById('active-management-bar');
      const planVal = document.getElementById('sub-plan-val');
      const startVal = document.getElementById('sub-start-val');
      const endVal = document.getElementById('sub-end-val');
      const statusVal = document.getElementById('sub-status-val');
      const statusCard = document.getElementById('tile-status-card');

      if (status === 'cancelled' || status === 'expired') {
        planVal.textContent = 'None';
        startVal.textContent = '-';
        endVal.textContent = '-';
        statusVal.textContent = status === 'expired' ? 'Expired' : 'Cancelled';
        statusVal.style.color = 'var(--stop)';
        statusCard.className = 'tile';
        if (manageBar) manageBar.style.display = 'none';

        alertBox.className = 'alert alert-warn';
        alertBox.innerHTML = `<p style="margin:0;">Your membership is currently <strong>${window.gfEscape(status)}</strong>. Please select a membership plan below and continue to payment to activate your gym access.</p>`;
      } else if (status === 'frozen') {
        planVal.textContent = planName;
        startVal.textContent = startDate;
        endVal.textContent = endDate;
        statusVal.textContent = 'Currently Frozen';
        statusVal.style.color = '#F5E6B3';
        if (manageBar) manageBar.style.display = 'none';

        alertBox.className = 'alert alert-warn';
        alertBox.innerHTML = '<p style="margin:0;"><strong>Membership Notice:</strong> Your membership billing and access is currently on hold. <a href="' + window.gfAsset('member/freeze') + '">View freeze request details</a>.</p>';
      } else {
        planVal.textContent = planName;
        startVal.textContent = startDate;
        endVal.textContent = endDate;
        statusVal.textContent = status === 'expiring' ? 'Expiring Soon' : 'Active Standing';
        statusVal.style.color = '#D6F5E6';
        if (manageBar) manageBar.style.display = 'flex';

        alertBox.className = status === 'expiring' ? 'alert alert-warn' : 'alert alert-ok';
        alertBox.innerHTML = `<p style="margin:0;">Your <strong>${window.gfEscape(planName)}</strong> plan is ${window.gfEscape(status)} and valid until <strong>${window.gfEscape(endDate)}</strong>.</p>`;
      }

      ['card', 'reception'].forEach((m) => {
        document.getElementById('btn-renew-' + m)?.addEventListener('click', async () => {
          const r = await window.gfApi.post('api/member/renew', { method: m });
          await window.gfDialog.alert(r.ok ? (r.message || 'Renewal recorded.') : (r.error || 'Could not renew.'), {
            title: r.ok ? 'Renewal recorded' : 'Unable to renew membership',
          });
          if (r.ok) location.reload();
        });
      });
      const cancelBtn = document.getElementById('btn-cancel-membership');
      if (cancelBtn) {
        cancelBtn.addEventListener('click', async () => {
          const ok = await window.gfDialog.confirm(
            'Are you sure you want to cancel your active membership?\n\n' +
            '• Your current ' + planName + ' subscription will be cancelled immediately.\n' +
            '• Any pending front desk vouchers will be cancelled.\n' +
            '• You will be able to enroll in a different plan right away.\n\n' +
            'Confirm only if you want to end your membership now.',
            { title: 'Cancel active membership?', confirmText: 'Cancel membership', cancelText: 'Keep membership' }
          );
          if (ok) {
            const cRes = await window.gfApi.post('api/member/cancel-subscription', {});
            if (cRes.ok) {
              window.location.reload();
            } else {
              window.gfDialog.alert(cRes.error || 'Could not cancel membership.', { title: 'Unable to cancel membership' });
            }
          }
        });
      }

      const pendingPayments = res.pendingPayments || [];
      const pendingAlert = document.getElementById('pending-pay-alert');
      if (pendingPayments.length > 0) {
        const p = pendingPayments[0];
        pendingAlert.innerHTML = `
          <p style="margin:0 0 6px;">
            <strong>Pending Reception Payment:</strong> You have an order pending for the <strong>${window.gfEscape(p.plan)}</strong> tier (${window.gfEscape(p.amount)}).
          </p>
          <p style="margin:0;">
            Please complete payment at the front desk to finalize your plan.
            <a href="${window.gfAsset('member/receipts')}" style="margin-left:8px; font-weight:700;">View pending voucher &rarr;</a>
          </p>
        `;
        pendingAlert.classList.remove('hidden');
      }

      const freezes = res.freezes || [];
      const pending = freezes.find(f => f.status === 'Pending Admin Approval');
      if (pending) {
        alertBox.className = 'alert alert-warn';
        alertBox.innerHTML = `<p style="margin:0;"><strong>Notice:</strong> You have a membership freeze application pending review (${window.gfEscape(pending.startDate)} to ${window.gfEscape(pending.endDate)}). <a href="${window.gfAsset('member/freeze')}" style="margin-left:8px;">Check status &rarr;</a></p>`;
      }
    });
  
