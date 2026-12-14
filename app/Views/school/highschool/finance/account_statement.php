<?php require ROOT_DIR . '/app/Views/layouts/header.php'; ?>
<?php
  $base = $cfg['url'] . '/school/finance';
  $cur  = $account['currency'];
  $m    = fn($n) => Finance::money($n, $cur);
  $e    = fn($v) => htmlspecialchars((string)$v);
  $qs   = 'account_id=' . (int)$account['id'] . '&from=' . urlencode($from) . '&to=' . urlencode($to);
?>
<div class="breadcrumb">
  <a href="<?= $base ?>/accounts">Accounts</a><span>/</span><span><?= $e($account['name']) ?></span>
</div>

<div class="page-header">
  <div>
    <div class="page-header-title"><?= $e($account['name']) ?></div>
    <div class="page-header-sub">
      <?= $e(Accounts::TYPES[$account['account_type']] ?? $account['account_type']) ?> ·
      <?= $e($cur) ?><?= $account['bank_name'] ? ' · ' . $e($account['bank_name']) : '' ?><?= $account['account_number'] ? ' · ' . $e($account['account_number']) : '' ?>
    </div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?= $base ?>/accounts/export?doc=statement&<?= $qs ?>" class="btn btn-outline">Excel</a>
    <a href="<?= $base ?>/accounts/print?doc=statement&<?= $qs ?>" target="_blank" class="btn btn-outline">Print / PDF</a>
  </div>
</div>

<form method="GET" action="<?= $base ?>/accounts/<?= (int)$account['id'] ?>" class="card" style="margin-bottom:16px;">
  <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div class="form-group" style="margin:0;">
      <label class="form-label">From</label>
      <input type="date" name="from" class="form-control" value="<?= $e($from) ?>">
    </div>
    <div class="form-group" style="margin:0;">
      <label class="form-label">To</label>
      <input type="date" name="to" class="form-control" value="<?= $e($to) ?>">
    </div>
    <button class="btn btn-primary">Show</button>
    <a href="<?= $base ?>/accounts/<?= (int)$account['id'] ?>?from=&to=" class="btn btn-outline">All entries</a>
  </div>
</form>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Opening balance</div>
    <div class="stat-value"><?= $m($opening) ?></div>
  </div>
  <div class="stat-card" style="--card-color:var(--success,#10B981);">
    <div class="stat-label">Money in</div>
    <div class="stat-value" style="color:var(--success,#10B981);"><?= $m($moneyIn) ?></div>
  </div>
  <div class="stat-card" style="--card-color:var(--danger,#EF4444);">
    <div class="stat-label">Money out</div>
    <div class="stat-value" style="color:var(--danger,#EF4444);"><?= $m($moneyOut) ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Closing balance</div>
    <div class="stat-value"><?= $m($closing) ?></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">Statement</div>
      <div style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">
        <?= count($rows) ?> entr<?= count($rows) === 1 ? 'y' : 'ies' ?>, oldest first, with the balance running down the page.
      </div></div>
  </div>
  <?php if (!$rows): ?>
    <div class="card-body"><div class="empty-state">
      <div class="empty-state-text">Nothing moved through this account in that period.</div>
    </div></div>
  <?php else: ?>
  <div class="table-wrapper table-sticky">
    <table class="table">
      <thead>
        <tr><th>Date</th><th>Entry</th><th>Details</th><th>Reference</th>
            <th class="num">In</th><th class="num">Out</th><th class="num">Balance</th></tr>
      </thead>
      <tbody>
        <tr style="background:var(--surface-1);">
          <td colspan="6" class="fw-600">Opening balance</td>
          <td class="num fw-600"><?= $m($opening) ?></td>
        </tr>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td style="white-space:nowrap;"><?= date('j M Y', strtotime($r['entry_date'])) ?></td>
          <td><span class="badge badge-muted"><?= $e(Accounts::SOURCES[$r['source']] ?? $r['source']) ?></span></td>
          <td><?= $e($r['detail']) ?></td>
          <td style="font-size:12px;color:var(--text-muted);"><?= $e($r['reference']) ?></td>
          <td class="num" style="color:var(--success,#10B981);"><?= (float)$r['money_in'] ? $m($r['money_in']) : '' ?></td>
          <td class="num" style="color:var(--danger,#EF4444);"><?= (float)$r['money_out'] ? $m($r['money_out']) : '' ?></td>
          <td class="num"><?= $m($r['balance']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:var(--surface-1);">
          <td colspan="4" class="fw-600">Closing balance</td>
          <td class="num fw-600" style="color:var(--success,#10B981);"><?= $m($moneyIn) ?></td>
          <td class="num fw-600" style="color:var(--danger,#EF4444);"><?= $m($moneyOut) ?></td>
          <td class="num fw-600" style="font-size:14px;"><?= $m($closing) ?></td>
        </tr>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require ROOT_DIR . '/app/Views/layouts/footer.php'; ?>
