document.addEventListener('DOMContentLoaded', async () => {
      const res = await window.gfApi.get('api/member/dashboard');
      if (!res.ok) return;

      const user = res.user;
      document.getElementById('member-greet').textContent = `Hi ${user.name} — Welcome to your GymFlow athlete portal.`;
      document.getElementById('dash-credits').textContent = user.credits != null ? user.credits : '0';
      document.getElementById('dash-bookings').textContent = res.upcomingCount ?? 0;
      document.getElementById('dash-streak').textContent = res.streakDays ?? 0;

      const plan = user.plan || 'None';
      const status = user.status || 'active';

      if (status === 'cancelled' || status === 'expired') {
        document.getElementById('dash-plan').textContent = 'None';
        document.getElementById('dash-status').textContent = status === 'expired' ? 'Expired' : 'Cancelled (Inactive)';
      } else if (status === 'frozen') {
        document.getElementById('dash-plan').textContent = plan;
        document.getElementById('dash-status').textContent = 'Membership Frozen';
      } else if (status === 'expiring') {
        document.getElementById('dash-plan').textContent = plan;
        document.getElementById('dash-status').textContent = 'Expiring Soon';
      } else {
        document.getElementById('dash-plan').textContent = plan;
        document.getElementById('dash-status').textContent = 'Active Membership';
      }

      const freezes = res.freezes || [];
      const freezeAlert = document.getElementById('dash-freeze-alert');
      if (freezes.length > 0) {
        const latest = freezes[0];
        if (latest.status === 'Pending Admin Approval') {
          freezeAlert.className = 'alert alert-warn';
          freezeAlert.innerHTML = `<strong>Freeze Notice:</strong> You have a membership freeze request pending approval (${window.gfEscape(latest.startDate)} to ${window.gfEscape(latest.endDate)}). <a href="${window.gfAsset('member/freeze')}" style="margin-left:8px;">View details &rarr;</a>`;
          freezeAlert.classList.remove('hidden');
        } else if (latest.status === 'Approved') {
          freezeAlert.className = 'alert alert-ok';
          freezeAlert.innerHTML = `<strong>Membership On Hold:</strong> Your membership freeze is currently approved (${window.gfEscape(latest.startDate)} to ${window.gfEscape(latest.endDate)}). <a href="${window.gfAsset('member/freeze')}" style="margin-left:8px;">View details &rarr;</a>`;
          freezeAlert.classList.remove('hidden');
        }
      }

      const notifs = res.notifications || [];
      const feedEl = document.getElementById('dash-feed');
      if (!notifs.length) {
        feedEl.innerHTML = '<li class="muted">No recent notifications.</li>';
      } else {
        feedEl.innerHTML = notifs.map(n => `
          <li>
            <strong>${window.gfEscape(n.text)}</strong>
            <small>${window.gfEscape(n.when)}</small>
          </li>
        `).join('');
      }
    });