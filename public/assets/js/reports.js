(function () {
  let lastRows = [];

  async function render(type) {
    const from = document.getElementById('date-from')?.value || '';
    const to = document.getElementById('date-to')?.value || '';
    const qs = new URLSearchParams({ type });
    if (from) qs.set('from', from);
    if (to) qs.set('to', to);

    const res = await window.gfApi.get('api/admin/reports?' + qs.toString());
    lastRows = res.ok ? (res.rows || []) : [];

    const tbody = document.getElementById('report-body');
    if (!tbody) return;
    if (!lastRows.length) {
      tbody.innerHTML = '<tr><td colspan="3" class="muted center" style="padding:20px;">No report data found.</td></tr>';
      return;
    }

    tbody.innerHTML = lastRows.map((r) => `
      <tr>
        <td><strong>${window.gfEscape(r[0])}</strong></td>
        <td style="font-size:1.1rem; color:var(--cobalt); font-weight:700;">${window.gfEscape(r[1])}</td>
        <td class="muted">${window.gfEscape(r[2])}</td>
      </tr>
    `).join('');
  }

  document.addEventListener('DOMContentLoaded', () => {
    render('membership');
    document.getElementById('run-report')?.addEventListener('click', () => {
      render(document.getElementById('report-type').value);
    });
    document.getElementById('report-type')?.addEventListener('change', (e) => {
      render(e.target.value);
    });
    // CSV is generated on the server from the same queries as the on-screen report.
    document.getElementById('export-csv')?.addEventListener('click', () => {
      const qs = new URLSearchParams({ type: document.getElementById('report-type').value });
      const from = document.getElementById('date-from')?.value; const to = document.getElementById('date-to')?.value;
      if (from) qs.set('from', from);
      if (to) qs.set('to', to);
      window.location.href = window.gfAsset('admin/reports/export') + '?' + qs.toString();
    });
    document.getElementById('export-pdf')?.addEventListener('click', () => window.print());
  });
})();