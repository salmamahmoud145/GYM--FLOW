    document.addEventListener('DOMContentLoaded', async () => {
      const form = document.getElementById('freeze-form');
      const errBox = document.getElementById('form-error');
      const okBox = document.getElementById('freeze-ok');
      const statusSection = document.getElementById('freeze-status-section');
      const formSection = document.getElementById('freeze-form-section');
      const historyTbody = document.getElementById('freeze-history-body');

      const today = new Date().toISOString().slice(0, 10);
      const startInput = document.getElementById('freeze-start');
      const endInput = document.getElementById('freeze-end');
      if (startInput) startInput.min = today;
      if (endInput) endInput.min = today;

      function renderStatus(requests) {
        if (!requests.length) {
          historyTbody.innerHTML = '<tr><td colspan="5" class="muted">No freeze requests submitted yet.</td></tr>';
          statusSection.classList.add('hidden');
          formSection.classList.remove('hidden');
          return;
        }

        historyTbody.innerHTML = requests.map(r => {
          let badgeCls = 'badge-off';
          if (r.status === 'Approved') badgeCls = 'badge-ok';
          else if (r.status === 'Pending Admin Approval') badgeCls = 'badge-warn';
          else if (r.status === 'Rejected') badgeCls = 'badge-bad';

          return `
            <tr>
              <td>${window.gfEscape(r.submittedAt || '—')}</td>
              <td><strong>${window.gfEscape(r.startDate)}</strong></td>
              <td><strong>${window.gfEscape(r.endDate)}</strong></td>
              <td>${window.gfEscape(r.reason)}</td>
              <td><span class="badge ${badgeCls}">${window.gfEscape(r.status)}</span></td>
            </tr>
          `;
        }).join('');

        const latest = requests[0];
        if (latest) {
          statusSection.classList.remove('hidden');
          document.getElementById('disp-start').textContent = latest.startDate;
          document.getElementById('disp-end').textContent = latest.endDate;
          document.getElementById('disp-submitted').textContent = latest.submittedAt || 'Recently';
          document.getElementById('disp-reason').textContent = latest.reason;

          const badgeEl = document.getElementById('current-status-badge');
          badgeEl.textContent = latest.status;
          badgeEl.className = 'badge ' + (
            latest.status === 'Approved' ? 'badge-ok' :
            latest.status === 'Pending Admin Approval' ? 'badge-warn' : 'badge-bad'
          );

          const notesWrap = document.getElementById('disp-admin-notes-wrap');
          if (latest.adminNotes) {
            notesWrap.classList.remove('hidden');
            document.getElementById('disp-admin-notes').textContent = latest.adminNotes;
          } else {
            notesWrap.classList.add('hidden');
          }

          const newReqBtnWrap = document.getElementById('new-req-btn-wrap');
          if (latest.status === 'Pending Admin Approval') {
            formSection.classList.add('hidden');
            newReqBtnWrap.classList.add('hidden');
          } else {
            newReqBtnWrap.classList.remove('hidden');
          }
        }
      }

      document.getElementById('btn-show-form')?.addEventListener('click', () => {
        formSection.classList.remove('hidden');
        formSection.scrollIntoView({ behavior: 'smooth' });
      });

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errBox.classList.add('hidden');
        okBox.classList.add('hidden');

        const startDate = startInput.value;
        const endDate = endInput.value;
        const reason = document.getElementById('freeze-reason').value.trim();

        if (!startDate || !endDate) {
          errBox.textContent = 'Please choose both a start date and an end date.';
          errBox.classList.remove('hidden');
          return;
        }
        if (new Date(endDate) <= new Date(startDate)) {
          errBox.textContent = 'End date must be after the start date.';
          errBox.classList.remove('hidden');
          return;
        }
        if (!reason || reason.length < 5) {
          errBox.textContent = 'Please provide a clear reason for the freeze request.';
          errBox.classList.remove('hidden');
          return;
        }

        const res = await window.gfApi.post('api/member/request-freeze', {
          startDate,
          endDate,
          reason
        });

        if (!res.ok) {
          errBox.textContent = res.error || 'Could not submit freeze request.';
          errBox.classList.remove('hidden');
          return;
        }

        okBox.classList.remove('hidden');
        form.reset();
        renderStatus(res.freezes || []);
        statusSection.scrollIntoView({ behavior: 'smooth' });
      });

      const initRes = await window.gfApi.get('api/member/freezes');
      renderStatus(initRes.ok ? (initRes.freezes || []) : []);
    });
  
