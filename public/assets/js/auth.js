
(function () {
  function showMessage(el, msg) {
    if (!el) return;
    el.textContent = msg;
    el.classList.remove('hidden');
  }

  function hideMessage(el) {
    if (!el) return;
    el.classList.add('hidden');
  }

  function isValidEmail(email) {
    const value = String(email).trim().toLowerCase();
    if (value.length > 254 || /[\s\x00-\x1f\x7f]/.test(value)) return false;
    const parts = value.split('@');
    if (parts.length !== 2 || parts[0].length > 64) return false;
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return false;
    const domain = parts[1];
    return domain.startsWith('.') === false && domain.endsWith('.') === false && !domain.includes('..');
  }

  function isStrongPassword(password) {
    return password.length >= 8
      && password.length <= 72
      && /[a-z]/.test(password)
      && /[A-Z]/.test(password)
      && /\d/.test(password)
      && /[^A-Za-z0-9]/.test(password)
      && !/[\u0000-\u001f\u007f]/.test(password);
  }

  function isValidPhone(phone) {
    const digits = phone.replace(/\D/g, '');
    return phone === '' || (/^\+?[\d\s().-]+$/.test(phone) && digits.length >= 7 && digits.length <= 15);
  }

  function restrictPhoneInput(input) {
    input.addEventListener('input', () => {
      let value = input.value.replace(/[^\d+().\s-]/g, '');
      value = value.replace(/\+/g, (match, offset) => offset === 0 ? match : '');
      input.value = value;
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const lockAlert = document.getElementById('lockout-alert');
    const errBox = document.getElementById('login-error');
    const regSuccessAlert = document.getElementById('register-success-alert');
    const phoneInput = document.getElementById('phone');
    if (phoneInput && phoneInput.type === 'tel') restrictPhoneInput(phoneInput);

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('registered') === '1' && regSuccessAlert) {
      regSuccessAlert.textContent = 'Registration successful! You can now log in with your credentials.';
      regSuccessAlert.classList.remove('hidden');
      const emailParam = urlParams.get('email');
      if (emailParam && loginForm && loginForm.email) {
        loginForm.email.value = emailParam;
      }
    }

    if (registerForm && registerForm.plan) {
      const planParam = urlParams.get('plan');
      if (planParam) {
        const option = Array.from(registerForm.plan.options).find(
          (o) => o.value.toLowerCase() === planParam.toLowerCase()
        );
        if (option) registerForm.plan.value = option.value;
      }
    }

    
    if (loginForm) {
      loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideMessage(errBox);
        hideMessage(lockAlert);

        const email = String(loginForm.email.value).trim();
        const password = String(loginForm.password.value);

        if (!email || !password) {
          showMessage(errBox, 'Please enter both your email and password.');
          return;
        }
        if (!isValidEmail(email)) {
          showMessage(errBox, 'Please enter a valid email address.');
          return;
        }

        const btn = loginForm.querySelector('button[type="submit"]');
        if (btn) {
          btn.disabled = true;
          btn.textContent = 'Signing in...';
        }

        const res = await window.gfApi.post('api/auth/login', { email, password, redirect: loginForm.dataset.redirect || '' });

        if (!res.ok) {
          if (btn) {
            btn.disabled = false;
            btn.textContent = 'Sign In';
          }
          if (res.locked) {
            showMessage(lockAlert, res.error);
            loginForm.querySelectorAll('button, input').forEach((el) => (el.disabled = true));
            const waitMs = Math.max(5, Number(res.retry_after || 60)) * 1000;
            setTimeout(() => window.location.reload(), waitMs);
          } else {
            showMessage(errBox, res.error || 'Invalid email address or password.');
          }
          return;
        }

        
        window.location.href = res.redirect;
      });
    }

  
    if (registerForm) {
      const regErrBox = document.getElementById('register-error');
      const regSuccessBox = document.getElementById('register-success');

      registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideMessage(regErrBox);
        hideMessage(regSuccessBox);

        const fullName = String(registerForm.full_name?.value || '').trim();
        const phone = String(registerForm.phone?.value || '').trim();
        const email = String(registerForm.email?.value || '').trim();
        const plan = String(registerForm.plan?.value || 'premium');
        const password = String(registerForm.password?.value || '');
        const confirmPassword = String(registerForm.password_confirm?.value || '');
        const termsCheck = document.getElementById('terms');

        if (!fullName) {
          showMessage(regErrBox, 'Please enter your full name.');
          return;
        }
        if (!email || !isValidEmail(email)) {
          showMessage(regErrBox, 'Please enter a valid email address.');
          return;
        }
        if (!password || password.length < 8) {
          showMessage(regErrBox, 'Password must be at least 8 characters long.');
          return;
        }
        if (password.length > 72) {
          showMessage(regErrBox, 'Password must be at most 72 characters long.');
          return;
        }
        if (!isStrongPassword(password)) {
          showMessage(regErrBox, 'Password must contain uppercase and lowercase letters, a number, and a symbol.');
          return;
        }
        if (password !== confirmPassword) {
          showMessage(regErrBox, 'Passwords do not match. Please re-enter.');
          return;
        }
        if (!isValidPhone(phone)) {
          showMessage(regErrBox, 'Please enter a valid phone number.');
          return;
        }
        if (termsCheck && !termsCheck.checked) {
          showMessage(regErrBox, 'You must agree to the club guidelines and privacy policy.');
          return;
        }

        const btn = registerForm.querySelector('button[type="submit"]');
        if (btn) {
          btn.disabled = true;
          btn.textContent = 'Creating Account...';
        }

        const result = await window.gfApi.post('api/auth/register', {
          full_name: fullName,
          phone,
          email,
          plan,
          password,
          password_confirm: confirmPassword
        });

        if (!result.ok) {
          if (btn) {
            btn.disabled = false;
            btn.textContent = 'Create Member Account';
          }
          showMessage(regErrBox, result.error || 'Registration failed.');
          return;
        }

        const newUser = result.user;
        showMessage(regSuccessBox, `Welcome to GymFlow, ${newUser.name}! Redirecting to your member dashboard...`);
        registerForm.querySelectorAll('input, button, select').forEach((el) => (el.disabled = true));

        setTimeout(() => {
          window.location.href = result.redirect;
        }, 900);
      });
    }
  });
})();
