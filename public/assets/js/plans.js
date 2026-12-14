/**
 * GymFlow Membership Plans Display & Selection Component
 * Loads plans from api/plans and connects subscription switching to api/member.
 */
(function () {
  let cachedPlans = [];

  async function loadPlans(all = false) {
    const res = await window.gfApi.get('api/plans' + (all ? '?all=1' : ''));
    cachedPlans = res.ok ? (res.plans || []) : [];
    return cachedPlans;
  }

  function renderPlans(container, selectable, plansList, activeInfo) {
    if (!container) return;
    const plans = plansList || cachedPlans;
    const session = window.gfSession ? window.gfSession() : null;
    const isMember = session && session.role === 'member';
    const active = activeInfo || (isMember ? {
      hasActive: ['active', 'frozen', 'expiring'].includes(session.status),
      plan: session.plan || '',
      status: session.status,
      startDate: session.startDate || session.joined || '-',
      endDate: session.endDate || '-'
    } : null);

    const regBase = window.gfAsset ? window.gfAsset('register') : 'register';
    const subBase = window.gfAsset ? window.gfAsset('member/subscription') : 'member/subscription';

    const isPublicPlansGrid = container.id === 'plans-grid';
    if (isPublicPlansGrid && active && active.hasActive) {
      const bannerId = 'plans-active-banner';
      if (!document.getElementById(bannerId)) {
        const banner = document.createElement('div');
        banner.id = bannerId;
        banner.className = 'alert alert-info';
        banner.style.cssText = 'margin-bottom:32px; background:var(--info-bg); border-left:6px solid var(--cobalt);';
        banner.innerHTML = `
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; width:100%;">
            <div>
              <h3 style="margin:0 0 4px; font-size:1.3rem;">You already have an active membership plan</h3>
              <p style="margin:0; font-size:0.95rem; color:var(--ink); line-height:1.5;">
                Current Plan: <strong>${window.gfEscape(active.plan)}</strong> &middot; Status: <span class="badge ${active.status === 'active' ? 'badge-ok' : 'badge-warn'}">${window.gfEscape(active.status)}</span> &middot; Start: <strong>${window.gfEscape(active.startDate)}</strong> &middot; Expiry: <strong>${window.gfEscape(active.endDate)}</strong>
              </p>
            </div>
            <a class="btn btn-primary btn-sm" href="${subBase}">View My Current Membership</a>
          </div>
        `;
        container.parentNode.insertBefore(banner, container);
      }
    }

    container.innerHTML = plans.map((p) => {
      const isSelected = p.popular;
      const slug = p.slug || p.name.toLowerCase();
      const isCurrentActivePlan = active && active.hasActive && active.plan.toLowerCase() === p.name.toLowerCase();
      const isAdminGrid = container.id === 'admin-plans-grid';

      let actionHtml = '';
      if (isAdminGrid) {
        actionHtml = `
          <button type="button" class="btn btn-accent btn-block" data-edit-plan="${p.id}">
            Edit ${window.gfEscape(p.name)}
          </button>
        `;
      } else if (selectable) {
        if (active && active.hasActive) {
          if (isCurrentActivePlan) {
            actionHtml = `
              <button type="button" class="btn btn-ghost btn-block" disabled style="opacity:0.85; border:2px dashed var(--ink); cursor:default;">
                Current Active Plan
              </button>
              <p class="muted center" style="margin:6px 0 0; font-size:0.82rem;">Your currently enrolled tier</p>
            `;
          } else {
            actionHtml = `
              <button type="button" class="btn btn-ghost btn-block btn-cancel-switch" data-switch-to="${p.id}" data-switch-name="${window.gfEscape(p.name)}" style="border:2px solid var(--stop); color:var(--stop); font-weight:700;">
                Cancel Current to Switch
              </button>
              <p class="muted center" style="margin:6px 0 0; font-size:0.82rem;">Cancel ${window.gfEscape(active.plan)} &amp; enroll in ${window.gfEscape(p.name)}</p>
            `;
          }
        } else {
          actionHtml = `
            <button type="button" class="btn ${p.popular ? 'btn-primary' : 'btn-accent'} btn-block" data-select-plan="${p.id}">
              Select ${window.gfEscape(p.name)}
            </button>
            <p class="muted center" style="margin:6px 0 0; font-size:0.82rem;">Click to choose plan</p>
          `;
        }
      } else {
        if (isCurrentActivePlan) {
          actionHtml = `
            <button type="button" class="btn btn-ghost btn-block is-disabled" disabled style="opacity:0.85; border:2px dashed var(--ink); cursor:default;">
              Current Active Plan
            </button>
            <p class="muted center" style="margin:6px 0 0; font-size:0.82rem;">You already have an active subscription for this plan.</p>
          `;
        } else if (isMember && active && active.hasActive) {
          actionHtml = `
            <a class="btn btn-accent btn-block" href="${subBase}">
              Manage in Subscription Hub
            </a>
            <p class="muted center" style="margin:6px 0 0; font-size:0.82rem;">Cancel current plan to switch tiers</p>
          `;
        } else if (isMember) {
          actionHtml = `
            <a class="btn ${p.popular ? 'btn-primary' : 'btn-accent'} btn-block" href="${subBase}?select=${p.id}">
              Choose ${window.gfEscape(p.name)} Plan
            </a>
          `;
        } else {
          actionHtml = `
            <a class="btn ${p.popular ? 'btn-primary' : 'btn-accent'} btn-block" href="${regBase}?plan=${encodeURIComponent(slug)}">
              Choose ${window.gfEscape(p.name)} Plan
            </a>
          `;
        }
      }

      return `
        <article class="plan-card${isSelected ? ' is-selected' : ''}" data-plan-id="${p.id}" style="display:flex; flex-direction:column; justify-content:space-between;">
          <div>
            ${p.popular ? '<span class="plan-flag">Most Popular</span>' : ''}
            <div style="margin-bottom:12px;">
              <h3 class="plan-card-name" style="font-size:2.2rem;">${window.gfEscape(p.name)}</h3>
              ${p.tagline ? `<p class="muted" style="font-size:0.92rem; margin:6px 0 0; min-height:42px;">${window.gfEscape(p.tagline)}</p>` : ''}
            </div>
            <p class="plan-card-price" style="margin-bottom:18px;">
              $${window.gfEscape(p.price)}<small style="font-size:1.1rem; color:var(--ink); font-weight:700;"> / ${window.gfEscape(p.period)}</small>
            </p>
            <ul style="padding-left:18px; margin-bottom:24px; display:flex; flex-direction:column; gap:8px;">
              ${p.perks.map((x) => `<li style="font-size:0.95rem;">${window.gfEscape(x)}</li>`).join('')}
            </ul>
          </div>
          <div style="margin-top:auto;">
            ${actionHtml}
          </div>
        </article>
      `;
    }).join('');
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const publicGrid = document.getElementById('plans-grid');
    const adminGrid = document.getElementById('admin-plans-grid');
    const subGrid = document.getElementById('subscribe-plans');

    await loadPlans(!!adminGrid);

    const session = window.gfSession ? window.gfSession() : null;
    const active = session && session.role === 'member' ? {
      hasActive: ['active', 'frozen', 'expiring'].includes(session.status),
      plan: session.plan || '',
      status: session.status,
      startDate: session.startDate || session.joined || '-',
      endDate: session.endDate || '-'
    } : null;

    if (publicGrid) renderPlans(publicGrid, false, cachedPlans, active);
    if (adminGrid) renderPlans(adminGrid, true, cachedPlans, null);
    if (subGrid) renderPlans(subGrid, true, cachedPlans, active);

    const noticeBox = document.getElementById('plan-select-notice');
    const go = document.getElementById('subscribe-continue');

    if (subGrid && active && active.hasActive) {
      if (noticeBox) {
        noticeBox.className = 'alert alert-info';
        noticeBox.innerHTML = `
          <p style="margin:0 0 6px;">
            <strong>Active Plan Policy:</strong> You are currently enrolled in the <strong>${window.gfEscape(active.plan)}</strong> tier (Active until <strong>${window.gfEscape(active.endDate)}</strong>).
          </p>
          <p style="margin:0;">
            To prevent duplicate billing, you cannot purchase another plan while your subscription is active. To change tiers, cancel your active plan using the option above or click <strong>'Cancel Current to Switch'</strong> on your desired tier.
          </p>
        `;
        noticeBox.classList.remove('hidden');
      }
      if (go) {
        go.classList.add('is-disabled');
        go.textContent = 'Cancel Active Plan to Enroll in Another Tier';
        go.setAttribute('href', '#');
      }
    }

    document.body.addEventListener('click', async (e) => {
      const switchBtn = e.target.closest('.btn-cancel-switch');
      if (switchBtn) {
        const targetId = switchBtn.getAttribute('data-switch-to');
        const targetName = switchBtn.getAttribute('data-switch-name');
        const ok = await window.gfDialog.confirm(
          'To enroll in the ' + targetName + ' plan, your current ' + (active ? active.plan : 'active') + ' membership must be cancelled first.\n\n' +
          '• Your current membership will be cancelled immediately.\n' +
          '• You will be redirected to checkout to complete your enrollment in ' + targetName + '.\n\n' +
          'Confirm only if you want to cancel your current membership.',
          { title: 'Cancel membership to switch plans?', confirmText: 'Cancel and continue', cancelText: 'Keep membership' }
        );
        if (ok && session) {
          const res = await window.gfApi.post('api/member/cancel-subscription', {});
          if (res.ok) {
            sessionStorage.setItem('gymflow_selected_plan', targetId);
            const payHref = window.gfAsset ? window.gfAsset('member/payment') : 'payment';
            window.location.href = `${payHref}?plan=${encodeURIComponent(targetId)}`;
          } else {
            window.gfDialog.alert(res.error || 'Could not cancel subscription.', { title: 'Unable to switch plans' });
          }
        }
        return;
      }

      const btn = e.target.closest('[data-select-plan]');
      if (!btn) return;
      const id = btn.getAttribute('data-select-plan');
      const chosen = cachedPlans.find((p) => String(p.id) === String(id));

      sessionStorage.setItem('gymflow_selected_plan', id);
      document.querySelectorAll('.plan-card').forEach((c) => c.classList.toggle('is-selected', c.dataset.planId === id));

      if (go) {
        go.classList.remove('is-disabled');
        go.textContent = `Continue to Payment ($${chosen ? chosen.price : '0'})`;
        const payHref = window.gfAsset ? window.gfAsset('member/payment') : 'payment';
        go.setAttribute('href', `${payHref}?plan=${encodeURIComponent(id)}`);
      }

      if (noticeBox) {
        noticeBox.className = 'alert alert-ok';
        noticeBox.innerHTML = `
          <p style="margin:0 0 6px;">
            <strong>Selected Plan:</strong> You selected the <strong>${window.gfEscape(chosen ? chosen.name : 'new')}</strong> tier ($${window.gfEscape(chosen ? chosen.price : '0')}/${window.gfEscape(chosen ? chosen.period : 'month')}).
          </p>
          <p style="margin:0;">
            Click <strong>'Continue to Payment'</strong> below to complete your checkout and activate gym access.
          </p>
        `;
        noticeBox.classList.remove('hidden');
      }
    });

    const urlParams = new URLSearchParams(window.location.search);
    const selectParam = urlParams.get('select');
    if (selectParam) {
      setTimeout(() => {
        const targetBtn = document.querySelector(`[data-select-plan="${selectParam}"]`);
        if (targetBtn) targetBtn.click();
      }, 100);
    }
  });


  window.gfGetCachedPlans = () => cachedPlans;
  window.gfReloadPlans = async (container, selectable, all = false) => {
    await loadPlans(all);
    renderPlans(container, selectable, cachedPlans, null);
  };
})();
