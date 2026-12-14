<?php require ROOT_DIR . '/app/Views/layouts/header.php'; ?>
<?php
  $base = $cfg['url'] . '/school/finance';
  $e    = fn($v) => htmlspecialchars((string)$v);
  $m    = fn($n, $c) => Finance::money($n, $c);
  // Grouped by currency: a balance that mixed L$ and US$ would mean nothing.
  $byCur = [];
  foreach ($accounts as $a) { $byCur[$a['currency']][] = $a; }
  ksort($byCur);
?>
<div class="breadcrumb">
  <a href="<?= $base ?>/accounts">Accounts</a><span>/</span><span>Balance Sheet</span>
</div>

<div class="page-header">
  <div>
    <div class="page-header-title">Balance Sheet</div>
    <div class="page-header-sub">What the school holds, account by account, as at a date.</div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?= $base ?>/accounts/export?doc=balance-sheet&as_at=<?= urlencode($asAt) ?>" class="btn btn-outline">Excel</a>
    <a href="<?= $base ?>/accounts/print?doc=balance-sheet&as_at=<?= urlencode($asAt) ?>" target="_blank" class="btn btn-outline">Print / PDF</a>
  </div>
</div>

<form method="GET" action="<?= $base ?>/accounts/balance-sheet" class="card" style="margin-bottom:16px;">
  <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div class="form-group" style="margin:0;">
      <label class="form-label">As at</label>
      <input type="date" name="as_at" class="form-control" value="<?= $e($asAt) ?>">
    </div>
    <button class="btn btn-primary">Show</button>
    <div class="form-hint" style="margin:0 0 10px 6px;">
      Counts every entry dated on or before this day.
    </div>
  </div>
</form>

<?php if (!$accounts): ?>
  <div class="card"><div class="empty-state">
    <div class="empty-state-text">No accounts have been set up yet.</div>
    <a href="<?= $base ?>/accounts" class="btn btn-primary mt-16">Set up the accounts</a>
  </div></div>
<?php else: ?>

<div class="stat-grid">
  <?php foreach ($totals as $t): ?>
    <div class="stat-card">
      <div class="stat-label">Total held in <?= $e($t['currency']) ?></div>
      <div class="stat-value"><?= $m($t['balance'], $t['currency']) ?></div>
      <div class="stat-sub" style="font-size:11.5px;color:var(--text-muted);margin-top:4px;">
        opened at <?= $m($t['opening'], $t['currency']) ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php foreach ($byCur as $cur => $list): ?>
  <div class="card" style="margin-bottom:16px;">
    <div class="card-header">
      <div class="card-title">Accounts in <?= $e($cur) ?></div>
      <div class="fw-600" style="font-size:15px;">
        <?php $t = 0.0; foreach ($list as $a) { $t += $a['balance']; } echo $m($t, $cur); ?>
      </div>
    </div>
    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr><th>Account</th><th>Type</th><th>Details</th>
              <th class="num">Opening</th><th class="num">In</th><th class="num">Out</th><th class="num">Balance</th></tr>
        </thead>
        <tbody>
          <?php foreach ($list as $a): ?>
          <tr<?= (int)$a['is_active'] === 0 ? ' style="opacity:.55;"' : '' ?>>
            <td class="fw-600"><?= $e($a['name']) ?>
              <?php if ((int)$a['is_active'] === 0): ?><span class="badge badge-muted" style="margin-left:6px;">closed</span><?php endif; ?>
            </td>
            <td><?= $e($types[$a['account_type']] ?? $a['account_type']) ?></td>
            <td style="font-size:12px;color:var(--text-muted);">
              <?= $e(trim(($a['bank_name'] ?? '') . ' ' . ($a['account_number'] ? '· ' . $a['account_number'] : ''))) ?>
            </td>
            <td class="num"><?= $m($a['opening_balance'], $cur) ?></td>
            <td class="num" style="color:var(--success,#10B981);"><?= $m($a['money_in'], $cur) ?></td>
            <td class="num" style="color:var(--danger,#EF4444);"><?= $m($a['money_out'], $cur) ?></td>
            <td class="num fw-600"><?= $m($a['balance'], $cur) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:var(--surface-1);">
            <td colspan="6" class="fw-600">Total held in <?= $e($cur) ?></td>
            <td class="num fw-600" style="font-size:14px;">
              <?php $t = 0.0; foreach ($list as $a) { $t += $a['balance']; } echo $m($t, $cur); ?>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<?php if ($unassigned['entries'] > 0): ?>
  <div class="alert alert-warning">
    <strong>Not included above:</strong> <?= (int)$unassigned['entries'] ?> entries carry no account, so they
    belong to no balance here. They are still counted in the school&rsquo;s income and expenditure.
  </div>
<?php endif; ?>

<?php endif; ?>

<?php require ROOT_DIR . '/app/Views/layouts/footer.php'; ?>
