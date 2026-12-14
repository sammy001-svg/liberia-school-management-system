<?php require ROOT_DIR . '/app/Views/layouts/header.php'; ?>
<?php
  $csrf = htmlspecialchars($csrf_token);
  $base = $cfg['url'] . '/school/finance';
  $m    = fn($n, $c) => Finance::money($n, $c);
  $acc  = fn($n) => htmlspecialchars((string)$n);
  $today = date('Y-m-d');
?>
<div class="page-header">
  <div>
    <div class="page-header-title">Accounts</div>
    <div class="page-header-sub">
      Where the school&rsquo;s money sits. Every balance here is worked out from the entries behind it,
      so it can always be reconciled against the payments, collections and expenses it came from.
    </div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?= $base ?>/accounts/transactions" class="btn btn-outline">Transaction History</a>
    <a href="<?= $base ?>/accounts/balance-sheet" class="btn btn-outline">Balance Sheet</a>
    <?php if ($accounts): ?>
      <button type="button" class="btn btn-secondary" onclick="openModal('transferModal')">Move Money</button>
    <?php endif; ?>
    <button type="button" class="btn btn-primary" onclick="newAccount()">+ New Account</button>
  </div>
</div>

<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" style="margin-bottom:16px;"><?= htmlspecialchars($flash['message']) ?></div>
<?php endif; ?>

<?php if (!$accounts): ?>
  <div class="card"><div class="empty-state">
    <div class="empty-state-icon">&#127974;</div>
    <div class="empty-state-text" style="max-width:520px;margin:0 auto;">
      No accounts yet. Add the bank accounts, cash box and mobile-money wallets the school actually uses.
      Once they are here, every payment, collection and expense can say which account the money went into
      or came out of &mdash; and these balances start to build themselves.
    </div>
    <button type="button" class="btn btn-primary mt-16" onclick="newAccount()">+ Add the first account</button>
  </div></div>
