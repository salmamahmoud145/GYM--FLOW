<main class="gf-main">
      <header class="gf-page-head gf-row">
        <div class="gf-grow">
          <h1 class="gf-page-title">Gym Members</h1>
          <p class="gf-page-sub">View registered members, search by name/email, update membership tiers, and manage account statuses.</p>
        </div>
        <button type="button" class="btn btn-primary" id="btn-add-member">Add Member</button>
      </header>

      <div class="gf-toolbar">
        <div class="field">
          <label for="search">Search Directory</label>
          <input class="input" id="search" placeholder="Search by name or email address...">
        </div>
        <div class="field">
          <label for="status-filter">Filter by Status</label>
          <select class="select" id="status-filter">
            <option value="">All Statuses</option>
            <option value="active">Active</option>
            <option value="expiring">Expiring</option>
            <option value="expired">Expired</option>
            <option value="frozen">Frozen (On Hold)</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
      </div>

      <div class="table-wrap">
        <table class="table" id="members-table">
          <thead>
            <tr>
              <th>Member Name</th>
              <th>Email</th>
              <th>Membership Plan</th>
              <th>Account Status</th>
              <th>Join Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr><td colspan="6" class="muted">Loading members list...</td></tr>
          </tbody>
        </table>
      </div>
    </main>
