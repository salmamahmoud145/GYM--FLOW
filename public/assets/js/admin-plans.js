(function () {
  document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('plan-form');
    if (!form) return;

    document.getElementById('add-plan')?.addEventListener('click', () => {
      form.reset();
      document.getElementById('p-id').value = '';
      form.scrollIntoView({ behavior: 'smooth' });
    });

    document.getElementById('admin-plans-grid')?.addEventListener('click', (e) => {
      const card = e.target.closest('.plan-card');
      if (!card) return;
      const plans = window.gfGetCachedPlans ? window.gfGetCachedPlans() : [];
      const p = plans.find((x) => String(x.id) === String(card.dataset.planId));
      if (!p) return;
      document.getElementById('p-id').value = p.id;
      document.getElementById('p-name').value = p.name;
      document.getElementById('p-price').value = p.price;
      document.getElementById('p-perks').value = p.perks.join('\n');
      document.getElementById('p-popular').checked = !!p.popular;
      form.scrollIntoView({ behavior: 'smooth' });
    });

    const tog = document.createElement('button');
    tog.type = 'button'; tog.className = 'btn btn-ghost'; tog.textContent = 'Activate / deactivate selected plan';
    tog.addEventListener('click', async () => {
      const id = Number(document.getElementById('p-id').value);
      if (!id) {
        await window.gfDialog.alert('Click a plan card first.', { title: 'Select a plan' });
        return;
      }
      const plans = window.gfGetCachedPlans ? window.gfGetCachedPlans() : [];
      const p = plans.find((x) => x.id === id);
      const res = await window.gfApi.post('api/plans/toggle', { id, active: p ? !p.is_active : false });
      if (!res.ok) {
        await window.gfDialog.alert(res.error || 'Could not change plan.', { title: 'Unable to change plan' });
        return;
      }
      if (window.gfReloadPlans) await window.gfReloadPlans(document.getElementById('admin-plans-grid'), true, true);
    });
    form.appendChild(tog);

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const id = document.getElementById('p-id').value;
      const res = await window.gfApi.post('api/plans', {
        id: id ? Number(id) : null,
        name: document.getElementById('p-name').value.trim(),
        price: parseFloat(document.getElementById('p-price').value).toFixed(2),
        perks: document.getElementById('p-perks').value.split('\n').map((s) => s.trim()).filter(Boolean),
        popular: document.getElementById('p-popular').checked
      });

      if (!res.ok) {
        await window.gfDialog.alert(res.error || 'Could not save plan.', { title: 'Unable to save plan' });
        return;
      }

      if (window.gfReloadPlans) {
        await window.gfReloadPlans(document.getElementById('admin-plans-grid'), true, true);
      }
      await window.gfDialog.alert('Membership plan saved successfully.', { title: 'Plan saved' });
    });
  });
})();
