<?php
/**
 * The school's own accounts: where its money actually sits, what is in each one,
 * and every movement in or out.
 *
 * A balance here is never stored. It is always re-derived from the entries that
 * make it up — fees received, other collections, expenses paid, and transfers
 * between the school's own accounts — so a balance and the history behind it can
 * never disagree. A stored running total is one failed write away from lying,
 * and a figure the bursar cannot reconcile is worse than no figure at all.
 *
 * Cancelled and not-yet-approved entries are left out of every total. Entries
 * recorded before the school set its accounts up carry no account and show as
 * unassigned rather than being quietly attributed to one.
 */
class Accounts {

    public const TYPES = [
        'bank'         => 'Bank account',
        'cash'         => 'Cash / petty cash',
        'mobile_money' => 'Mobile money',
        'other'        => 'Other',
    ];

    /** What each kind of entry is called on a statement. */
    public const SOURCES = [
        'payment'  => 'School fees',
        'income'   => 'Other collection',
        'expense'  => 'Expense',
        'transfer' => 'Transfer',
    ];

    public static function types(): array { return self::TYPES; }

    /** Every account, newest settings first; inactive ones last. */
    public static function all(Database $db, int $tid, bool $activeOnly = false): array {
        return $db->fetchAll(
            "SELECT * FROM finance_accounts WHERE tenant_id=?" . ($activeOnly ? " AND is_active=1" : '')
            . " ORDER BY is_active DESC, sort_order, name", [$tid]);
    }

    public static function find(Database $db, int $tid, int $id): ?array {
        return $db->fetchOne("SELECT * FROM finance_accounts WHERE id=? AND tenant_id=?", [$id, $tid]) ?: null;
    }

