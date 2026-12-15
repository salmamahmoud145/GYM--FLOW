    document.addEventListener('DOMContentLoaded', async () => {
      const wrap = document.getElementById('home-plans');
      if (!wrap) return;

      const res = await window.gfApi.get('api/plans');
      const plans = res.ok ? (res.plans || []) : [];
      const session = window.gfSession ? window.gfSession() : null;
      const isMember = session && session.role === 'member';
      const activeStatuses = ['active', 'frozen', 'expiring'];
      const hasActive = isMember && activeStatuses.includes(session.status);

      wrap.innerHTML = plans.map(p => {
        const slug = p.slug || p.name.toLowerCase();
        const isCurrentActive = hasActive && session.plan && session.plan.toLowerCase() === p.name.toLowerCase();

        let actionHtml = '';
        if (isCurrentActive) {
          actionHtml = `
            <a class="btn btn-ghost btn-block" href="${window.gfAsset('member/subscription')}" style="border:2px dashed var(--ink);">
              Current Active Plan
            </a>
            <p class="muted center" style="margin:6px 0 0; font-size:0.82rem;">You are currently enrolled in this tier.</p>
          `;
        } else if (hasActive) {
          actionHtml = `
            <a class="btn btn-accent btn-block" href="${window.gfAsset('member/subscription')}">
              Manage in Subscription Hub
            </a>
            <p class="muted center" style="margin:6px 0 0; font-size:0.82rem;">Cancel current plan to switch tiers</p>
          `;
        } else if (isMember) {
          actionHtml = `
            <a class="btn ${p.popular ? 'btn-primary' : 'btn-accent'} btn-block" href="${window.gfAsset('member/subscription')}?select=${p.id}">
              Choose ${window.gfEscape(p.name)} Plan
            </a>
          `;
        } else {
          actionHtml = `
            <a class="btn ${p.popular ? 'btn-primary' : 'btn-accent'} btn-block" href="${window.gfAsset('register')}?plan=${encodeURIComponent(slug)}">
              Choose ${window.gfEscape(p.name)} Plan
            </a>
          `;
        }

        return `
          <article class="plan-card${p.popular ? ' is-selected' : ''}" style="display:flex; flex-direction:column; justify-content:space-between;">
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
                ${p.perks.map(x => `<li style="font-size:0.95rem;">${window.gfEscape(x)}</li>`).join('')}
              </ul>
            </div>
            <div style="margin-top:auto;">
              ${actionHtml}
            </div>
          </article>
        `;
      }).join('');
    });
  
