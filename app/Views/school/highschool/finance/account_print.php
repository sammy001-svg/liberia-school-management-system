<?php
/**
 * The three account documents laid out for paper: a statement, the transaction
 * history, or the balance sheet. Self-contained styling, like the other print
 * views, so the app's theming can never leak into something that leaves the
 * school on letterhead.
 */
$cfg       = require ROOT_DIR . '/config/app.php';
$primary   = $tenant['primary_color'] ?? '#10B981';
$school    = $tenant['name'] ?? ($cfg['name'] ?? 'School');
$logo      = Controller::logoUrl($tenant['logo'] ?? null);
$issued    = date('j M Y');
$e         = fn($v) => htmlspecialchars((string)$v);
$m         = fn($n, $c) => Finance::money($n, $c);

$heading = ['statement' => 'Account Statement', 'transactions' => 'Transaction History'][$doc] ?? 'Balance Sheet';
$period  = $doc === 'balance-sheet' ? 'As at ' . date('j M Y', strtotime($asAt ?? date('Y-m-d'))) : ucfirst($rangeLabel);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= $e($heading) ?> — <?= $e($school) ?></title>
<style>
  * { box-sizing:border-box; }
  body { margin:0; padding:24px; background:#eef1f5; color:#1f2937;
         font-family:"Segoe UI",system-ui,-apple-system,sans-serif; }
  .toolbar { max-width:8.27in; margin:0 auto 14px; display:flex; gap:10px; justify-content:flex-end; }
  .toolbar button, .toolbar a { font:inherit; font-size:13px; padding:8px 16px; border-radius:8px;
         border:1px solid #cbd5e1; background:#fff; color:#1f2937; cursor:pointer; text-decoration:none; }
  .toolbar button.primary { background:<?= $e($primary) ?>; border-color:<?= $e($primary) ?>; color:#fff; }

  .sheet { max-width:8.27in; margin:0 auto; background:#fff; padding:0.5in 0.55in;
           box-shadow:0 2px 18px rgba(15,23,42,.12); min-height:11in; }

  .letterhead { display:flex; gap:16px; align-items:center; border-bottom:2px solid <?= $e($primary) ?>;
                padding-bottom:14px; margin-bottom:6px; }
  .letterhead img { height:62px; width:auto; }
  .letterhead .who { flex:1; }
  .letterhead .name { font-size:20px; font-weight:800; letter-spacing:-.01em; }
  .letterhead .addr { font-size:11px; color:#6b7280; margin-top:3px; line-height:1.5; }

  .doctitle { display:flex; justify-content:space-between; align-items:flex-end; margin:16px 0 14px; }
  .doctitle h1 { margin:0; font-size:17px; letter-spacing:.02em; text-transform:uppercase; }
  .doctitle .period { font-size:11.5px; color:#6b7280; }

  .infobar { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin-bottom:18px; }
  .infobar div { border:1px solid #e5e7eb; border-radius:8px; padding:9px 11px; }
  .infobar .lbl { font-size:8.5px; text-transform:uppercase; letter-spacing:.05em; color:#9ca3af; font-weight:700; }
  .infobar .val { font-size:13px; font-weight:700; margin-top:3px; }

  table.grid { width:100%; border-collapse:collapse; margin-bottom:14px; }
  table.grid th { background:<?= $e($primary) ?>; color:#fff; font-size:9.5px; text-transform:uppercase;
                  letter-spacing:.04em; padding:7px 9px; text-align:left; }
  table.grid td { font-size:11.5px; padding:6px 9px; border-bottom:1px solid #eceff4; }
  table.grid tr:nth-child(even) td { background:#fafbfc; }
  table.grid td.num, table.grid th.num { text-align:right; white-space:nowrap; }
  table.grid tfoot td { font-weight:800; background:#f3f6fa; border-top:2px solid #d8dee7; font-size:12px; }
  .in  { color:#047857; }
  .out { color:#b91c1c; }
  .sect { font-size:12px; font-weight:800; margin:16px 0 7px; text-transform:uppercase; letter-spacing:.04em; color:#374151; }

  .note { border:1px dashed #d1d5db; border-radius:8px; padding:10px 12px; font-size:10px; color:#4b5563; margin-top:10px; }
  .signatures { display:grid; grid-template-columns:repeat(2,1fr); gap:40px; margin-top:34px; }
  .signatures div { text-align:center; font-size:10.5px; color:#374151; }
  .signatures .line { border-top:1px solid #9ca3af; margin-bottom:5px; padding-top:28px; }
  .doc-footer { margin-top:22px; padding-top:9px; border-top:1px solid #e5e7eb; font-size:9px;
                color:#9ca3af; text-align:center; }
  .empty { text-align:center; padding:36px 20px; color:#9ca3af; font-size:12px; }

  @media print {
    /* Without this the browser drops the header fill and the figures print grey. */
    * { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    body { background:#fff; padding:0; }
    .toolbar { display:none; }
    .sheet { box-shadow:none; max-width:none; min-height:auto; padding:0.4in 0.45in; }
    table.grid { page-break-inside:auto; }
    table.grid tr { page-break-inside:avoid; }
    thead { display:table-header-group; }
    @page { size:A4; margin:0; }
  }
</style>
</head>
<body>

<div class="toolbar">
  <a href="<?= $cfg['url'] ?>/school/finance/accounts">&larr; Back</a>
  <button type="button" class="primary" onclick="window.print()">Print / Save as PDF</button>
</div>

<div class="sheet">
  <div class="letterhead">
    <?php if ($logo): ?><img src="<?= $e($logo) ?>" alt=""><?php endif; ?>
    <div class="who">
      <div class="name"><?= $e($school) ?></div>
      <div class="addr">
        <?= $e(trim((string)($tenant['address'] ?? ''))) ?>
        <?php if (!empty($tenant['phone'])): ?><br><?= $e($tenant['phone']) ?><?php endif; ?>
        <?php if (!empty($tenant['email'])): ?> · <?= $e($tenant['email']) ?><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="doctitle">
    <h1><?= $e($heading) ?></h1>
    <div class="period"><?= $e($period) ?></div>
  </div>

  <?php if ($doc === 'statement'): $cur = $account['currency']; ?>
    <div class="infobar">
      <div><div class="lbl">Account</div><div class="val"><?= $e($account['name']) ?></div></div>
      <div><div class="lbl">Opening</div><div class="val"><?= $m($opening, $cur) ?></div></div>
      <div><div class="lbl">In / Out</div><div class="val" style="font-size:11.5px;">
        <span class="in"><?= $m($moneyIn, $cur) ?></span> / <span class="out"><?= $m($moneyOut, $cur) ?></span></div></div>
      <div><div class="lbl">Closing</div><div class="val"><?= $m($closing, $cur) ?></div></div>
    </div>
    <?php if (!$rows): ?>
      <div class="empty">Nothing moved through this account in this period.</div>
    <?php else: ?>
    <table class="grid">
      <thead><tr><th>Date</th><th>Entry</th><th>Details</th><th>Reference</th>
                 <th class="num">In</th><th class="num">Out</th><th class="num">Balance</th></tr></thead>
      <tbody>
        <tr><td colspan="6"><strong>Opening balance</strong></td><td class="num"><strong><?= $m($opening, $cur) ?></strong></td></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= date('j M Y', strtotime($r['entry_date'])) ?></td>
          <td><?= $e($sources[$r['source']] ?? $r['source']) ?></td>
          <td><?= $e($r['detail']) ?></td>
          <td><?= $e($r['reference']) ?></td>
          <td class="num in"><?= (float)$r['money_in'] ? $m($r['money_in'], $cur) : '' ?></td>
          <td class="num out"><?= (float)$r['money_out'] ? $m($r['money_out'], $cur) : '' ?></td>
          <td class="num"><?= $m($r['balance'], $cur) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr>
        <td colspan="4">Closing balance</td>
        <td class="num in"><?= $m($moneyIn, $cur) ?></td>
        <td class="num out"><?= $m($moneyOut, $cur) ?></td>
        <td class="num"><?= $m($closing, $cur) ?></td>
      </tr></tfoot>
    </table>
    <?php endif; ?>

  <?php elseif ($doc === 'transactions'): ?>
    <?php if (!$rows): ?>
      <div class="empty">No entries in this period.</div>
    <?php else: $in = 0.0; $out = 0.0; ?>
    <table class="grid">
      <thead><tr><th>Date</th><th>Account</th><th>Entry</th><th>Details</th><th>Reference</th>
                 <th class="num">In</th><th class="num">Out</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): $in += (float)$r['money_in']; $out += (float)$r['money_out']; ?>
        <tr>
          <td><?= date('j M Y', strtotime($r['entry_date'])) ?></td>
          <td><?= $e($r['account_name']) ?></td>
          <td><?= $e($sources[$r['source']] ?? $r['source']) ?></td>
          <td><?= $e($r['detail']) ?></td>
          <td><?= $e($r['reference']) ?></td>
          <td class="num in"><?= (float)$r['money_in'] ? $m($r['money_in'], $r['currency']) : '' ?></td>
          <td class="num out"><?= (float)$r['money_out'] ? $m($r['money_out'], $r['currency']) : '' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr>
        <td colspan="5"><?= count($rows) ?> entries</td>
        <td class="num in"><?= number_format($in, 2) ?></td>
        <td class="num out"><?= number_format($out, 2) ?></td>
      </tr></tfoot>
    </table>
    <div class="note">
      Totals are the sum of the figures as recorded. Where the school holds more than one currency,
      amounts in different currencies are listed as they were taken and are never added together.
    </div>
    <?php endif; ?>

  <?php else: /* balance sheet */
    $byCur = [];
    foreach ($accounts as $a) { $byCur[$a['currency']][] = $a; }
    ksort($byCur);
  ?>
    <?php if (!$accounts): ?>
      <div class="empty">No accounts have been set up.</div>
    <?php else: ?>
      <?php foreach ($byCur as $cur => $list): $t = 0.0; ?>
      <div class="sect">Accounts in <?= $e($cur) ?></div>
      <table class="grid">
        <thead><tr><th>Account</th><th>Type</th><th>Details</th>
                   <th class="num">Opening</th><th class="num">In</th><th class="num">Out</th><th class="num">Balance</th></tr></thead>
        <tbody>
          <?php foreach ($list as $a): $t += $a['balance']; ?>
          <tr>
            <td><strong><?= $e($a['name']) ?></strong><?= (int)$a['is_active'] === 0 ? ' (closed)' : '' ?></td>
            <td><?= $e($types[$a['account_type']] ?? $a['account_type']) ?></td>
            <td><?= $e(trim(($a['bank_name'] ?? '') . ' ' . ($a['account_number'] ? '· ' . $a['account_number'] : ''))) ?></td>
            <td class="num"><?= $m($a['opening_balance'], $cur) ?></td>
            <td class="num in"><?= $m($a['money_in'], $cur) ?></td>
            <td class="num out"><?= $m($a['money_out'], $cur) ?></td>
            <td class="num"><?= $m($a['balance'], $cur) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="6">Total held in <?= $e($cur) ?></td><td class="num"><?= $m($t, $cur) ?></td></tr></tfoot>
      </table>
      <?php endforeach; ?>
      <?php if (($unassigned['entries'] ?? 0) > 0): ?>
        <div class="note">
          <strong>Not included above:</strong> <?= (int)$unassigned['entries'] ?> entries carry no account and so
          belong to no balance here. They remain part of the school&rsquo;s income and expenditure.
        </div>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <div class="note">
    Every balance on this document is worked out from the entries behind it &mdash; fees received, other
    collections, expenses paid and transfers between the school&rsquo;s own accounts. Cancelled entries,
    and any still waiting for approval, are not counted.
  </div>

  <div class="signatures">
    <div><div class="line"></div>Prepared by</div>
    <div><div class="line"></div>Approved by</div>
  </div>

  <div class="doc-footer">
    <?= $e($school) ?> · <?= $e($heading) ?> · issued <?= $e($issued) ?>
  </div>
</div>

</body>
</html>
