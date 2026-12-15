<?php require ROOT_DIR . '/app/Views/layouts/header.php'; ?>
<?php
$base = $cfg['url'] . '/school/finance';
$reportHeading = 'Profit & Loss Statement — ' . $reportTitle;
$g = fn($k, $d = '') => htmlspecialchars((string)($_GET[$k] ?? $d));
$types = ['year' => 'Academic Year', 'range' => 'Date Range', 'compare' => 'Compare Periods', 'daily' => 'Daily Report', 'daily_class' => 'Daily by Class'];
?>
<?php require __DIR__ . '/partials/print_head.php'; ?>
<div class="page-header no-print">
  <div>
    <div class="page-header-title">Profit &amp; Loss Statement</div>
    <div class="page-header-sub">Revenue by account, against expenses by category. The installments behind each revenue account are set out in the notes below the statement. Cancelled and unapproved entries are excluded.</div>
  </div>
  <button type="button" class="btn btn-primary" onclick="window.print()">🖨 Print / PDF</button>
</div>

<form method="GET" class="card no-print" style="padding:14px 18px;margin-bottom:16px;">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div class="form-group" style="margin:0;"><label class="form-label">Report Type</label>
      <select name="type" id="plType" class="form-control"><?php foreach ($types as $k => $l): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="form-group pl-f" data-for="year" style="margin:0;"><label class="form-label">Academic Year</label>
      <select name="year" class="form-control"><?php foreach ($years as $y): ?><option value="<?= $y['id'] ?>" <?= ($_GET['year'] ?? ($y['is_current'] ? $y['id'] : '')) == $y['id'] ? 'selected' : '' ?>><?= htmlspecialchars($y['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group pl-f" data-for="range" style="margin:0;"><label class="form-label">From</label><input type="date" name="from" class="form-control" value="<?= $g('from', date('Y-m-01')) ?>"></div>
    <div class="form-group pl-f" data-for="range" style="margin:0;"><label class="form-label">To</label><input type="date" name="to" class="form-control" value="<?= $g('to', date('Y-m-d')) ?>"></div>
    <?php foreach ([1, 2] as $n): ?>
      <div class="form-group pl-f" data-for="compare" style="margin:0;"><label class="form-label">Period <?= $n ?> — year</label>
        <select name="year<?= $n ?>" class="form-control"><option value="">Or use dates →</option><?php foreach ($years as $y): ?><option value="<?= $y['id'] ?>" <?= ($_GET["year{$n}"] ?? '') == $y['id'] ? 'selected' : '' ?>><?= htmlspecialchars($y['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group pl-f" data-for="compare" style="margin:0;"><label class="form-label">From</label><input type="date" name="from<?= $n ?>" class="form-control" value="<?= $g("from{$n}") ?>"></div>
      <div class="form-group pl-f" data-for="compare" style="margin:0;"><label class="form-label">To</label><input type="date" name="to<?= $n ?>" class="form-control" value="<?= $g("to{$n}") ?>"></div>
    <?php endforeach; ?>
    <div class="form-group pl-f" data-for="daily daily_class" style="margin:0;"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= $g('date', date('Y-m-d')) ?>"></div>
    <div class="form-group pl-f" data-for="daily_class" style="margin:0;"><label class="form-label">Class</label>
      <select name="class" class="form-control"><option value="">Select Class</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= $classId == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-secondary">Generate Report</button>
  </div>
</form>

<?php if (!$columns): ?>
  <div class="alert alert-info">Choose the two periods to compare.</div>
<?php endif; ?>
<?php if ($type === 'daily_class'): ?>
  <div class="alert alert-info no-print">Daily by Class shows school-fee payments received from that class’s students on the day. Extra collections and expenses aren’t tied to a class, so they are left out.</div>
<?php endif; ?>

<?php foreach ($plCurrencies as $cur):
  $blank = ['fees' => [], 'feeNotes' => [], 'arrears' => 0, 'arrearsNotes' => [],
            'collections' => [], 'expenses' => [], 'income' => 0, 'expense' => 0];
  $cols = array_map(fn($d) => ($d[$cur] ?? []) + $blank, $columns);
  $feeRows = []; $colRows = []; $expRows = []; $hasArrears = false;
  // The installments behind each revenue account, merged across compare columns so
  // the notes line up with the statement no matter which period a bill appears in.
  $noteRows = [];
  foreach ($cols as $c) {
    $feeRows += array_fill_keys(array_keys($c['fees']), 1);
    $colRows += array_fill_keys(array_keys($c['collections']), 1);
    $expRows += array_fill_keys(array_keys($c['expenses']), 1);
    $hasArrears = $hasArrears || $c['arrears'] > 0;
    foreach ($c['feeNotes'] as $acc => $details) { $noteRows[$acc] = ($noteRows[$acc] ?? []) + array_fill_keys(array_keys($details), 1); }
  }
  ksort($feeRows); ksort($colRows); ksort($expRows); ksort($noteRows);
  foreach ($noteRows as &$d) { ksort($d); } unset($d);
  $cell = fn($v) => '<td class="num">' . Finance::money($v, $cur) . '</td>';
?>
<div class="card" style="margin-bottom:16px;">
  <div class="card-header"><div class="card-title"><?= htmlspecialchars($reportTitle) ?><?= count($plCurrencies) > 1 ? ' · ' . $cur : '' ?></div></div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Summary</th><?php foreach (array_keys($columns) as $h): ?><th class="num"><?= htmlspecialchars($h) ?> (<?= $cur ?>)</th><?php endforeach; ?></tr></thead>
      <tbody>
        <tr><td>Total Income</td><?php foreach ($cols as $c) echo $cell($c['income']); ?></tr>
        <tr><td>Total Expenses</td><?php foreach ($cols as $c) echo $cell($c['expense']); ?></tr>
        <tr style="font-weight:800;"><td>Net Profit (Loss)</td><?php foreach ($cols as $c): $n = $c['income'] - $c['expense']; ?><td class="num" style="color:<?= $n < 0 ? 'var(--danger)' : 'var(--success)' ?>;"><?= Finance::money($n, $cur) ?></td><?php endforeach; ?></tr>
      </tbody>
    </table>
  </div>
</div>

<div class="card" style="margin-bottom:16px;">
  <div class="card-header"><div class="card-title">Revenue</div></div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Description</th><?php foreach (array_keys($columns) as $h): ?><th class="num"><?= htmlspecialchars($h) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php if ($feeRows): ?><tr><td colspan="<?= count($columns) + 1 ?>" style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--text-muted);">School Fees — by revenue account</td></tr><?php endif; ?>
        <?php foreach (array_keys($feeRows) as $r): ?><tr><td><?= htmlspecialchars($r) ?></td><?php foreach ($cols as $c) echo $cell($c['fees'][$r] ?? 0); ?></tr><?php endforeach; ?>
        <?php if ($hasArrears): ?><tr><td>Arrears Collections</td><?php foreach ($cols as $c) echo $cell($c['arrears']); ?></tr><?php endif; ?>
        <?php if ($colRows): ?><tr><td colspan="<?= count($columns) + 1 ?>" style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--text-muted);">Extra Collections</td></tr><?php endif; ?>
        <?php foreach (array_keys($colRows) as $r): ?><tr><td><?= htmlspecialchars($r) ?></td><?php foreach ($cols as $c) echo $cell($c['collections'][$r] ?? 0); ?></tr><?php endforeach; ?>
        <?php if (!$feeRows && !$colRows && !$hasArrears): ?><tr><td colspan="<?= count($columns) + 1 ?>" style="color:var(--text-muted);">No income in this period.</td></tr><?php endif; ?>
      </tbody>
      <tfoot><tr style="font-weight:800;"><td>Total</td><?php foreach ($cols as $c) echo $cell($c['income']); ?></tr></tfoot>
    </table>
  </div>
</div>

<?php if ($type !== 'daily_class'): ?>
<div class="card" style="margin-bottom:16px;">
  <div class="card-header"><div class="card-title">Expenses</div></div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Description</th><?php foreach (array_keys($columns) as $h): ?><th class="num"><?= htmlspecialchars($h) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach (array_keys($expRows) as $r): ?><tr><td><?= htmlspecialchars($r) ?></td><?php foreach ($cols as $c) echo $cell($c['expenses'][$r] ?? 0); ?></tr><?php endforeach; ?>
        <?php if (!$expRows): ?><tr><td colspan="<?= count($columns) + 1 ?>" style="color:var(--text-muted);">No expenses in this period.</td></tr><?php endif; ?>
      </tbody>
      <tfoot><tr style="font-weight:800;"><td>Total</td><?php foreach ($cols as $c) echo $cell($c['expense']); ?></tr></tfoot>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
// ── Notes to the income statement ──
// Installments are a collection schedule, not kinds of income. They belong here,
// behind the revenue account each one was billed against, rather than on the face
// of the statement where they would read as separate sources of revenue.
$noteCount = 0;
if ($noteRows || $hasArrears): ?>
<div class="card" style="margin-bottom:16px;">
  <div class="card-header">
    <div class="card-title">Notes to the Income Statement</div>
    <span class="badge badge-muted no-print">detail behind the revenue figures above</span>
  </div>

  <?php if ($noteRows): $noteCount++; ?>
  <div class="card-body" style="padding-bottom:0;">
    <div class="fw-700" style="font-size:13px;">Note <?= $noteCount ?> — School fees by installment</div>
    <div style="font-size:12.5px;color:var(--text-muted);margin-top:2px;">
      How each revenue account above was billed and collected. The accounts total to the School Fees
      lines on the statement; the installments under each account total to that account.
    </div>
  </div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Revenue account / installment</th><?php foreach (array_keys($columns) as $h): ?><th class="num"><?= htmlspecialchars($h) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach ($noteRows as $acc => $details): ?>
          <tr style="background:var(--surface-1);">
            <td class="fw-700"><?= htmlspecialchars($acc) ?></td>
            <?php foreach ($cols as $c) echo '<td class="num fw-700">' . Finance::money($c['fees'][$acc] ?? 0, $cur) . '</td>'; ?>
          </tr>
          <?php // A bill charged in one go, named after the account itself, has no
                // schedule to explain — repeating the name under it says nothing.
                $only = count($details) === 1 && array_key_first($details) === $acc;
                if (!$only): foreach (array_keys($details) as $det): ?>
            <tr>
              <td style="padding-left:34px;color:var(--text-light);"><?= htmlspecialchars($det) ?></td>
              <?php foreach ($cols as $c) echo $cell($c['feeNotes'][$acc][$det] ?? 0); ?>
            </tr>
          <?php endforeach; endif; ?>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total school fees</td><?php foreach ($cols as $c) echo '<td class="num">' . Finance::money(array_sum($c['fees']), $cur) . '</td>'; ?></tr></tfoot>
    </table>
  </div>
  <?php endif; ?>

  <?php if ($hasArrears):
    $arrRows = [];
    foreach ($cols as $c) { foreach ($c['arrearsNotes'] as $acc => $d) { $arrRows[$acc] = ($arrRows[$acc] ?? []) + array_fill_keys(array_keys($d), 1); } }
    ksort($arrRows); $noteCount++; ?>
  <div class="card-body" style="padding-bottom:0;<?= $noteRows ? 'border-top:1px solid var(--border);padding-top:16px;' : '' ?>">
    <div class="fw-700" style="font-size:13px;">Note <?= $noteCount ?> — Arrears collected</div>
    <div style="font-size:12.5px;color:var(--text-muted);margin-top:2px;">
      Money received in this period against bills raised in an earlier one. Shown as one line on the
      statement because it is not this period's billing.
    </div>
  </div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Revenue account / installment</th><?php foreach (array_keys($columns) as $h): ?><th class="num"><?= htmlspecialchars($h) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach ($arrRows as $acc => $details): ?>
          <tr style="background:var(--surface-1);"><td class="fw-700" colspan="<?= count($columns) + 1 ?>"><?= htmlspecialchars($acc) ?></td></tr>
          <?php foreach (array_keys($details) as $det): ?>
            <tr>
              <td style="padding-left:34px;color:var(--text-light);"><?= htmlspecialchars($det) ?></td>
              <?php foreach ($cols as $c) echo $cell($c['arrearsNotes'][$acc][$det] ?? 0); ?>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if (!$arrRows): ?><tr><td colspan="<?= count($columns) + 1 ?>" class="text-center text-muted" style="padding:18px;">No itemised detail for these arrears.</td></tr><?php endif; ?>
      </tbody>
      <tfoot><tr><td>Total arrears collected</td><?php foreach ($cols as $c) echo '<td class="num">' . Finance::money($c['arrears'], $cur) . '</td>'; ?></tr></tfoot>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php endforeach; ?>

<script>
(function () {
  const t = document.getElementById('plType');
  const sync = () => document.querySelectorAll('.pl-f').forEach(el => { el.style.display = el.dataset.for.split(' ').includes(t.value) ? '' : 'none'; });
  t.addEventListener('change', sync); sync();
})();
</script>
<?php require ROOT_DIR . '/app/Views/layouts/footer.php'; ?>
