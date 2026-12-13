document.addEventListener('DOMContentLoaded', async () => {
  const tbody = document.getElementById('freeze-requests-body');
  const badge = document.getElementById('pending-count-badge');
  const kpiPending = document.getElementById('kpi-pending-freezes');
  const kpiMembers = document.getElementById('kpi-total-members');
  const kpiClasses = document.getElementById('kpi-classes');
  const kpiStudios = document.getElementById('kpi-studios');
  const kpiCheckins = document.getElementById('kpi-checkins');
  const alertBox = document.getElementById('freeze-admin-alert');

  let chartInstance = null;

  function renderFreezes(allRequests) {
    const pending = allRequests.filter((r) => r.status === 'Pending Admin Approval');
    if (kpiPending) kpiPending.textContent = pending.length;
    if (badge) {
      badge.textContent = `${pending.length} Pending ${pending.length === 1 ? 'Request' : 'Requests'}`;
      badge.className = pending.length > 0 ? 'badge badge-warn' : 'badge badge-ok';
    }

    if (!tbody) return;
    if (!allRequests.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="muted center">No freeze requests found in the system.</td></tr>';
      return;
    }

    tbody.innerHTML = allRequests.map((r) => {
      const isPending = r.status === 'Pending Admin Approval';
      const badgeClass = isPending ? 'badge-warn' : (r.status === 'Approved' ? 'badge-ok' : 'badge-bad');

      return `
        <tr data-request-id="${r.id}">
          <td>
            <strong>${window.gfEscape(r.memberName)}</strong>
            <small style="display:block; color:var(--muted);">${window.gfEscape(r.memberEmail)}</small>
          </td>
          <td><span class="badge badge-info">${window.gfEscape(r.memberPlan || 'Member')}</span></td>
          <td><strong>${window.gfEscape(r.startDate)}</strong> &rarr; <strong>${window.gfEscape(r.endDate)}</strong></td>
          <td style="max-width:240px; font-size:0.92rem;">${window.gfEscape(r.reason)}</td>
          <td style="font-size:0.85rem; color:var(--muted);">${window.gfEscape(r.submittedAt || '—')}</td>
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

  function renderChart(chartData) {
    const ctx = document.getElementById('attendance-chart');
    if (!ctx || !window.Chart || !chartData) return;
    if (chartInstance) chartInstance.destroy();
    chartInstance = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: chartData.labels || ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        datasets: [{
          label: 'Bookings',
          data: chartData.data || [0, 0, 0, 0, 0, 0, 0],
          backgroundColor: '#2323FF',
          borderColor: '#0C0E3A',
          borderWidth: 3
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#D3D7EE' } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  async function loadDashboard() {
    const res = await window.gfApi.get('api/admin/dashboard');
    if (!res.ok) return;

    const k = res.kpis || {};
    if (kpiMembers) kpiMembers.textContent = k.totalMembers ?? 0;
    if (kpiClasses) kpiClasses.textContent = k.classesThisWeek ?? 0;
    if (kpiStudios) kpiStudios.textContent = `${k.studiosCount ?? 0} studios active`;
    if (kpiPending) kpiPending.textContent = k.pendingFreezes ?? 0;
    if (kpiCheckins) kpiCheckins.textContent = k.todaysCheckins ?? 0;

    renderFreezes(res.freezeRequests || []);
    renderChart(res.chart);
  }

  if (tbody) {
    tbody.addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-action]');
      if (!btn) return;
      const decision = btn.dataset.action;
      const id = Number(btn.dataset.id);

      const res = await window.gfApi.post('api/admin/handle-freeze', { id, decision });
      if (res.ok) {
        if (alertBox) {
          alertBox.textContent = decision === 'approve'
            ? `Freeze request for ${res.memberName} has been Approved. Membership status set to Frozen.`
            : `Freeze request for ${res.memberName} has been Rejected.`;
          alertBox.classList.remove('hidden');
          setTimeout(() => alertBox.classList.add('hidden'), 5000);
        }
        renderFreezes(res.freezeRequests || []);
      }
    });
  }

  await loadDashboard();
});