<?php require ROOT_DIR . '/app/Views/layouts/header.php'; ?>
<?php $csrf = htmlspecialchars($csrf_token); $base = $cfg['url'] . '/school/finance'; $s = $finSettings; ?>
<div class="page-header">
  <div>
    <div class="page-header-title">Finance Settings</div>
    <div class="page-header-sub">Currencies, approval rules and the category lists used by expenses and extra collections.</div>
  </div>
  <a href="<?= $base ?>/billing" class="btn btn-outline">Student Types (Billing Setup)</a>
</div>

<form method="POST" action="<?= $base ?>/settings/save" style="max-width:760px;">
  <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
  <div class="card">
    <div class="card-header"><div class="card-title">💱 Currency</div></div>
    <div class="card-body">
      <div class="form-row">
        <div class="form-group"><label class="form-label">Default Currency</label>
          <select name="default_currency" class="form-control"><?php foreach (Finance::CURRENCIES as $c => $sym): ?><option value="<?= $c ?>" <?= $s['default_currency'] === $c ? 'selected' : '' ?>><?= $c ?> (<?= $sym ?>)</option><?php endforeach; ?></select></div>
        <div class="form-group"><label class="form-label">Second Currency</label>
          <label style="display:flex;gap:8px;align-items:center;font-size:13px;margin-bottom:8px;"><input type="checkbox" name="allow_secondary" value="1" <?= $s['secondary_currency'] ? 'checked' : '' ?> onchange="document.getElementById('secCur').disabled=!this.checked"> Allow a second currency</label>
          <select name="secondary_currency" id="secCur" class="form-control" <?= $s['secondary_currency'] ? '' : 'disabled' ?>><?php foreach (Finance::CURRENCIES as $c => $sym): ?><option value="<?= $c ?>" <?= ($s['secondary_currency'] ?: 'USD') === $c ? 'selected' : '' ?>><?= $c ?> (<?= $sym ?>)</option><?php endforeach; ?></select></div>
      </div>
      <div class="form-hint">With a second currency, each bill, expense and collection can be in either currency. Reports total each currency separately — they are never added together.</div>
    </div>
  </div>

  <div class="card mt-16">
    <div class="card-header"><div class="card-title">✔ Approvals &amp; Controls</div></div>
    <div class="card-body" style="display:grid;gap:14px;">
      <?php foreach ([
        ['payment_approval', 'Payment Approval System', 'Fee payments recorded by staff who can’t approve wait in Payment Approvals and don’t count until a School Admin (or anyone with finance.approve) accepts them.'],
        ['expense_approval', 'Expense Approval System', 'Expenses recorded by staff who can’t approve wait in Expense Approvals before they count.'],
        ['block_arrears_enrollment', 'Block Enrollment With Arrears', 'A student who still owes from a previous year can’t be enrolled for a new year until the arrears are paid, written off, or an override is approved.'],
        ['payment_audit', 'Payment Records Audit', 'Show the reconciliation view (payments by method and by cashier, including cancelled ones) in Financial Records.'],
        ['daily_receipts', 'Daily Receipts Summary', 'Show the end-of-day summary of everything received.'],
      ] as [$k, $label, $hint]): ?>
        <label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer;">
          <input type="checkbox" name="<?= $k ?>" value="1" <?= $s[$k] === '1' ? 'checked' : '' ?> style="margin-top:3px;">
          <span><span class="fw-600"><?= $label ?></span><br><span class="form-hint" style="font-size:12px;"><?= $hint ?></span></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>
  <div style="margin-top:16px;"><button type="submit" class="btn btn-primary">Save Settings</button></div>
</form>

<?php foreach (['revenue' => '📘 Revenue Accounts', 'expense' => '🧾 Expense Categories',
               'collection' => '💵 Collection Categories'] as $kind => $title): ?>
