<main class="gf-main">
      <header class="gf-page-head gf-row">
        <div class="gf-grow">
          <h1 class="gf-page-title">Membership Plans</h1>
          <p class="gf-page-sub">Configure gym membership tiers, monthly pricing, and member privileges.</p>
        </div>
        <button class="btn btn-primary" type="button" id="add-plan">Add New Plan</button>
      </header>

      <div class="gf-grid gf-cols-3" id="admin-plans-grid"></div>

      <section class="panel" style="margin-top:28px">
        <h2 class="panel-title">Plan Editor</h2>
        <form data-csrf id="plan-form" class="form-grid">
          <input type="hidden" name="id" id="p-id">
          <div class="field">
            <label for="p-name">Plan Name</label>
            <input class="input" id="p-name" required placeholder="e.g. Basic, Premium, Elite">
          </div>
          <div class="field">
            <label for="p-price">Monthly Price ($)</label>
            <input class="input" id="p-price" required pattern="[0-9]+(\.[0-9]{2})?" placeholder="79.00">
          </div>
          <div class="field span-2">
            <label for="p-perks">Plan Benefits (One perk per line)</label>
            <textarea class="textarea" id="p-perks" placeholder="Full gym floor access&#10;Unlimited classes&#10;Sauna access"></textarea>
          </div>
          <div class="field span-2">
            <label class="check"><input type="checkbox" id="p-popular"> Highlight as 'Most Popular' plan</label>
          </div>
          <div class="form-actions span-2">
            <button class="btn btn-primary btn-lg" type="submit">Save Plan</button>
          </div>
        </form>
      </section>
    </main>
