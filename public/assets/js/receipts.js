    document.addEventListener('DOMContentLoaded', async () => {
      const tbody = document.getElementById('receipt-rows');
      const res = await window.gfApi.get('api/member/receipts');
      const receipts = res.ok ? (res.receipts || []) : [];

      if (!receipts.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="muted center" style="padding:24px;">No receipts recorded yet for your account. Complete a payment from <a href="' + window.gfAsset('member/payment') + '">Pay / Renew</a> to generate a receipt.</td></tr>';
        return;
      }

      function getStatusBadge(status) {
        if (status === 'Paid') return '<span class="badge badge-ok">Paid</span>';
        if (status === 'Pending Payment') return '<span class="badge badge-warn">Pending Confirmation</span>';
        if (status === 'Cancelled') return '<span class="badge badge-bad">Cancelled</span>';
        return `<span class="badge badge-off">${window.gfEscape(status || 'Recorded')}</span>`;
      }

      tbody.innerHTML = receipts.map((r, index) => `
        <tr>
          <td><code>${window.gfEscape(r.id || r.paymentId)}</code></td>
          <td>${window.gfEscape(r.date)}</td>
          <td><span class="badge badge-info">${window.gfEscape(r.plan)}</span></td>
          <td><strong>${window.gfEscape(r.amount)}</strong></td>
          <td>${window.gfEscape(r.method)}</td>
          <td>${getStatusBadge(r.status)}</td>
          <td>
            <button type="button" class="btn btn-sm btn-ghost" data-print-receipt="${index}">
              ${r.status === 'Paid' ? 'Print Receipt' : 'Print Voucher'}
            </button>
          </td>
        </tr>
      `).join('');

      tbody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-print-receipt]');
        if (!button) return;
        const receipt = receipts[Number(button.dataset.printReceipt)];
        if (!receipt) return;

        let printView = document.getElementById('receipt-print-view');
        if (!printView) {
          printView = document.createElement('main');
          printView.id = 'receipt-print-view';
          document.body.appendChild(printView);
        }
        printView.replaceChildren();

        const title = document.createElement('h1');
        title.textContent = receipt.status === 'Paid' ? 'Payment Receipt' : 'Payment Voucher';
        printView.appendChild(title);

        const brand = document.createElement('p');
        brand.className = 'receipt-print-brand';
        brand.textContent = 'GymFlow';
        printView.insertBefore(brand, title);

        const details = [
          ['Transaction ID', receipt.id || receipt.paymentId],
          ['Date & Time', receipt.date],
          ['Membership Tier', receipt.plan],
          ['Amount', receipt.amount],
          ['Payment Method', receipt.method],
          ['Payment Status', receipt.status],
        ];
        const list = document.createElement('dl');
        details.forEach(([label, value]) => {
          const term = document.createElement('dt');
          term.textContent = label;
          const description = document.createElement('dd');
          description.textContent = value || '—';
          list.append(term, description);
        });
        printView.appendChild(list);

        const note = document.createElement('p');
        note.className = 'receipt-print-note';
        note.textContent = receipt.status === 'Paid'
          ? 'Thank you for your payment. Please keep this receipt for your records.'
          : 'Please present this voucher at the GymFlow reception desk to complete payment.';
        printView.appendChild(note);
        document.body.classList.add('receipt-print-mode');
        window.addEventListener('afterprint', () => document.body.classList.remove('receipt-print-mode'), { once: true });
        window.print();
      });
    });
  
