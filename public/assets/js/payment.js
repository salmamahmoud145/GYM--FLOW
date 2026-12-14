    function setDigitsOnly(input, maxLength, format) {
      input.addEventListener('input', () => {
        const digits = input.value.replace(/\D/g, '').slice(0, maxLength);
        input.value = format ? format(digits) : digits;
      });
    }

    function passesLuhn(value) {
      let sum = 0;
      let doubleDigit = false;
      for (let i = value.length - 1; i >= 0; i--) {
        let digit = Number(value[i]);
        if (doubleDigit) {
          digit *= 2;
          if (digit > 9) digit -= 9;
        }
        sum += digit;
        doubleDigit = !doubleDigit;
      }
      return sum % 10 === 0;
    }

    document.addEventListener('DOMContentLoaded', async () => {
      const [plansRes, subRes] = await Promise.all([
        window.gfApi.get('api/plans'),
        window.gfApi.get('api/member/subscription')
      ]);

      const plans = plansRes.ok ? (plansRes.plans || []) : [];
      const urlParams = new URLSearchParams(window.location.search);
      const planId = urlParams.get('plan') || sessionStorage.getItem('gymflow_selected_plan') || '2';
      const plan = plans.find(p => String(p.id) === String(planId) || p.slug === String(planId).toLowerCase()) || plans[1] || plans[0];

      const active = subRes.ok ? subRes.membership : null;

      if (active && active.hasActive) {
        document.getElementById('duplicate-plan-blocked').classList.remove('hidden');
        document.getElementById('checkout-container').classList.add('hidden');

        document.getElementById('blocked-current-plan').textContent = active.plan;
        document.getElementById('blocked-plan-name').textContent = active.plan;
        document.getElementById('blocked-plan-status').textContent = active.status;
        document.getElementById('blocked-plan-expiry').textContent = active.endDate;

        const cancelSwitchBtn = document.getElementById('btn-blocked-cancel-switch');
        if (cancelSwitchBtn) {
          cancelSwitchBtn.textContent = `Cancel Current Plan & Proceed to Checkout ($${plan ? plan.price : '0'})`;
          cancelSwitchBtn.onclick = async () => {
            const ok = await window.gfDialog.confirm(
              'Are you sure you want to cancel your active ' + active.plan + ' membership?\n\n' +
              '• Your current membership will be cancelled immediately.\n' +
              '• You will be able to proceed with payment for the ' + (plan ? plan.name : 'new') + ' plan.\n\n' +
              'Click Confirm to cancel and unlock checkout.',
              { title: 'Cancel membership?', confirmText: 'Cancel membership', cancelText: 'Keep membership' }
            );
            if (ok) {
              const cRes = await window.gfApi.post('api/member/cancel-subscription', {});
              if (cRes.ok) {
                window.location.reload();
              } else {
                window.gfDialog.alert(cRes.error || 'Failed to cancel membership.', { title: 'Unable to cancel membership' });
              }
            }
          };
        }
        return;
      }

      const pendingPayments = subRes.ok ? (subRes.pendingPayments || []) : [];
      if (pendingPayments.length > 0) {
        const p = pendingPayments[0];
        const pendingNotice = document.getElementById('pending-reception-notice');
        pendingNotice.innerHTML = `
          <p style="margin:0 0 6px;">
            <strong>Pending Reception Order:</strong> You have an order pending for the <strong>${window.gfEscape(p.plan)}</strong> tier (${window.gfEscape(p.amount)}) awaiting payment at the reception desk.
          </p>
          <p style="margin:0;">
            <a href="${window.gfAsset('member/receipts')}" style="font-weight:700;">View pending voucher &rarr;</a>
          </p>
        `;
        pendingNotice.classList.remove('hidden');
      }

      if (plan) {
        document.getElementById('summary-plan').textContent = plan.name;
        document.getElementById('summary-period').textContent = (plan.duration_days || 30) + ' Days';
        document.getElementById('summary-total').textContent = '$' + plan.price;
        document.getElementById('pay-amount').textContent = '$' + plan.price;
      }

      document.querySelectorAll('[name=method]').forEach(r => r.addEventListener('change', () => {
        const isReception = document.querySelector('[name=method]:checked').value === 'Reception';
        document.getElementById('card-fields').classList.toggle('hidden', isReception);
        document.querySelectorAll('#card-fields input').forEach(input => {
          input.required = !isReception;
        });
      }));

      const form = document.getElementById('payment-form');
      const submitBtn = document.getElementById('submit-pay-btn');
      const resultContainer = document.getElementById('pay-result-container');
      const cardNumber = document.getElementById('card-num');
      const cardExpiry = document.getElementById('card-exp');
      const cardCvv = document.getElementById('card-cvv');
      setDigitsOnly(cardNumber, 19, (digits) => digits.replace(/(\d{4})(?=\d)/g, '$1 '));
      setDigitsOnly(cardExpiry, 4, (digits) => digits.length > 2 ? digits.slice(0, 2) + '/' + digits.slice(2) : digits);
      setDigitsOnly(cardCvv, 4);

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (submitBtn.disabled || !plan) return;
        const method = document.querySelector('[name=method]:checked').value;
        if (method === 'Card') {
          const number = cardNumber.value.replace(/\D/g, '');
          const expiry = cardExpiry.value.trim();
          const cvv = cardCvv.value.trim();
          const expiryMatch = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(expiry);
          const expiryDate = expiryMatch ? new Date(2000 + Number(expiryMatch[2]), Number(expiryMatch[1]), 1) : null;
          const currentMonth = new Date();
          currentMonth.setDate(1);
          currentMonth.setHours(0, 0, 0, 0);

          let cardError = '';
          if (number.length < 13 || number.length > 19 || /^(\d)\1+$/.test(number) || !passesLuhn(number)) {
            cardError = 'Enter a valid card number.';
            cardNumber.focus();
          } else if (!expiryDate || expiryDate <= currentMonth) {
            cardError = 'Enter a valid, unexpired expiry date in MM/YY format.';
            cardExpiry.focus();
          } else if (!/^\d{3,4}$/.test(cvv)) {
            cardError = 'Enter a valid 3- or 4-digit security code.';
            cardCvv.focus();
          }
          if (cardError) {
            resultContainer.className = 'alert alert-bad';
            resultContainer.textContent = cardError;
            resultContainer.classList.remove('hidden');
            resultContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
          }
        }
        submitBtn.disabled = true;
        submitBtn.textContent = 'Processing Payment...';

        const result = await window.gfApi.post('api/member/checkout', {
          plan_id: plan.id,
          method
        });

        if (!result.ok) {
          resultContainer.className = 'alert alert-bad';
          resultContainer.innerHTML = `<p style="margin:0;"><strong>Payment Error:</strong> ${window.gfEscape(result.error)}</p>`;
          resultContainer.classList.remove('hidden');
          submitBtn.disabled = false;
          submitBtn.textContent = 'Complete Payment';
          return;
        }

        document.getElementById('checkout-container').classList.add('hidden');
        resultContainer.classList.remove('hidden');

        if (result.status === 'Paid') {
          if (result.user) window.GF_SESSION = result.user;
          resultContainer.className = 'alert alert-ok';
          resultContainer.innerHTML = `
            <div style="width:100%;">
              <h3 style="margin:0 0 6px;">Payment Successful!</h3>
              <p style="margin:0 0 8px;">
                Transaction ID: <code>${window.gfEscape(result.payment.id)}</code> &middot; Amount: <strong>${window.gfEscape(result.payment.amount)}</strong> &middot; Method: <strong>Credit Card</strong>
              </p>
              <p style="margin:0 0 16px;">
                Your <strong>${window.gfEscape(plan.name)}</strong> membership is now active and in good standing.
              </p>
              <div class="gf-row" style="gap:12px; flex-wrap:wrap;">
                <a class="btn btn-sm btn-primary" href="${window.gfAsset('member/receipts')}">View Digital Receipt</a>
                <a class="btn btn-sm btn-ghost" href="${window.gfAsset('dashboard/member')}">Return to Dashboard</a>
              </div>
            </div>
          `;
        } else {
          resultContainer.className = 'alert alert-warn';
          resultContainer.innerHTML = `
            <div style="width:100%;">
              <h3 style="margin:0 0 6px;">Order Logged &mdash; Pending Reception Payment</h3>
              <p style="margin:0 0 8px;">
                Transaction ID: <code>${window.gfEscape(result.payment.id)}</code> &middot; Amount Due: <strong>${window.gfEscape(result.payment.amount)}</strong> &middot; Method: <strong>Reception Desk</strong>
              </p>
              <p style="margin:0 0 16px;">
                Please visit the gym front desk to submit your payment. Your <strong>${window.gfEscape(plan.name)}</strong> membership will be activated as soon as reception confirms receipt of funds.
              </p>
              <div class="gf-row" style="gap:12px; flex-wrap:wrap;">
                <a class="btn btn-sm btn-primary" href="${window.gfAsset('member/receipts')}">View Pending Voucher</a>
                <a class="btn btn-sm btn-ghost" href="${window.gfAsset('dashboard/member')}">Return to Dashboard</a>
              </div>
            </div>
          `;
        }

        resultContainer.scrollIntoView({ behavior: 'smooth' });
      });
    });
  
