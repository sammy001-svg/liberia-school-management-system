<?php require ROOT_DIR . '/app/Views/layouts/header.php'; ?>
<?php
$base = $cfg['url'] . '/school/finance';
$def = $finSettings['default_currency'];
$reportHeading = 'Daily Receipts Summary — ' . date('l, F j, Y', strtotime($date));

// Totals are worked out once here and used by the tiles, the method
// breakdown and the table footers, so the three can never disagree.
$tot = []; $byMethod = [];
foreach ($fees as $p) {
    $c = $p['currency'] ?: $def;
    $tot[$c]['fees'] = ($tot[$c]['fees'] ?? 0) + $p['amount'];
    $byMethod[$c][$p['method']] = ($byMethod[$c][$p['method']] ?? 0) + $p['amount'];
}
foreach ($collections as $i) {
    $c = $i['currency'] ?: $def;
    $tot[$c]['col'] = ($tot[$c]['col'] ?? 0) + $i['amount'];
    $m = $i['method'] ?: 'cash';
    $byMethod[$c][$m] = ($byMethod[$c][$m] ?? 0) + $i['amount'];
}
$methodName = fn($k) => Finance::PAYMENT_METHODS[$k] ?? ucfirst((string)$k);
$isToday = $date === date('Y-m-d');
?>
<?php require __DIR__ . '/partials/print_head.php'; ?>
<div class="page-header no-print">
  <div>
    <div class="page-header-title">Daily Receipts Summary</div>
    <div class="page-header-sub">Everything received on one day — school fees and extra collections — for the cash-up at close of business.</div>
  </div>
  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
    <form method="GET" style="display:flex;gap:8px;align-items:center;">
      <input type="date" name="date" class="form-control" style="width:auto;"
             value="<?= htmlspecialchars($date) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()">
    </form>
    <button type="button" class="btn btn-primary" onclick="window.print()">🖨 Print</button>
  </div>
</div>

<div class="no-print" style="margin:-8px 0 20px;color:var(--text-muted);font-size:12.5px;">
  <?= $isToday ? 'Showing today — ' : 'Showing ' ?><strong style="color:var(--text-light);"><?= htmlspecialchars(date('l, j F Y', strtotime($date))) ?></strong>
  · <?= count($fees) ?> fee payment<?= count($fees) === 1 ? '' : 's' ?>, <?= count($collections) ?> collection<?= count($collections) === 1 ? '' : 's' ?>
</div>

<?php if (!$fees && !$collections): ?>
  <div class="card">
    <div class="empty-state">
      <div class="empty-state-icon">🧾</div>
      <div class="empty-state-text">
        Nothing was received on <?= htmlspecialchars(date('j F Y', strtotime($date))) ?>.<br>
        <span style="font-size:12.5px;">Pick another date above, or record a payment under Fees Payment.</span>
      </div>
      <a href="<?= $base ?>/fees-payment" class="btn btn-primary mt-16 no-print">Record a payment</a>
    </div>
  </div>
<?php else: ?>

<div class="stat-grid">
  <?php foreach ($tot as $c => $t):
        $fee = $t['fees'] ?? 0; $col = $t['col'] ?? 0; ?>
    <div class="stat-card" style="--card-color:var(--success);">
      <div class="stat-icon">💰</div>
      <div class="stat-value"><?= Finance::money($fee + $col, $c) ?></div>
      <div class="stat-label">Received in <?= htmlspecialchars($c) ?></div>
      <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--border);display:flex;justify-content:space-between;gap:10px;font-size:12px;">
        <span style="color:var(--text-muted);">School fees</span>
        <span class="num fw-600" style="color:var(--text-light);"><?= Finance::money($fee, $c) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;gap:10px;font-size:12px;margin-top:4px;">
        <span style="color:var(--text-muted);">Extra collections</span>
        <span class="num fw-600" style="color:var(--text-light);"><?= Finance::money($col, $c) ?></span>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($byMethod): ?>
