
(function () {
  window.gfAsset = (p) => (window.GF_BASE || '/') + String(p).replace(/^\//, '');
  window.gfSession = () => window.GF_SESSION || null;
  window.gfCsrf = () => window.GF_CSRF || '';

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-csrf]').forEach((form) => {
      let input = form.querySelector('input[name="csrf_token"]');
      if (!input) {
        input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        form.appendChild(input);
      }
      input.value = window.gfCsrf();
    });
  });
})();