<div class="card mt-16" id="<?= $kind ?>" style="max-width:760px;">
  <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;"><div class="card-title"><?= $title ?></div>
    <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('merge_<?= $kind ?>').classList.add('open')">Merge <?= $kind === 'revenue' ? 'Accounts' : 'Categories' ?></button></div>
  <form method="POST" action="<?= $base ?>/settings/categories">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="kind" value="<?= $kind ?>">
    <div class="card-body">
      <div class="form-hint" style="margin:0 0 12px;">
        <?php if ($kind === 'revenue'): ?>
          The revenue lines on the income statement. Each fee bill is billed against one of these, so
          “Tuition: 1st Installment” and “Tuition: 2nd Installment” both report as Tuition, and the
          installments appear in the notes instead. Renaming an account here renames it everywhere at
          once — the bills follow it, because they point at the account rather than its name.
        <?php else: ?>
          Renaming a category renames it on every past entry too.
        <?php endif; ?>
        Untick &ldquo;In use&rdquo; to hide it from the forms without touching history.
      </div>
      <?php if ($kind === 'revenue' && !empty($unclassifiedBills)): ?>
        <div class="alert alert-warning" style="font-size:12.5px;">
          <strong><?= count($unclassifiedBills) ?> bill<?= count($unclassifiedBills) === 1 ? '' : 's' ?></strong>
          <?= count($unclassifiedBills) === 1 ? 'has' : 'have' ?> no revenue account yet, so
          <?= count($unclassifiedBills) === 1 ? 'it is' : 'they are' ?> grouped on the income statement as
          &ldquo;Unclassified fees&rdquo;. Set each one&rsquo;s account under
          <a href="<?= $base ?>/billing">Billing Setup</a>:
          <div style="margin-top:6px;color:var(--text-muted);">
            <?php foreach (array_slice($unclassifiedBills, 0, 8) as $b): ?>
              <div><?= htmlspecialchars($b['description']) ?><?php if ($b['class_name']): ?> · <?= htmlspecialchars($b['class_name']) ?><?php endif; ?><?php if ($b['year_name']): ?> · <?= htmlspecialchars($b['year_name']) ?><?php endif; ?></div>
            <?php endforeach; ?>
            <?php if (count($unclassifiedBills) > 8): ?><div>… and <?= count($unclassifiedBills) - 8 ?> more</div><?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
      <div style="display:grid;grid-template-columns:1fr auto auto;gap:8px 12px;align-items:center;">
        <?php foreach ($cats[$kind] as $c): ?>
          <input type="text" name="cats[<?= $c['id'] ?>][name]" class="form-control" value="<?= htmlspecialchars($c['name']) ?>" maxlength="120">
          <span style="font-size:11.5px;color:var(--text-muted);white-space:nowrap;"><?= (int)$c['uses'] ?> entries</span>
          <label style="display:flex;gap:6px;font-size:12.5px;white-space:nowrap;"><input type="checkbox" name="cats[<?= $c['id'] ?>][active]" value="1" <?= $c['is_active'] ? 'checked' : '' ?>> In use</label>
        <?php endforeach; ?>
      </div>
      <div id="new_<?= $kind ?>" style="margin-top:10px;"></div>
      <button type="button" class="btn btn-sm btn-outline" style="margin-top:8px;" onclick="document.getElementById('new_<?= $kind ?>').insertAdjacentHTML('beforeend','<input type=text name=new[] class=form-control style=margin-bottom:8px maxlength=120 placeholder=&quot;New <?= $kind === 'revenue' ? 'revenue account' : 'category' ?>&quot;>')">＋ Add <?= $kind === 'revenue' ? 'Account' : 'Category' ?></button>
    </div>
    <div style="padding:0 20px 18px;"><button type="submit" class="btn btn-primary">Save <?= $kind === 'revenue' ? 'Revenue Accounts' : 'Categories' ?></button></div>
  </form>
</div>

<div class="modal-overlay" id="merge_<?= $kind ?>">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">Merge <?= ucfirst($kind) ?> Categories</div><button type="button" class="modal-close" onclick="document.getElementById('merge_<?= $kind ?>').classList.remove('open')">&times;</button></div>
    <form method="POST" action="<?= $base ?>/settings/categories/merge">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="kind" value="<?= $kind ?>">
      <div class="modal-body">
        <div style="max-height:240px;overflow:auto;border:1px solid var(--border);border-radius:8px;padding:8px;margin-bottom:12px;">
          <?php foreach ($cats[$kind] as $c): ?><label style="display:flex;gap:8px;font-size:13px;padding:3px;"><input type="checkbox" name="sources[]" value="<?= htmlspecialchars($c['name']) ?>"> <?= htmlspecialchars($c['name']) ?> <span style="color:var(--text-muted)">(<?= (int)$c['uses'] ?>)</span></label><?php endforeach; ?>
        </div>
        <div class="form-group"><label class="form-label">Keep this name</label>
          <select name="target" class="form-control"><?php foreach ($cats[$kind] as $c): ?><option><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="document.getElementById('merge_<?= $kind ?>').classList.remove('open')">Cancel</button><button type="submit" class="btn btn-primary">Merge</button></div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<!-- ── The school's accounts ─────────────────────────────────────────────
     Set up here; the balances and the history live in the Accounts module. -->
<div class="card mt-16">
  <div class="card-header">
    <div><div class="card-title">&#127974; Accounts</div>
      <div style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">
        The bank accounts, cash boxes and mobile-money wallets the school keeps its money in.
        Once they are set up, every payment, collection and expense can say which account it went
        into or came out of.
      </div></div>
    <a href="<?= $base ?>/accounts" class="btn btn-primary">Open Accounts</a>
  </div>
  <div class="card-body">
    <?php if (empty($accounts)): ?>
      <div class="form-hint" style="margin:0;">
        No accounts yet. <a href="<?= $base ?>/accounts">Add the first one</a> &mdash; you only need its
        name, what kind of account it is, and the currency it holds.
      </div>
    <?php else: ?>
      <div class="table-wrapper">
        <table class="table">
          <thead><tr><th>Account</th><th>Kind</th><th>Currency</th><th>Details</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($accounts as $a): ?>
            <tr<?= (int)$a['is_active'] === 0 ? ' style="opacity:.55;"' : '' ?>>
              <td class="fw-600"><?= htmlspecialchars($a['name']) ?>
                <?php if ((int)$a['is_active'] === 0): ?><span class="badge badge-muted" style="margin-left:6px;">closed</span><?php endif; ?></td>
              <td><?= htmlspecialchars(Accounts::TYPES[$a['account_type']] ?? $a['account_type']) ?></td>
              <td><span class="badge badge-info"><?= htmlspecialchars($a['currency']) ?></span></td>
              <td style="font-size:12px;color:var(--text-muted);">
                <?= htmlspecialchars(trim(($a['bank_name'] ?? '') . ' ' . ($a['account_number'] ? '· ' . $a['account_number'] : ''))) ?>
              </td>
              <td style="text-align:right;"><a href="<?= $base ?>/accounts" class="btn btn-sm btn-outline">Manage</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require ROOT_DIR . '/app/Views/layouts/footer.php'; ?>