<?php else: ?>

  <!-- What the school holds, per currency -->
  <div class="stat-grid">
    <?php foreach ($totals as $t): ?>
      <div class="stat-card">
        <div class="stat-label">Held in <?= $acc($t['currency']) ?></div>
        <div class="stat-value"><?= $m($t['balance'], $t['currency']) ?></div>
        <div class="stat-sub" style="font-size:11.5px;color:var(--text-muted);margin-top:4px;">
          across <?= (int)$t['accounts'] ?> account<?= $t['accounts'] === 1 ? '' : 's' ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if ($unassigned['entries'] > 0): ?>
      <div class="stat-card" style="--card-color:var(--orange,#F59E0B);">
        <div class="stat-label">Not yet assigned</div>
        <div class="stat-value"><?= (int)$unassigned['entries'] ?></div>
        <div class="stat-sub" style="font-size:11.5px;color:var(--text-muted);margin-top:4px;">
          entries with no account on them
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($unassigned['entries'] > 0): ?>
    <div class="alert alert-warning" style="margin-bottom:16px;">
      <strong><?= (int)$unassigned['entries'] ?> entries carry no account.</strong>
      They were recorded before the accounts were set up, so they are counted in the school&rsquo;s income and
      expenditure but not in any account balance. Open each one and choose the account it belongs to, and these
      balances will take them in.
    </div>
  <?php endif; ?>

  <!-- One card per account -->
  <div class="card" style="margin-bottom:16px;">
    <div class="card-header">
      <div><div class="card-title">The accounts</div>
        <div style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">
          Opening balance, what has moved, and what is in there now.
        </div></div>
    </div>
    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Account</th><th>Type</th><th class="num">Opening</th>
            <th class="num">Money in</th><th class="num">Money out</th><th class="num">Balance</th><th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($accounts as $a): $cur = $a['currency']; ?>
          <tr<?= (int)$a['is_active'] === 0 ? ' style="opacity:.55;"' : '' ?>>
            <td>
              <a href="<?= $base ?>/accounts/<?= (int)$a['id'] ?>" class="fw-600"><?= $acc($a['name']) ?></a>
              <?php if ((int)$a['is_active'] === 0): ?><span class="badge badge-muted" style="margin-left:6px;">closed</span><?php endif; ?>
              <div style="font-size:11.5px;color:var(--text-muted);">
                <?= $acc(trim(($a['bank_name'] ?? '') . ' ' . ($a['account_number'] ? '· ' . $a['account_number'] : ''))) ?: '&nbsp;' ?>
              </div>
            </td>
            <td><span class="badge badge-muted"><?= $acc($types[$a['account_type']] ?? $a['account_type']) ?></span>
                <span class="badge badge-info" style="margin-left:4px;"><?= $acc($cur) ?></span></td>
            <td class="num"><?= $m($a['opening_balance'], $cur) ?></td>
            <td class="num" style="color:var(--success,#10B981);"><?= $m($a['money_in'], $cur) ?></td>
            <td class="num" style="color:var(--danger,#EF4444);"><?= $m($a['money_out'], $cur) ?></td>
            <td class="num fw-600" style="font-size:14px;"><?= $m($a['balance'], $cur) ?></td>
            <td style="white-space:nowrap;text-align:right;">
              <a href="<?= $base ?>/accounts/<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline">Statement</a>
              <button type="button" class="btn btn-sm btn-outline" onclick='editAccount(<?= json_encode($a, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Edit</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="form-row" style="align-items:flex-start;">
    <!-- Recent movements -->
    <div class="card" style="flex:2;min-width:320px;">
      <div class="card-header">
        <div class="card-title">Latest movements</div>
        <a href="<?= $base ?>/accounts/transactions" class="btn btn-sm btn-outline">See all</a>
      </div>
      <?php if (!$recent): ?>
        <div class="card-body"><div class="form-hint">Nothing has moved through these accounts yet.</div></div>
      <?php else: ?>
      <div class="table-wrapper">
        <table class="table">
          <thead><tr><th>Date</th><th>Account</th><th>Details</th><th class="num">In</th><th class="num">Out</th></tr></thead>
          <tbody>
            <?php foreach ($recent as $r): ?>
            <tr>
              <td style="white-space:nowrap;"><?= date('j M', strtotime($r['entry_date'])) ?></td>
              <td><?= $acc($r['account_name']) ?></td>
              <td><?= $acc(mb_strimwidth((string)$r['detail'], 0, 54, '…')) ?></td>
              <td class="num" style="color:var(--success,#10B981);"><?= (float)$r['money_in'] ? $m($r['money_in'], $r['currency']) : '' ?></td>
              <td class="num" style="color:var(--danger,#EF4444);"><?= (float)$r['money_out'] ? $m($r['money_out'], $r['currency']) : '' ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <!-- Transfers between the school's own accounts -->
    <div class="card" style="flex:1;min-width:280px;">
      <div class="card-header">
        <div class="card-title">Money moved between accounts</div>
        <?php if ($accounts): ?><button type="button" class="btn btn-sm btn-secondary" onclick="openModal('transferModal')">Move</button><?php endif; ?>
      </div>
      <?php if (!$transfers): ?>
        <div class="card-body"><div class="form-hint">No transfers recorded.</div></div>
      <?php else: ?>
      <div class="table-wrapper">
        <table class="table">
          <thead><tr><th>Date</th><th>From &rarr; To</th><th class="num">Amount</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($transfers as $t): $off = $t['status'] === 'cancelled'; ?>
            <tr<?= $off ? ' style="opacity:.5;"' : '' ?>>
              <td style="white-space:nowrap;"><?= date('j M', strtotime($t['transfer_date'])) ?></td>
              <td style="font-size:12px;">
                <?= $acc($t['from_name']) ?> &rarr; <?= $acc($t['to_name']) ?>
                <?php if ($off): ?><br><span class="badge badge-muted">cancelled</span><?php endif; ?>
              </td>
              <td class="num"><?= $m($t['amount'], $t['currency']) ?></td>
              <td style="text-align:right;">
                <?php if (!$off): ?>
                <button type="button" class="btn btn-sm btn-outline"
                        onclick="cancelTransfer(<?= (int)$t['id'] ?>)">Cancel</button>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<!-- ── Add / edit an account ─────────────────────────────────────────── -->