<div class="card mb-16">
  <div class="card-header">
    <div class="card-title">How it was paid</div>
    <span class="badge badge-muted no-print">reconcile against the drawer and the bank</span>
  </div>
  <div class="card-body">
    <?php foreach ($byMethod as $c => $m): ?>
      <?php if (count($byMethod) > 1): ?>
        <div class="fw-700" style="font-size:12px;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;margin:4px 0 8px;"><?= htmlspecialchars($c) ?></div>
      <?php endif; ?>
      <div class="mini-stat-grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr));margin-bottom:12px;">
        <?php arsort($m); foreach ($m as $k => $v): ?>
          <div class="mini-stat">
            <div class="mini-stat-value"><?= Finance::money($v, $c) ?></div>
            <div class="mini-stat-label"><?= htmlspecialchars($methodName($k)) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="card mb-16">
  <div class="card-header">
    <div class="card-title">School Fees</div>
    <span class="badge badge-primary"><?= count($fees) ?></span>
  </div>
  <?php if (!$fees): ?>
    <div class="empty-state"><div class="empty-state-icon">📘</div><div class="empty-state-text">No fee payments on this day.</div></div>
  <?php else: ?>
  <div class="table-wrapper"><table>
    <thead><tr>
      <th>Receipt</th><th>Student</th><th>Class</th><th>Bill</th>
      <th>Method / Ref</th><th>Received By</th><th class="num">Amount</th><th class="no-print"></th>
    </tr></thead>
    <tbody>
      <?php foreach ($fees as $p): ?>
        <tr>
          <td class="text-muted">#<?= $p['id'] ?></td>
          <td>
            <div class="fw-600"><?= htmlspecialchars($p['student_name']) ?></div>
            <div style="font-size:11.5px;color:var(--text-muted);"><?= htmlspecialchars($p['admission_no']) ?></div>
          </td>
          <td><?= htmlspecialchars($p['class_name'] ?? '') ?></td>
          <td>
            <?= htmlspecialchars($p['label']) ?>
            <?php if ($p['is_arrears']): ?><span class="badge badge-warning" style="margin-left:4px;">arrears</span><?php endif; ?>
          </td>
          <td style="font-size:12.5px;">
            <?= htmlspecialchars($methodName($p['method'])) ?>
            <?php if ($p['reference']): ?><div style="color:var(--text-muted);font-size:11.5px;"><?= htmlspecialchars($p['reference']) ?></div><?php endif; ?>
          </td>
          <td style="font-size:12.5px;color:var(--text-muted);"><?= htmlspecialchars($p['received_by_name'] ?? '') ?></td>
          <td class="num fw-700"><?= Finance::money($p['amount'], $p['currency'] ?: $def) ?></td>
          <td class="no-print"><a href="<?= $base ?>/payments/<?= $p['id'] ?>/receipt" target="_blank" class="btn btn-sm btn-outline">Receipt</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <?php foreach ($tot as $c => $t): if (!($t['fees'] ?? 0)) { continue; } ?>
        <tr>
          <td colspan="6">Total fees received<?= count($tot) > 1 ? ' — ' . htmlspecialchars($c) : '' ?></td>
          <td class="num"><?= Finance::money($t['fees'], $c) ?></td>
          <td class="no-print"></td>
        </tr>
      <?php endforeach; ?>
    </tfoot>
  </table></div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Extra Collections</div>
    <span class="badge badge-primary"><?= count($collections) ?></span>
  </div>
  <?php if (!$collections): ?>
    <div class="empty-state"><div class="empty-state-icon">🧺</div><div class="empty-state-text">No extra collections on this day.</div></div>
  <?php else: ?>
  <div class="table-wrapper"><table>
    <thead><tr>
      <th>Receipt</th><th>Payer</th><th>Category</th>
      <th>Method / Ref</th><th>Received By</th><th class="num">Amount</th><th class="no-print"></th>
    </tr></thead>
    <tbody>
      <?php foreach ($collections as $i): ?>
        <tr>
          <td class="text-muted">#<?= $i['id'] ?></td>
          <td class="fw-600"><?= htmlspecialchars($i['source'] ?? '') ?></td>
          <td><?= htmlspecialchars($i['category']) ?></td>
          <td style="font-size:12.5px;">
            <?= htmlspecialchars($methodName($i['method'])) ?>
            <?php if ($i['reference']): ?><div style="color:var(--text-muted);font-size:11.5px;"><?= htmlspecialchars($i['reference']) ?></div><?php endif; ?>
          </td>
          <td style="font-size:12.5px;color:var(--text-muted);"><?= htmlspecialchars($i['received_by_name'] ?? '') ?></td>
          <td class="num fw-700"><?= Finance::money($i['amount'], $i['currency'] ?: $def) ?></td>
          <td class="no-print"><a href="<?= $base ?>/collections/<?= $i['id'] ?>/receipt" target="_blank" class="btn btn-sm btn-outline">Receipt</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <?php foreach ($tot as $c => $t): if (!($t['col'] ?? 0)) { continue; } ?>
        <tr>
          <td colspan="5">Total collections received<?= count($tot) > 1 ? ' — ' . htmlspecialchars($c) : '' ?></td>
          <td class="num"><?= Finance::money($t['col'], $c) ?></td>
          <td class="no-print"></td>
        </tr>
      <?php endforeach; ?>
    </tfoot>
  </table></div>
  <?php endif; ?>
</div>

<?php endif; ?>

<div class="print-only" style="margin-top:30px;display:none;">
  <div style="display:flex;justify-content:space-between;font-size:13px;">
    <span>Cashier: ______________________</span>
    <span>Checked by: ______________________</span>
  </div>
</div>
<?php require ROOT_DIR . '/app/Views/layouts/footer.php'; ?>