    /**
     * Each account with its balance and the four figures behind it.
     *
     * `upto` limits the balance to entries on or before that date, which is what a
     * balance sheet "as at" a date means.
     */
    public static function balances(Database $db, int $tid, ?string $upto = null): array {
        $accounts = self::all($db, $tid);
        if (!$accounts) { return []; }

        $byId = [];
        foreach ($accounts as $a) {
            $byId[(int)$a['id']] = $a + [
                'received' => 0.0, 'collected' => 0.0, 'spent' => 0.0,
                'transferred_in' => 0.0, 'transferred_out' => 0.0, 'balance' => 0.0,
                'entries' => 0,
            ];
        }

        // One shape for all five sums: group by account, optionally stopping at a date.
        $sum = function (string $table, string $accCol, string $dateCol) use ($db, $tid, $upto) {
            $params = [$tid];
            $where  = "tenant_id=? AND status='active'";
            if ($accCol !== 'account_id') { $where .= " AND {$accCol} IS NOT NULL"; }
            else                          { $where .= " AND account_id IS NOT NULL"; }
            if ($upto !== null) { $where .= " AND {$dateCol} <= ?"; $params[] = $upto; }
            $out = [];
            foreach ($db->fetchAll(
                "SELECT {$accCol} AS account_id, SUM(amount) AS total, COUNT(*) AS n
                 FROM {$table} WHERE {$where} GROUP BY {$accCol}", $params) as $r) {
                $out[(int)$r['account_id']] = ['total' => (float)$r['total'], 'n' => (int)$r['n']];
            }
            return $out;
        };

        $fee  = $sum('payments',          'account_id',      'payment_date');
        $inc  = $sum('incomes',           'account_id',      'income_date');
        $exp  = $sum('expenses',          'account_id',      'expense_date');
        $tIn  = $sum('account_transfers', 'to_account_id',   'transfer_date');
        $tOut = $sum('account_transfers', 'from_account_id', 'transfer_date');

        foreach ($byId as $id => &$a) {
            $a['received']        = $fee[$id]['total']  ?? 0.0;
            $a['collected']       = $inc[$id]['total']  ?? 0.0;
            $a['spent']           = $exp[$id]['total']  ?? 0.0;
            $a['transferred_in']  = $tIn[$id]['total']  ?? 0.0;
            $a['transferred_out'] = $tOut[$id]['total'] ?? 0.0;
            $a['entries'] = ($fee[$id]['n'] ?? 0) + ($inc[$id]['n'] ?? 0) + ($exp[$id]['n'] ?? 0)
                          + ($tIn[$id]['n'] ?? 0) + ($tOut[$id]['n'] ?? 0);
            $a['money_in']  = $a['received'] + $a['collected'] + $a['transferred_in'];
            $a['money_out'] = $a['spent'] + $a['transferred_out'];
            $a['balance']   = (float)$a['opening_balance'] + $a['money_in'] - $a['money_out'];
        }
        unset($a);
        return array_values($byId);
    }

    /** Balances added up per currency — the only total that means anything across accounts. */
    public static function totals(array $balances): array {
        $out = [];
        foreach ($balances as $a) {
            $c = $a['currency'];
            $out[$c] = $out[$c] ?? ['currency' => $c, 'balance' => 0.0, 'money_in' => 0.0,
                                    'money_out' => 0.0, 'opening' => 0.0, 'accounts' => 0];
            $out[$c]['balance']   += $a['balance'];
            $out[$c]['money_in']  += $a['money_in'];
            $out[$c]['money_out'] += $a['money_out'];
            $out[$c]['opening']   += (float)$a['opening_balance'];
            $out[$c]['accounts']  += 1;
        }
        ksort($out);
        return array_values($out);
    }

    /** Money the school holds that is not yet attributed to any account. */
    public static function unassigned(Database $db, int $tid): array {
        $q = fn(string $sql) => (float)($db->fetchOne($sql, [$tid])['total'] ?? 0);
        $in  = $q("SELECT COALESCE(SUM(amount),0) total FROM payments WHERE tenant_id=? AND status='active' AND account_id IS NULL")
             + $q("SELECT COALESCE(SUM(amount),0) total FROM incomes  WHERE tenant_id=? AND status='active' AND account_id IS NULL");
        $out = $q("SELECT COALESCE(SUM(amount),0) total FROM expenses WHERE tenant_id=? AND status='active' AND account_id IS NULL");
        $n   = (int)($db->fetchOne(
            "SELECT (SELECT COUNT(*) FROM payments WHERE tenant_id=? AND status='active' AND account_id IS NULL)
                  + (SELECT COUNT(*) FROM incomes  WHERE tenant_id=? AND status='active' AND account_id IS NULL)
                  + (SELECT COUNT(*) FROM expenses WHERE tenant_id=? AND status='active' AND account_id IS NULL) AS n",
            [$tid, $tid, $tid])['n'] ?? 0);
        return ['money_in' => $in, 'money_out' => $out, 'net' => $in - $out, 'entries' => $n];
    }

    /**
     * Every movement in or out, newest first, as one list.
     *
     * A transfer appears twice — once leaving an account, once arriving in the
     * other — which is what makes each account's own column add up on its own.
     */
    public static function ledger(Database $db, int $tid, array $f = []): array {
        [$sql, $params] = self::ledgerQuery($tid, $f);
        $limit  = max(1, min(5000, (int)($f['limit'] ?? 200)));
        $offset = max(0, (int)($f['offset'] ?? 0));
        return $db->fetchAll($sql . " ORDER BY entry_date DESC, id DESC LIMIT {$limit} OFFSET {$offset}", $params);
    }

    public static function ledgerCount(Database $db, int $tid, array $f = []): int {
        [$sql, $params] = self::ledgerQuery($tid, $f);
        return (int)($db->fetchOne("SELECT COUNT(*) n FROM ({$sql}) x", $params)['n'] ?? 0);
    }

    /** The four sources as one UNION, filtered. Returns [sql, params]. */
    private static function ledgerQuery(int $tid, array $f): array {
        $acc  = (int)($f['account_id'] ?? 0);
        $from = $f['from'] ?? '';
        $to   = $f['to'] ?? '';
        $kind = (string)($f['kind'] ?? '');
        $p    = [];

        // $t is the alias the table carries in that fragment, so a part that needs
        // a join still filters on its own columns.
        $part = function (string $select, string $dateCol, string $accCol, string $t = '') use (&$p, $tid, $acc, $from, $to) {
            $q = $t === '' ? '' : $t . '.';
            $w = "{$q}tenant_id = ?"; $p[] = $tid;
            $w .= " AND {$q}status='active'";
            if ($acc) { $w .= " AND {$accCol} = ?"; $p[] = $acc; }
            else      { $w .= " AND {$accCol} IS NOT NULL"; }
            if ($from !== '') { $w .= " AND {$dateCol} >= ?"; $p[] = $from; }
            if ($to   !== '') { $w .= " AND {$dateCol} <= ?"; $p[] = $to; }
            return $select . " WHERE " . $w;
        };

        $parts = [];
        if ($kind === '' || $kind === 'payment') {
            // A fee payment means nothing on a statement without the child's name on it.
            $parts[] = $part(
                "SELECT CONCAT('payment-', p.id) AS id, 'payment' AS source, p.payment_date AS entry_date,
                        p.account_id, p.amount AS money_in, 0 AS money_out, p.currency, p.reference,
                        NULLIF(CONCAT_WS(' — ', COALESCE(u.name, 'School fees'), NULLIF(p.notes,'')), '') AS detail,
                        p.method, p.id AS source_id
                 FROM payments p
                 LEFT JOIN invoices i ON i.id = p.invoice_id
                 LEFT JOIN students s ON s.id = i.student_id
                 LEFT JOIN users    u ON u.id = s.user_id",
                'p.payment_date', 'p.account_id', 'p');
        }
        if ($kind === '' || $kind === 'income') {
            $parts[] = $part(
                "SELECT CONCAT('income-', id) AS id, 'income' AS source, income_date AS entry_date,
                        account_id, amount AS money_in, 0 AS money_out, currency, reference,
                        CONCAT_WS(' — ', category, description) AS detail, method, id AS source_id
                 FROM incomes", 'income_date', 'account_id');
        }
        if ($kind === '' || $kind === 'expense') {
            $parts[] = $part(
                "SELECT CONCAT('expense-', id) AS id, 'expense' AS source, expense_date AS entry_date,
                        account_id, 0 AS money_in, amount AS money_out, currency, reference,
                        CONCAT_WS(' — ', category, COALESCE(payee,''), COALESCE(description,'')) AS detail, method, id AS source_id
                 FROM expenses", 'expense_date', 'account_id');
        }
        if ($kind === '' || $kind === 'transfer') {
            $parts[] = $part(
                "SELECT CONCAT('transfer-out-', id) AS id, 'transfer' AS source, transfer_date AS entry_date,
                        from_account_id AS account_id, 0 AS money_in, amount AS money_out, currency, reference,
                        CONCAT('Transferred out', COALESCE(CONCAT(' — ', notes), '')) AS detail, 'transfer' AS method, id AS source_id
                 FROM account_transfers", 'transfer_date', 'from_account_id');
            $parts[] = $part(
                "SELECT CONCAT('transfer-in-', id) AS id, 'transfer' AS source, transfer_date AS entry_date,
                        to_account_id AS account_id, amount AS money_in, 0 AS money_out, currency, reference,
                        CONCAT('Transferred in', COALESCE(CONCAT(' — ', notes), '')) AS detail, 'transfer' AS method, id AS source_id
                 FROM account_transfers", 'transfer_date', 'to_account_id');
        }
        if (!$parts) { $parts[] = "SELECT NULL id, NULL source, NULL entry_date, NULL account_id,
            0 money_in, 0 money_out, NULL currency, NULL reference, NULL detail, NULL method, NULL source_id
            FROM DUAL WHERE 1=0"; }

        return ['(' . implode(') UNION ALL (', $parts) . ')', $p];
    }

    /**
     * Move money between two of the school's accounts.
     *
     * Both sides must be the school's own and hold the same currency — a transfer
     * across currencies is an exchange, which needs a rate and is a different
     * thing entirely. Returns the new transfer's id, or an error string.
     */
    public static function transfer(Database $db, int $tid, array $in): array {
        $from = self::find($db, $tid, (int)($in['from_account_id'] ?? 0));
        $to   = self::find($db, $tid, (int)($in['to_account_id'] ?? 0));
        $amt  = round((float)($in['amount'] ?? 0), 2);
        $date = (string)($in['transfer_date'] ?? '');

        if (!$from || !$to)                 { return [null, 'Choose the account the money leaves and the one it goes to.']; }
        if ($from['id'] === $to['id'])      { return [null, 'A transfer needs two different accounts.']; }
        if ($amt <= 0)                      { return [null, 'Enter how much is being moved.']; }
        if ($from['currency'] !== $to['currency']) {
            return [null, sprintf('%s holds %s and %s holds %s. Money can only be moved between accounts in the same currency.',
                $from['name'], $from['currency'], $to['name'], $to['currency'])];
        }
        if ($date === '' || !strtotime($date)) { return [null, 'Give the date the money was moved.']; }

        $id = (int)$db->insert(
            "INSERT INTO account_transfers (tenant_id,from_account_id,to_account_id,amount,currency,transfer_date,reference,notes,recorded_by)
             VALUES (?,?,?,?,?,?,?,?,?)",
            [$tid, $from['id'], $to['id'], $amt, $from['currency'], date('Y-m-d', strtotime($date)),
             mb_substr(trim((string)($in['reference'] ?? '')), 0, 60) ?: null,
             mb_substr(trim((string)($in['notes'] ?? '')), 0, 255) ?: null,
             $_SESSION['user_id'] ?? null]);
        return [$id, null];
    }

    /** Accounts as id => label, for a picker. */
    public static function options(Database $db, int $tid): array {
        $out = [];
        foreach (self::all($db, $tid, true) as $a) {
            $out[(int)$a['id']] = $a['name'] . ' (' . $a['currency'] . ')';
        }
        return $out;
    }

    /**
     * The account a form chose, checked against this school's own accounts.
     * Returns null when nothing was chosen, so an entry can still be recorded
     * before the accounts are set up.
     */
    public static function chosen(Database $db, int $tid, $value): ?int {
        $id = (int)$value;
        if ($id <= 0) { return null; }
        return self::find($db, $tid, $id) ? $id : null;
    }
}
