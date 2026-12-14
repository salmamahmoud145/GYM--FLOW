    document.getElementById('reset-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('reset-err');
      const okBox = document.getElementById('reset-msg');
      errBox.classList.add('hidden');
      okBox.classList.add('hidden');

      const p1 = document.getElementById('password').value;
      const p2 = document.getElementById('password2').value;
      if (p1.length < 8) {
        errBox.textContent = 'Password must be at least 8 characters long.';
        errBox.classList.remove('hidden');
        return;
      }
      if (p1.length > 72) {
        errBox.textContent = 'Password must be at most 72 characters long.';
        errBox.classList.remove('hidden');
        return;
      }
      if (!/[a-z]/.test(p1) || !/[A-Z]/.test(p1) || !/\d/.test(p1) || !/[^A-Za-z0-9]/.test(p1)) {
        errBox.textContent = 'Password must contain uppercase and lowercase letters, a number, and a symbol.';
        errBox.classList.remove('hidden');
        return;
      }
      if (p1 !== p2) {
        errBox.textContent = 'Passwords do not match.';
        errBox.classList.remove('hidden');
        return;
      }

      const token = new URLSearchParams(window.location.search).get('token') || '';
      const res = await window.gfApi.post('api/auth/reset-password', {
        token,
        password: p1,
        password_confirm: p2
      });

      if (!res.ok) {
        errBox.textContent = res.error || 'Could not reset password.';
        errBox.classList.remove('hidden');
        return;
      }

      okBox.classList.remove('hidden');
      document.getElementById('reset-form').classList.add('hidden');
    });
  
