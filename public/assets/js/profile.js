    document.addEventListener('DOMContentLoaded', () => {
      const s = window.gfSession();
      if (!s) return;

      document.getElementById('name').value = s.name || '';
      document.getElementById('email').value = s.email || '';
      document.getElementById('phone').value = s.phone || '';
      document.getElementById('emergency').value = s.emergency || '';
      const phoneInput = document.getElementById('phone');
      phoneInput.addEventListener('input', () => {
        let value = phoneInput.value.replace(/[^\d+().\s-]/g, '');
        value = value.replace(/\+/g, (match, offset) => offset === 0 ? match : '');
        phoneInput.value = value;
      });

      document.getElementById('profile-display-name').textContent = s.name || 'Member';
      document.getElementById('profile-joined-text').textContent = `Member since ${s.joined || '—'}`;
      
      const initials = (s.name || 'ME').split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();
      document.getElementById('avatar-initials').textContent = initials;
      document.getElementById('credit-balance').textContent = s.credits != null ? s.credits : 0;

      const planName = s.plan || 'None';
      document.getElementById('profile-plan-badge').innerHTML = `<span class="badge badge-info">${window.gfEscape(planName)}</span>`;

      const status = s.status || 'active';
      const statusMap = { active: 'badge-ok', expiring: 'badge-warn', expired: 'badge-bad', frozen: 'badge-info', cancelled: 'badge-bad' };
      document.getElementById('profile-status-badge').innerHTML = `<span class="badge ${statusMap[status] || 'badge-off'}">${window.gfEscape(status)}</span>`;
      document.getElementById('profile-renewal').textContent = s.endDate || '—';

      document.getElementById('profile-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const savedEl = document.getElementById('profile-saved');
        const errEl = document.getElementById('profile-error');
        savedEl.classList.add('hidden');
        errEl.classList.add('hidden');

        const updatedName = document.getElementById('name').value.trim();
        const updatedPhone = document.getElementById('phone').value.trim();
        const updatedEmergency = document.getElementById('emergency').value.trim();
        const phoneDigits = updatedPhone.replace(/\D/g, '');
        if (updatedPhone && (!/^\+?[\d\s().-]+$/.test(updatedPhone) || phoneDigits.length < 7 || phoneDigits.length > 15)) {
          errEl.textContent = 'Please enter a valid phone number (7–15 digits).';
          errEl.classList.remove('hidden');
          return;
        }

        const res = await window.gfApi.post('api/member/update-profile', {
          name: updatedName,
          phone: updatedPhone,
          emergency: updatedEmergency
        });

        if (!res.ok) {
          errEl.textContent = res.error || 'Could not save profile changes.';
          errEl.classList.remove('hidden');
          return;
        }

        window.GF_SESSION = res.user;
        document.getElementById('profile-display-name').textContent = updatedName;
        document.getElementById('avatar-initials').textContent = updatedName.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();
        const headerUser = document.querySelector('.gf-user');
        if (headerUser) headerUser.innerHTML = `${window.gfEscape(updatedName)} <small style="opacity:0.8">(Member)</small>`;

        savedEl.classList.remove('hidden');
        setTimeout(() => savedEl.classList.add('hidden'), 4000);
      });
    });
  