<div class="modal-overlay" id="accountModal">
  <div class="modal">
    <form method="POST" action="<?= $base ?>/accounts/save">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="acc_id" value="">
      <div class="modal-header">
        <div class="modal-title" id="accModalTitle">New account</div>
        <button type="button" class="modal-close" onclick="closeModal('accountModal')">&times;</button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">What the school calls it *</label>
          <input type="text" name="name" id="acc_name" class="form-control" required
                 placeholder="e.g. Ecobank Operating Account, or Front Office Cash">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Kind of account</label>
            <select name="account_type" id="acc_type" class="form-control">
              <?php foreach ($types as $k => $label): ?>
                <option value="<?= $acc($k) ?>"><?= $acc($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Currency</label>
            <select name="currency" id="acc_currency" class="form-control">
              <?php foreach ($currencies as $c): ?>
                <option value="<?= $acc($c) ?>" <?= $c === ($finSettings['default_currency'] ?? 'LRD') ? 'selected' : '' ?>><?= $acc($c) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-hint" id="acc_cur_locked" style="display:none;">
              Fixed &mdash; entries are already recorded against this account.
            </div>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Bank or provider</label>
            <input type="text" name="bank_name" id="acc_bank" class="form-control" placeholder="Optional">
          </div>
          <div class="form-group">
            <label class="form-label">Account number</label>
            <input type="text" name="account_number" id="acc_number" class="form-control" placeholder="Optional">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Opening balance</label>
            <input type="number" step="0.01" name="opening_balance" id="acc_opening" class="form-control" value="0.00">
            <div class="form-hint">What was already in the account before the system started tracking it.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Opening date</label>
            <input type="date" name="opening_date" id="acc_opening_date" class="form-control" value="<?= $today ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Note</label>
          <input type="text" name="notes" id="acc_notes" class="form-control" placeholder="Optional — what this account is used for">
        </div>
      </div>
      <div class="modal-footer" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
        <span id="acc_toggle_slot"></span>
        <span style="display:flex;gap:10px;">
          <button type="button" class="btn btn-outline" onclick="closeModal('accountModal')">Cancel</button>
          <button type="submit" class="btn btn-primary">Save account</button>
        </span>
      </div>
    </form>
  </div>
</div>

<!-- ── Move money between accounts ───────────────────────────────────── -->
<div class="modal-overlay" id="transferModal">
  <div class="modal">
    <form method="POST" action="<?= $base ?>/accounts/transfer">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <div class="modal-header">
        <div class="modal-title">Move money between accounts</div>
        <button type="button" class="modal-close" onclick="closeModal('transferModal')">&times;</button>
      </div>
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Out of *</label>
            <select name="from_account_id" id="tr_from" class="form-control" required onchange="checkTransfer()">
              <option value="">— choose —</option>
              <?php foreach ($accounts as $a): if (!(int)$a['is_active']) continue; ?>
                <option value="<?= (int)$a['id'] ?>" data-cur="<?= $acc($a['currency']) ?>"><?= $acc($a['name']) ?> (<?= $acc($a['currency']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Into *</label>
            <select name="to_account_id" id="tr_to" class="form-control" required onchange="checkTransfer()">
              <option value="">— choose —</option>
              <?php foreach ($accounts as $a): if (!(int)$a['is_active']) continue; ?>
                <option value="<?= (int)$a['id'] ?>" data-cur="<?= $acc($a['currency']) ?>"><?= $acc($a['name']) ?> (<?= $acc($a['currency']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="alert alert-warning" id="tr_warn" style="display:none;margin-bottom:12px;"></div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Amount *</label>
            <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Date moved *</label>
            <input type="date" name="transfer_date" class="form-control" value="<?= $today ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Reference</label>
            <input type="text" name="reference" class="form-control" placeholder="Slip or voucher number">
          </div>
          <div class="form-group">
            <label class="form-label">Note</label>
            <input type="text" name="notes" class="form-control" placeholder="What it was for">
          </div>
        </div>
        <div class="form-hint">
          This records one movement with two sides: it leaves the first account and lands in the second,
          so the two balances always agree. It is not income and not an expense.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('transferModal')">Cancel</button>
        <button type="submit" class="btn btn-primary" id="tr_submit">Record the transfer</button>
      </div>
    </form>
  </div>
</div>

<form method="POST" id="cancelTransferForm" action="" style="display:none;">
  <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
  <input type="hidden" name="reason" id="cancelReason">
</form>

<script>
  var ACCOUNTS_BASE = '<?= $base ?>/accounts';
  function openModal(id)  { document.getElementById(id).classList.add('active'); }
  function closeModal(id) { document.getElementById(id).classList.remove('active'); }

  function newAccount() {
    document.getElementById('accModalTitle').textContent = 'New account';
    ['acc_id','acc_name','acc_bank','acc_number','acc_notes'].forEach(function (f) {
      document.getElementById(f).value = '';
    });
    document.getElementById('acc_opening').value = '0.00';
    document.getElementById('acc_opening_date').value = '<?= $today ?>';
    document.getElementById('acc_currency').disabled = false;
    document.getElementById('acc_cur_locked').style.display = 'none';
    document.getElementById('acc_toggle_slot').innerHTML = '';
    openModal('accountModal');
  }

  function editAccount(a) {
    document.getElementById('accModalTitle').textContent = a.name;
    document.getElementById('acc_id').value = a.id;
    document.getElementById('acc_name').value = a.name || '';
    document.getElementById('acc_type').value = a.account_type || 'bank';
    document.getElementById('acc_currency').value = a.currency || '';
    document.getElementById('acc_bank').value = a.bank_name || '';
    document.getElementById('acc_number').value = a.account_number || '';
    document.getElementById('acc_opening').value = a.opening_balance || '0.00';
    document.getElementById('acc_opening_date').value = a.opening_date || '';
    document.getElementById('acc_notes').value = a.notes || '';

    // An account with entries against it keeps its currency: changing it would
    // re-denominate every figure already recorded.
    var locked = Number(a.entries || 0) > 0;
    document.getElementById('acc_currency').disabled = locked;
    document.getElementById('acc_cur_locked').style.display = locked ? '' : 'none';

    var label = Number(a.is_active) === 1 ? 'Close this account' : 'Reopen this account';
    document.getElementById('acc_toggle_slot').innerHTML =
      '<button type="button" class="btn btn-sm btn-outline" onclick="toggleAccount(' + a.id + ')">' + label + '</button>';
    openModal('accountModal');
  }

  function toggleAccount(id) {
    var f = document.getElementById('cancelTransferForm');
    f.action = ACCOUNTS_BASE + '/' + id + '/toggle';
    document.getElementById('cancelReason').value = '';
    f.submit();
  }

  function cancelTransfer(id) {
    var why = window.prompt('Why is this transfer being cancelled? It stays on the record with the reason.');
    if (why === null || why.trim() === '') { return; }
    var f = document.getElementById('cancelTransferForm');
    f.action = ACCOUNTS_BASE + '/transfers/' + id + '/cancel';
    document.getElementById('cancelReason').value = why.trim();
    f.submit();
  }

  // Money only moves between accounts holding the same currency: anything else is
  // an exchange and needs a rate, which this is not.
  function checkTransfer() {
    var from = document.getElementById('tr_from'), to = document.getElementById('tr_to');
    var w = document.getElementById('tr_warn'), go = document.getElementById('tr_submit');
    var fc = from.selectedOptions[0] && from.selectedOptions[0].dataset.cur;
    var tc = to.selectedOptions[0] && to.selectedOptions[0].dataset.cur;
    var bad = '';
    if (from.value && to.value && from.value === to.value) { bad = 'A transfer needs two different accounts.'; }
    else if (fc && tc && fc !== tc) {
      bad = 'Those accounts hold different currencies (' + fc + ' and ' + tc + '). ' +
            'Money can only be moved between accounts in the same currency.';
    }
    w.textContent = bad;
    w.style.display = bad ? '' : 'none';
    go.disabled = !!bad;
  }
</script>

<?php require ROOT_DIR . '/app/Views/layouts/footer.php'; ?>
