    document.getElementById('forgot-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('forgot-err');
      const okBox = document.getElementById('forgot-ok');
      errBox.classList.add('hidden');
      okBox.classList.add('hidden');

      const email = document.getElementById('email').value.trim();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 254) {
        errBox.textContent = 'Please enter a valid email address.';
        errBox.classList.remove('hidden');
        return;
      }
      const res = await window.gfApi.post('api/auth/forgot-password', { email });
      if (!res.ok) {
        errBox.textContent = res.error || 'Unable to process request.';
        errBox.classList.remove('hidden');
        return;
      }

      let html = window.gfEscape(res.message);
      if (res.reset_url) {
        html += `<br><br><a href="${window.gfEscape(res.reset_url)}" style="font-weight:700;">Click here to set your new password &rarr;</a>`;
      }
      okBox.innerHTML = html;
      okBox.classList.remove('hidden');
    });
  
