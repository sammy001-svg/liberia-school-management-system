<?php require ROOT_DIR . '/app/Views/layouts/header.php'; ?>
<?php
  $base = $cfg['url'] . '/school/finance';
  $e    = fn($v) => htmlspecialchars((string)$v);
  $m    = fn($n, $c) => Finance::money($n, $c);
  $f    = $filters;
  $qs   = http_build_query(array_filter([
            'account_id' => $f['account_id'] ?: null, 'kind' => $f['kind'] ?: null,
            'from' => $f['from'] ?: null, 'to' => $f['to'] ?: null]));
  $sumIn = 0.0; $sumOut = 0.0;
  foreach ($rows as $r) { $sumIn += (float)$r['money_in']; $sumOut += (float)$r['money_out']; }
?>
<div class="breadcrumb">
  <a href="<?= $base ?>/accounts">Accounts</a><span>/</span><span>Transaction History</span>
</div>

<div class="page-header">
  <div>
    <div class="page-header-title">Transaction History</div>
    <div class="page-header-sub">
      Every movement in or out of the school&rsquo;s accounts. A transfer shows twice &mdash; once leaving
      one account, once arriving in the other &mdash; which is what makes each account add up on its own.
    </div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?= $base ?>/accounts/export?doc=transactions&<?= $qs ?>" class="btn btn-outline">Excel</a>
    <a href="<?= $base ?>/accounts/print?doc=transactions&<?= $qs ?>" target="_blank" class="btn btn-outline">Print / PDF</a>
  </div>
</div>

<form method="GET" action="<?= $base ?>/accounts/transactions" class="card" style="margin-bottom:16px;">
  <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div class="form-group" style="margin:0;min-width:190px;">
      <label class="form-label">Account</label>
      <select name="account_id" class="form-control">
        <option value="">All accounts</option>
        <?php foreach ($accounts as $a): ?>
          <option value="<?= (int)$a['id'] ?>" <?= $f['account_id'] === (int)$a['id'] ? 'selected' : '' ?>>
            <?= $e($a['name']) ?> (<?= $e($a['currency']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;min-width:170px;">
      <label class="form-label">Kind of entry</label>
      <select name="kind" class="form-control">
        <option value="">Everything</option>
        <?php foreach ($sources as $k => $label): ?>
          <option value="<?= $e($k) ?>" <?= $f['kind'] === $k ? 'selected' : '' ?>><?= $e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;">
      <label class="form-label">From</label>
      <input type="date" name="from" class="form-control" value="<?= $e($f['from']) ?>">
    </div>
    <div class="form-group" style="margin:0;">
      <label class="form-label">To</label>
      <input type="date" name="to" class="form-control" value="<?= $e($f['to']) ?>">
    </div>
    <button class="btn btn-primary">Filter</button>
    <a href="<?= $base ?>/accounts/transactions?from=&to=" class="btn btn-outline">Clear</a>
  </div>
</form>

<div class="card">
  <div class="card-header">
    <div><div class="card-title"><?= number_format($total) ?> entr<?= $total === 1 ? 'y' : 'ies' ?></div>
      <div style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">
        Showing <?= count($rows) ?> on this page<?= $pages > 1 ? ' · page ' . $page . ' of ' . $pages : '' ?>.
      </div></div>
  </div>
  <?php if (!$rows): ?>
    <div class="card-body"><div class="empty-state">
      <div class="empty-state-icon">&#128203;</div>
      <div class="empty-state-text">Nothing matches those filters.</div>
    </div></div>
  <?php else: ?>
  <div class="table-wrapper table-sticky">
    <table class="table">
      <thead>
        <tr><th>Date</th><th>Account</th><th>Entry</th><th>Details</th><th>Reference</th>
            <th class="num">In</th><th class="num">Out</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td style="white-space:nowrap;"><?= date('j M Y', strtotime($r['entry_date'])) ?></td>
          <td><?= $e($r['account_name']) ?></td>
          <td><span class="badge badge-muted"><?= $e($sources[$r['source']] ?? $r['source']) ?></span></td>
          <td><?= $e($r['detail']) ?></td>
          <td style="font-size:12px;color:var(--text-muted);"><?= $e($r['reference']) ?></td>
          <td class="num" style="color:var(--success,#10B981);"><?= (float)$r['money_in'] ? $m($r['money_in'], $r['currency']) : '' ?></td>
          <td class="num" style="color:var(--danger,#EF4444);"><?= (float)$r['money_out'] ? $m($r['money_out'], $r['currency']) : '' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr style="background:var(--surface-1);">
          <td colspan="5" class="fw-600">This page</td>
          <td class="num fw-600" style="color:var(--success,#10B981);"><?= number_format($sumIn, 2) ?></td>
          <td class="num fw-600" style="color:var(--danger,#EF4444);"><?= number_format($sumOut, 2) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php if ($pages > 1): ?>
    <div class="card-body" style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <a href="<?= $base ?>/accounts/transactions?<?= $qs ?>&page=<?= $p ?>"
           class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <?php endif; ?>
  <?php if ($rows): ?>
    <div class="card-body" style="padding-top:0;">
      <div class="form-hint">
        Totals add up the figures on this page only, and each currency is shown as it was recorded &mdash;
        amounts in different currencies are never added together.
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require ROOT_DIR . '/app/Views/layouts/footer.php'; ?>
