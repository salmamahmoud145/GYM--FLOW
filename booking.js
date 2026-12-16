/**
 * GymFlow Class Booking Engine
 * Connects class reservations, credit deductions, waitlist promotion, and cancellations to api/bookings.
 */
(function () {
  let scheduleList = [];
  let bookingsList = [];
  let currentTab = 'upcoming';

  function classLabel(c) {
    const datePart = c.date ? ` (${c.date})` : '';
    return `${c.title} · ${c.day} ${c.start}${datePart}`;
  }

  function renderClassOptions(preselectId) {
    const sel = document.getElementById('book-class');
    if (!sel) return;
    const prevVal = preselectId || sel.value;
    sel.innerHTML = scheduleList.map((c) => {
      const left = Math.max(0, c.capacity - c.booked);
      const label = left === 0
        ? `${classLabel(c)} — FULL (Waitlist) (${c.credits} cr)`
        : `${classLabel(c)} — ${left} spots remaining (${c.credits} cr)`;
      return `<option value="${c.id}">${window.gfEscape(label)}</option>`;
    }).join('');
    if (prevVal) {
      const match = Array.from(sel.options).find((o) => o.value === String(prevVal));
      if (match) sel.value = match.value;
      else {
        const byTpl = scheduleList.find((c) => String(c.templateId) === String(prevVal));
        if (byTpl) sel.value = String(byTpl.id);
      }
    }
  }

  function renderBookings(filter) {
    if (filter) currentTab = filter;
    const tbody = document.getElementById('bookings-body');
    if (!tbody) return;

    const list = bookingsList.filter((b) => b.bucket === currentTab);
    if (!list.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="muted center" style="padding:20px;">No bookings found in this section.</td></tr>';
      return;
    }

    tbody.innerHTML = list.map((b) => `
      <tr data-booking-id="${b.id}">
        <td><strong>${window.gfEscape(b.title)}</strong></td>
        <td>${window.gfEscape(b.when)}</td>
        <td><span class="badge ${b.status === 'confirmed' || b.status === 'attended' ? 'badge-ok' : b.status === 'waitlist' ? 'badge-warn' : 'badge-off'}">${window.gfEscape(b.status)}</span></td>
        <td>${b.credits} cr</td>
        <td class="table-actions">
          ${b.status === 'confirmed' && b.bucket === 'upcoming' ? `
            <button type="button" class="btn btn-sm btn-ghost" data-cancel="${b.id}">Cancel</button>
            <button type="button" class="btn btn-sm btn-ghost" data-resched="${b.id}">Reschedule</button>
          ` : ''}
          ${b.status === 'waitlist' ? `
            <button type="button" class="btn btn-sm btn-ghost" data-leave-wl="${b.id}">Leave waitlist</button>
          ` : ''}
        </td>
      </tr>
    `).join('');
  }

  function updateCreditDisplay(n) {
    const crEl = document.getElementById('credit-display');
    if (crEl) crEl.textContent = n;
  }

  async function refreshAll(preselectId) {
    const [schedRes, bookRes] = await Promise.all([
      window.gfApi.get('api/schedule'),
      window.gfApi.get('api/bookings')
    ]);
    if (schedRes.ok) {
      scheduleList = schedRes.classes || [];
      renderClassOptions(preselectId);
    }
    if (bookRes.ok) {
      bookingsList = bookRes.bookings || [];
      updateCreditDisplay(bookRes.credits ?? 0);
      renderBookings(currentTab);
    }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const params = new URLSearchParams(location.search);
    await refreshAll(params.get('book'));

    document.querySelectorAll('.tab[data-tab]').forEach((tab) => {
      tab.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach((t) => t.classList.remove('is-active'));
        tab.classList.add('is-active');
        renderBookings(tab.dataset.tab);
      });
    });

    const bookForm = document.getElementById('book-form');
    const errMsg = document.getElementById('book-msg');
    const okMsg = document.getElementById('book-success-msg');

    if (bookForm) {
      bookForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (errMsg) errMsg.classList.add('hidden');
        if (okMsg) okMsg.classList.add('hidden');

        const sessionId = Number(document.getElementById('book-class').value);
        const res = await window.gfApi.post('api/bookings/book', { session_id: sessionId });

        if (!res.ok) {
          if (errMsg) {
            errMsg.textContent = res.error || 'Could not complete reservation.';
            errMsg.classList.remove('hidden');
          }
          return;
        }

        if (okMsg) {
          okMsg.textContent = res.message || 'Booking updated.';
          okMsg.classList.remove('hidden');
        }

        currentTab = res.waitlisted ? 'waitlist' : 'upcoming';
        document.querySelector(`.tab[data-tab="${currentTab}"]`)?.click();
        await refreshAll(sessionId);
      });
    }

    const tbody = document.getElementById('bookings-body');
    if (tbody) {
      tbody.addEventListener('click', async (e) => {
        const cancelBtn = e.target.closest('[data-cancel]');
        const wlBtn = e.target.closest('[data-leave-wl]');
        const rsBtn = e.target.closest('[data-resched]');
        if (rsBtn) {
          e.preventDefault();
          const opts = scheduleList.slice(0, 25);
          const pick = await window.gfDialog.prompt('Move to which class? Enter the session id:\n' + opts.map(c => c.id + ' - ' + classLabel(c)).join('\n'), {
            title: 'Choose a class',
            inputType: 'number',
            inputMode: 'numeric',
            inputLabel: 'Session ID',
            placeholder: 'Session ID',
          });
          if (!pick) return;
          const res = await window.gfApi.post('api/bookings/reschedule', { booking_id: Number(rsBtn.dataset.resched), new_session_id: Number(pick) });
          const box = res.ok ? okMsg : errMsg;
          if (box) { box.textContent = res.ok ? 'Booking moved.' : (res.error || 'Could not reschedule.'); box.classList.remove('hidden'); }
          if (res.ok) await refreshAll();
          return;
        }

        if (cancelBtn) {
          e.preventDefault();
          const bookingId = Number(cancelBtn.dataset.cancel);
          if (!await window.gfDialog.confirm('Are you sure you want to cancel this reservation? Credits are refunded if cancelled at least 2 hours before start.', {
            title: 'Cancel reservation?',
            confirmText: 'Cancel reservation',
            cancelText: 'Keep reservation',
          })) {
            return;
          }
          const res = await window.gfApi.post('api/bookings/cancel', { booking_id: bookingId });
          if (res.ok) {
            if (okMsg) {
              okMsg.textContent = res.refunded > 0
                ? `Reservation cancelled. ${res.refunded} credit(s) refunded.`
                : 'Reservation cancelled.';
              okMsg.classList.remove('hidden');
            }
            await refreshAll();
          } else if (errMsg) {
            errMsg.textContent = res.error || 'Could not cancel booking.';
            errMsg.classList.remove('hidden');
          }
        }

        if (wlBtn) {
          e.preventDefault();
          const wlId = Number(wlBtn.dataset.leaveWl);
          const res = await window.gfApi.post('api/bookings/leave-waitlist', { waitlist_id: wlId });
          if (res.ok) {
            await refreshAll();
          }
        }
      });
    }
  });
})();
