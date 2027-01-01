(function () {
  'use strict';
  function init(form) {
    var submitting = false;
    form.addEventListener('submit', function (event) {
      if (submitting) return;
      event.preventDefault();
      var submit = form.querySelector('[type="submit"]');
      var status = form.querySelector('[data-srlc-form-status]');
      if (submit) submit.disabled = true;
      if (status) { status.textContent = 'در حال بررسی امنیتی درخواست…'; status.setAttribute('role', 'status'); }
      var endpoint = window.SRLCNonce && window.SRLCNonce.endpoint;
      if (!endpoint || !window.fetch) {
        if (status) status.textContent = 'ارتباط امن برقرار نشد. صفحه را تازه‌سازی و دوباره تلاش کنید.';
        if (submit) submit.disabled = false;
        return;
      }
      window.fetch(endpoint, { method: 'GET', credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
        .then(function (response) {
          if (!response.ok) throw new Error('nonce_refresh_failed');
          return response.json();
        })
        .then(function (payload) {
          if (!payload || !payload.nonce || !payload.token) throw new Error('nonce_missing');
          var nonce = form.querySelector('input[name="srlc_nonce"]');
          if (!nonce) throw new Error('nonce_field_missing');
          nonce.value = payload.nonce;
          var token = form.querySelector('input[name="srlc_form_token"]');
          if (!token) throw new Error('form_token_missing');
          token.value = payload.token;
          submitting = true;
          form.submit();
        })
        .catch(function () {
          if (status) status.textContent = 'تأیید امنیتی انجام نشد. اتصال را بررسی کرده و دوباره تلاش کنید.';
          if (submit) submit.disabled = false;
        });
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-srlc-nonce-refresh="1"]').forEach(init);
  });
}());
