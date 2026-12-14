<?php
/**
 * Which of the school's accounts this money went into, or came out of.
 *
 * Included by every form that records money, so the question is asked the same
 * way everywhere. Choosing nothing is allowed: a school that has not set its
 * accounts up yet must still be able to take a payment, and those entries show
 * on the Accounts screen as unassigned rather than being attributed to an
 * account nobody picked.
 *
 * Expects $accountOptions (id => label), which every finance screen is given.
 * $accountLabel and $accountHint may be set by the including form.
 */
$label = $accountLabel ?? 'Deposited into';
$hint  = $accountHint ?? '';
$base  = $cfg['url'] ?? '';
?>
<div class="form-group">
  <label class="form-label"><?= htmlspecialchars($label) ?></label>
  <?php if (empty($accountOptions)): ?>
    <select class="form-control" disabled><option>No accounts set up yet</option></select>
    <div class="form-hint">
      Add the school&rsquo;s bank accounts and cash box under
      <a href="<?= $base ?>/school/finance/accounts">Accounts</a>, and every entry can then say
      where the money went.
    </div>
  <?php else: ?>
    <select name="account_id" class="form-control">
      <option value="">— not recorded —</option>
      <?php foreach ($accountOptions as $accId => $accLabel): ?>
        <option value="<?= (int)$accId ?>"><?= htmlspecialchars((string)$accLabel) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if ($hint !== ''): ?><div class="form-hint"><?= htmlspecialchars($hint) ?></div><?php endif; ?>
  <?php endif; ?>
</div>
<?php $accountLabel = null; $accountHint = null; ?>
