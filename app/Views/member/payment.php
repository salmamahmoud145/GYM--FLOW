<main class="gf-main">
      <header class="gf-page-head">
        <h1 class="gf-page-title">Pay / Enroll in Membership</h1>
        <p class="gf-page-sub">Secure digital checkout for plan enrollment and membership activation.</p>
      </header>

      <section id="duplicate-plan-blocked" class="hidden" style="margin-bottom:32px;">
        <div class="panel" style="border-left: 6px solid var(--tape); background:var(--paper);">
          <h2 class="panel-title" style="color:var(--ink); margin-bottom:8px;">Active Membership Detected</h2>
          <p class="muted" style="margin-bottom:16px; line-height:1.5;">
            You currently have an active <strong id="blocked-current-plan">Premium</strong> membership. To prevent duplicate billing and overlapping subscriptions, you cannot checkout a new plan while your current membership is active.
          </p>
          <div class="gf-grid gf-cols-3" style="margin-bottom:20px;">
            <div class="tile tile-flat" style="padding:14px; background:var(--chalk);">
              <span class="tile-label" style="font-size:0.85rem;">Current Plan</span>
              <strong id="blocked-plan-name" style="font-size:1.25rem;">Premium</strong>
            </div>
            <div class="tile tile-flat" style="padding:14px; background:var(--chalk);">
              <span class="tile-label" style="font-size:0.85rem;">Membership Status</span>
              <span id="blocked-plan-status" class="badge badge-ok">Active</span>
            </div>
            <div class="tile tile-flat" style="padding:14px; background:var(--chalk);">
              <span class="tile-label" style="font-size:0.85rem;">Valid Until</span>
              <strong id="blocked-plan-expiry" style="font-size:1.25rem;">2026-08-12</strong>
            </div>
          </div>
          <div class="gf-row" style="gap:14px; flex-wrap:wrap;">
            <button type="button" class="btn btn-danger" id="btn-blocked-cancel-switch">Cancel Current Plan &amp; Proceed to Checkout</button>
            <a class="btn btn-ghost" href="<?= e(url('member/subscription')) ?>">Manage in Subscription Hub</a>
            <a class="btn btn-ghost" href="<?= e(url('dashboard/member')) ?>">Return to Dashboard</a>
          </div>
        </div>
      </section>

      <div id="pending-reception-notice" class="alert alert-warn hidden" style="margin-bottom:24px;"></div>

      <div class="gf-split" id="checkout-container">
        <form class="panel" data-csrf id="payment-form" novalidate>
          <h2 class="panel-title">Checkout</h2>
          
          <div class="field">
            <label>Payment Method</label>
            <label class="check"><input type="radio" name="method" value="Card" checked> Credit / Debit Card (Instant online activation)</label>
            <label class="check"><input type="radio" name="method" value="Reception"> Pay at Reception Desk (Requires staff verification)</label>
          </div>

          <div id="card-fields">
            <div class="field">
              <label for="card-num">Card Number</label>
              <input class="input" id="card-num" type="text" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="4111 2222 3333 4444" required>
            </div>
            <div class="form-grid">
              <div class="field">
                <label for="card-exp">Expiry Date</label>
                <input class="input" id="card-exp" type="text" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="MM/YY" required>
              </div>
              <div class="field">
                <label for="card-cvv">CVV / CVC</label>
                <input class="input" id="card-cvv" type="text" inputmode="numeric" autocomplete="cc-csc" maxlength="4" placeholder="123" required>
              </div>
            </div>
          </div>

          <p class="field-hint" style="margin-top:16px;">
            Amount Due Today: <strong id="pay-amount" style="font-size:1.25rem; color:var(--cobalt);">$79.00</strong>
          </p>

          <button type="submit" class="btn btn-primary btn-lg" id="submit-pay-btn" style="margin-top:14px;">Complete Payment</button>
        </form>

        <aside class="panel panel-flat" style="border:var(--line); box-shadow:var(--hard-sm);">
          <h3 style="text-transform:uppercase; font-size:1.3rem;">Order Summary</h3>
          <dl class="kv">
            <dt>Selected Membership</dt>
            <dd id="summary-plan">Premium</dd>
            <dt>Billing Period</dt>
            <dd id="summary-period">30 Days</dd>
            <dt>Total Amount</dt>
            <dd id="summary-total" style="color:var(--cobalt); font-size:1.4rem;">$79.00</dd>
          </dl>
          <div style="margin-top:20px; font-size:0.85rem; color:var(--muted); line-height:1.4;" id="summary-desc">
            Includes full gym floor access, group fitness classes, and priority scheduling based on tier.
          </div>
        </aside>
      </div>

      <div id="pay-result-container" class="hidden" style="margin-top:24px;"></div>
    </main>
