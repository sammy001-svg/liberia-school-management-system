<?php
require_once ROOT_DIR . '/app/Controllers/FinanceBaseController.php';
require_once ROOT_DIR . '/app/Services/Accounts.php';
require_once ROOT_DIR . '/app/Services/Xlsx.php';

/**
 * The school's accounts: what is in each one, how money moved between them, and
 * every entry behind the figures.
 *
 * Nothing here stores a balance. Each one is re-derived from the entries that
 * make it up, so what this module shows can always be reconciled against the
 * payments, collections and expenses it came from.
 */
class AccountController extends FinanceBaseController {

    /** Overview: a card per account, the totals per currency, and what moved lately. */
    public function index(): void {
        $this->guard(['finance.manage', 'finance.accounts']);
        $balances = Accounts::balances($this->db, $this->tid);

        $this->financeView('accounts_overview', [
            'pageTitle'  => 'Accounts',
            'accounts'   => $balances,
            'totals'     => Accounts::totals($balances),
            'unassigned' => Accounts::unassigned($this->db, $this->tid),
            'recent'     => $this->withAccountNames(Accounts::ledger($this->db, $this->tid, ['limit' => 12])),
            'transfers'  => $this->recentTransfers(8),
            'types'      => Accounts::TYPES,
        ]);
    }

    /** One account, with a running balance down the page. */
    public function statement($id): void {
        $this->guard(['finance.manage', 'finance.accounts']);
        $account = Accounts::find($this->db, $this->tid, (int)$id);
        if (!$account) {
            $this->flash('danger', 'That account could not be found.');
            $this->redirect('/school/finance/accounts');
        }
        [$from, $to] = $this->range();
        $data = $this->statementData($account, $from, $to);

        $this->financeView('account_statement', $data + [
            'pageTitle' => $account['name'],
            'account'   => $account,
            'from'      => $from,
            'to'        => $to,
        ]);
    }

    /** Every movement across every account, filtered. */
    public function transactions(): void {
        $this->guard(['finance.manage', 'finance.accounts']);
        [$from, $to] = $this->range();
        $f = [
            'account_id' => (int)($_GET['account_id'] ?? 0),
            'kind'       => in_array($_GET['kind'] ?? '', ['payment','income','expense','transfer'], true) ? $_GET['kind'] : '',
            'from'       => $from, 'to' => $to,
        ];
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 100;
        $total   = Accounts::ledgerCount($this->db, $this->tid, $f);
        $rows    = Accounts::ledger($this->db, $this->tid,
                     $f + ['limit' => $perPage, 'offset' => ($page - 1) * $perPage]);

        $this->financeView('account_transactions', [
            'pageTitle' => 'Transaction History',
            'rows'      => $this->withAccountNames($rows),
            'accounts'  => Accounts::all($this->db, $this->tid),
            'filters'   => $f,
            'page'      => $page,
            'pages'     => max(1, (int)ceil($total / $perPage)),
            'total'     => $total,
            'sources'   => Accounts::SOURCES,
        ]);
    }

    /** What the school holds, as at a date. */
    public function balanceSheet(): void {
        $this->guard(['finance.manage', 'finance.accounts']);
        $asAt     = $this->date($_GET['as_at'] ?? '', date('Y-m-d'));
        $balances = Accounts::balances($this->db, $this->tid, $asAt);

        $this->financeView('account_balance_sheet', [
            'pageTitle'  => 'Balance Sheet',
            'accounts'   => $balances,
            'totals'     => Accounts::totals($balances),
            'unassigned' => Accounts::unassigned($this->db, $this->tid),
            'asAt'       => $asAt,
            'types'      => Accounts::TYPES,
        ]);
    }

    /** Create or update one account. */
    public function save(): void {
        $this->guard(['finance.manage', 'settings.manage']);
        $id   = (int)($_POST['id'] ?? 0);
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
        $type = array_key_exists($_POST['account_type'] ?? '', Accounts::TYPES) ? $_POST['account_type'] : 'bank';
        $cur  = array_key_exists($_POST['currency'] ?? '', Finance::CURRENCIES) ? $_POST['currency'] : $this->settings['default_currency'];
        $back = '/school/finance/accounts';

        if ($name === '') {
            $this->flash('danger', 'Give the account a name — what the school calls it.');
            $this->redirect($back);
        }
        $clash = $this->db->fetchOne("SELECT id FROM finance_accounts WHERE tenant_id=? AND name=? AND id<>?",
                                     [$this->tid, $name, $id]);
        if ($clash) {
            $this->flash('danger', 'There is already an account called “' . $name . '”.');
            $this->redirect($back);
        }

        $fields = [
            $name, $type, $cur,
            mb_substr(trim((string)($_POST['bank_name'] ?? '')), 0, 120) ?: null,
            mb_substr(trim((string)($_POST['account_number'] ?? '')), 0, 60) ?: null,
            round((float)($_POST['opening_balance'] ?? 0), 2),
            $this->date($_POST['opening_date'] ?? '', null),
            mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 255) ?: null,
        ];

        if ($id && Accounts::find($this->db, $this->tid, $id)) {
            // The currency is not editable once entries exist: changing it would
            // re-denominate every figure already recorded against the account.
            $used = $this->entriesAgainst($id);
            $sql  = "UPDATE finance_accounts SET name=?, account_type=?, " . ($used ? "currency=currency," : "currency=?,")
                  . " bank_name=?, account_number=?, opening_balance=?, opening_date=?, notes=? WHERE id=? AND tenant_id=?";
            if ($used) { unset($fields[2]); $fields = array_values($fields); }
            $this->db->execute($sql, array_merge($fields, [$id, $this->tid]));
            $this->flash('success', 'Account updated.' . ($used ? ' Its currency is fixed now that entries are recorded against it.' : ''));
        } else {
            $next = (int)($this->db->fetchOne("SELECT COALESCE(MAX(sort_order),0)+1 n FROM finance_accounts WHERE tenant_id=?", [$this->tid])['n'] ?? 1);
            $this->db->insert(
                "INSERT INTO finance_accounts (tenant_id,name,account_type,currency,bank_name,account_number,opening_balance,opening_date,notes,sort_order)
                 VALUES (?,?,?,?,?,?,?,?,?,?)", array_merge([$this->tid], $fields, [$next]));
            $this->flash('success', 'Account added. It can now be chosen when recording a payment, a collection or an expense.');
        }
        $this->redirect($back);
    }

    /** Put an account out of use, or back into use. Nothing is deleted. */
    public function toggle($id): void {
        $this->guard(['finance.manage', 'settings.manage']);
        $a = Accounts::find($this->db, $this->tid, (int)$id);
        if ($a) {
            $this->db->execute("UPDATE finance_accounts SET is_active=1-is_active WHERE id=? AND tenant_id=?", [$a['id'], $this->tid]);
            $this->flash('success', (int)$a['is_active'] === 1
                ? '“' . $a['name'] . '” is closed to new entries. Its history and balance are kept.'
                : '“' . $a['name'] . '” is back in use.');
        }
        $this->redirect('/school/finance/accounts');
    }

    /** Move money from one of the school's accounts to another. */
    public function transfer(): void {
        $this->guard(['finance.manage', 'finance.accounts']);
        [$id, $error] = Accounts::transfer($this->db, $this->tid, $_POST);
        $this->flash($error ? 'danger' : 'success',
            $error ?: 'Transfer recorded. Both accounts have been updated.');
        $this->redirect('/school/finance/accounts');
    }

    public function cancelTransfer($id): void {
        $this->guard(['finance.manage']);
        $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 255);
        if ($reason === '') {
            $this->flash('danger', 'Say why the transfer is being cancelled — it stays on the record.');
            $this->redirect('/school/finance/accounts');
        }
        $this->db->execute(
            "UPDATE account_transfers SET status='cancelled', cancelled_at=NOW(), cancelled_by=?, cancel_reason=?
             WHERE id=? AND tenant_id=? AND status='active'",
            [$_SESSION['user_id'] ?? null, $reason, (int)$id, $this->tid]);
        $this->flash('success', 'Transfer cancelled. Both balances have been put back.');
        $this->redirect('/school/finance/accounts');
    }

    /** Any of the three documents, as a real .xlsx. */
    public function export(): void {
        $this->guard(['finance.manage', 'finance.accounts']);
        $doc   = (string)($_GET['doc'] ?? 'transactions');
        $stamp = date('Ymd');
        $school = (string)($this->db->fetchOne("SELECT name FROM tenants WHERE id=?", [$this->tid])['name'] ?? 'School');

        if ($doc === 'balance-sheet') {
            $asAt = $this->date($_GET['as_at'] ?? '', date('Y-m-d'));
            [$cols, $rows, $totals] = $this->balanceSheetTable(Accounts::balances($this->db, $this->tid, $asAt));
            Xlsx::download("balance-sheet-{$stamp}.xlsx", 'Balance Sheet',
                $school . ' · as at ' . date('j M Y', strtotime($asAt)), $cols, $rows, $totals);
        }

        if ($doc === 'statement') {
            $account = Accounts::find($this->db, $this->tid, (int)($_GET['account_id'] ?? 0));
            if (!$account) { $this->flash('danger', 'Choose an account first.'); $this->redirect('/school/finance/accounts'); }
            [$from, $to] = $this->range();
            $d = $this->statementData($account, $from, $to);
            [$cols, $rows, $totals] = $this->statementTable($d, $account);
            Xlsx::download('statement-' . preg_replace('/[^A-Za-z0-9]+/', '-', $account['name']) . "-{$stamp}.xlsx",
                'Account Statement', $school . ' · ' . $account['name'] . ' · ' . $this->rangeLabel($from, $to),
                $cols, $rows, $totals);
        }

        [$from, $to] = $this->range();
        $f = ['account_id' => (int)($_GET['account_id'] ?? 0),
              'kind' => in_array($_GET['kind'] ?? '', ['payment','income','expense','transfer'], true) ? $_GET['kind'] : '',
              'from' => $from, 'to' => $to, 'limit' => 5000];
        [$cols, $rows, $totals] = $this->transactionsTable($this->withAccountNames(Accounts::ledger($this->db, $this->tid, $f)));
        Xlsx::download("transactions-{$stamp}.xlsx", 'Transaction History',
            $school . ' · ' . $this->rangeLabel($from, $to), $cols, $rows, $totals);
    }

    /** The same three documents laid out for paper — print, or save as PDF. */
    public function printable(): void {
        $this->guard(['finance.manage', 'finance.accounts']);
        $doc    = (string)($_GET['doc'] ?? 'balance-sheet');
        [$from, $to] = $this->range();
        $tenant = $this->db->fetchOne("SELECT * FROM tenants WHERE id=?", [$this->tid]);
        $common = ['tenant' => $tenant, 'doc' => $doc, 'from' => $from, 'to' => $to,
                   'rangeLabel' => $this->rangeLabel($from, $to), 'types' => Accounts::TYPES,
                   'sources' => Accounts::SOURCES, 'panelType' => 'school'];

        if ($doc === 'statement') {
            $account = Accounts::find($this->db, $this->tid, (int)($_GET['account_id'] ?? 0));
            if (!$account) { $this->flash('danger', 'Choose an account first.'); $this->redirect('/school/finance/accounts'); }
            $this->view('school/highschool/finance/account_print',
                $common + $this->statementData($account, $from, $to) + ['account' => $account, 'pageTitle' => 'Account Statement']);
            return;
        }
        if ($doc === 'transactions') {
            $f = ['account_id' => (int)($_GET['account_id'] ?? 0),
                  'kind' => in_array($_GET['kind'] ?? '', ['payment','income','expense','transfer'], true) ? $_GET['kind'] : '',
                  'from' => $from, 'to' => $to, 'limit' => 5000];
            $this->view('school/highschool/finance/account_print',
                $common + ['rows' => $this->withAccountNames(Accounts::ledger($this->db, $this->tid, $f)),
                           'pageTitle' => 'Transaction History']);
            return;
        }

        $asAt     = $this->date($_GET['as_at'] ?? '', date('Y-m-d'));
        $balances = Accounts::balances($this->db, $this->tid, $asAt);
        $this->view('school/highschool/finance/account_print',
            $common + ['accounts' => $balances, 'totals' => Accounts::totals($balances),
                       'unassigned' => Accounts::unassigned($this->db, $this->tid),
                       'asAt' => $asAt, 'pageTitle' => 'Balance Sheet']);
    }

    // ── the pieces the screens and the exports share ─────────────────────────

    /** One account's entries for a period, plus what it held before the period began. */
    private function statementData(array $account, string $from, string $to): array {
        $opening = $this->openingAt($account, $from);
        $rows    = Accounts::ledger($this->db, $this->tid,
                     ['account_id' => (int)$account['id'], 'from' => $from, 'to' => $to, 'limit' => 5000]);
        $rows    = array_reverse($rows); // oldest first, so the balance runs down the page
        $running = $opening; $in = 0.0; $out = 0.0;
        foreach ($rows as &$r) {
            $in  += (float)$r['money_in'];
            $out += (float)$r['money_out'];
            $running += (float)$r['money_in'] - (float)$r['money_out'];
            $r['balance'] = $running;
        }
        unset($r);
        return ['rows' => $rows, 'opening' => $opening, 'closing' => $running,
                'moneyIn' => $in, 'moneyOut' => $out];
    }

    /** What the account held the day before the period started. */
    private function openingAt(array $account, string $from): float {
        if ($from === '') { return (float)$account['opening_balance']; }
        $before = date('Y-m-d', strtotime($from . ' -1 day'));
        foreach (Accounts::balances($this->db, $this->tid, $before) as $a) {
            if ((int)$a['id'] === (int)$account['id']) { return (float)$a['balance']; }
        }
        return (float)$account['opening_balance'];
    }

    private function balanceSheetTable(array $balances): array {
        $cols = [
            ['label' => 'Account', 'width' => 28], ['label' => 'Type', 'width' => 18],
            ['label' => 'Bank', 'width' => 20], ['label' => 'Number', 'width' => 18],
            ['label' => 'Currency', 'width' => 10],
            ['label' => 'Opening', 'width' => 15, 'money' => true],
            ['label' => 'Money in', 'width' => 15, 'money' => true],
            ['label' => 'Money out', 'width' => 15, 'money' => true],
            ['label' => 'Balance', 'width' => 16, 'money' => true],
        ];
        $rows = []; $sum = [];
        foreach ($balances as $a) {
            $rows[] = [$a['name'], Accounts::TYPES[$a['account_type']] ?? $a['account_type'],
                       $a['bank_name'], $a['account_number'], $a['currency'],
                       (float)$a['opening_balance'], $a['money_in'], $a['money_out'], $a['balance']];
            $c = $a['currency'];
            $sum[$c] = ($sum[$c] ?? 0) + $a['balance'];
        }
        $label = [];
        foreach ($sum as $c => $v) { $label[] = $c . ' ' . number_format($v, 2); }
        return [$cols, $rows, ['Total held', '', '', '', '', '', '', '', implode('   ', $label)]];
    }

    private function statementTable(array $d, array $account): array {
        $cols = [
            ['label' => 'Date', 'width' => 13], ['label' => 'Entry', 'width' => 16],
            ['label' => 'Details', 'width' => 46], ['label' => 'Reference', 'width' => 16],
            ['label' => 'Money in', 'width' => 15, 'money' => true],
            ['label' => 'Money out', 'width' => 15, 'money' => true],
            ['label' => 'Balance', 'width' => 16, 'money' => true],
        ];
        $rows = [['', 'Opening balance', '', '', '', '', $d['opening']]];
        foreach ($d['rows'] as $r) {
            $rows[] = [$r['entry_date'], Accounts::SOURCES[$r['source']] ?? $r['source'],
                       $r['detail'], $r['reference'],
                       (float)$r['money_in'] ?: '', (float)$r['money_out'] ?: '', $r['balance']];
        }
        return [$cols, $rows, ['', 'Closing balance', '', '', $d['moneyIn'], $d['moneyOut'], $d['closing']]];
    }

    private function transactionsTable(array $rows): array {
        $cols = [
            ['label' => 'Date', 'width' => 13], ['label' => 'Account', 'width' => 24],
            ['label' => 'Entry', 'width' => 16], ['label' => 'Details', 'width' => 46],
            ['label' => 'Reference', 'width' => 16], ['label' => 'Currency', 'width' => 10],
            ['label' => 'Money in', 'width' => 15, 'money' => true],
            ['label' => 'Money out', 'width' => 15, 'money' => true],
        ];
        $out = []; $in = 0.0; $spent = 0.0;
        foreach ($rows as $r) {
            $in += (float)$r['money_in']; $spent += (float)$r['money_out'];
            $out[] = [$r['entry_date'], $r['account_name'], Accounts::SOURCES[$r['source']] ?? $r['source'],
                      $r['detail'], $r['reference'], $r['currency'],
                      (float)$r['money_in'] ?: '', (float)$r['money_out'] ?: ''];
        }
        return [$cols, $out, ['', '', '', count($rows) . ' entries', '', 'Total', $in, $spent]];
    }

    /** Ledger rows carry an account id; the screens want its name. */
    private function withAccountNames(array $rows): array {
        $names = [];
        foreach (Accounts::all($this->db, $this->tid) as $a) { $names[(int)$a['id']] = $a['name']; }
        foreach ($rows as &$r) { $r['account_name'] = $names[(int)$r['account_id']] ?? '—'; }
        return $rows;
    }

    private function recentTransfers(int $limit): array {
        return $this->db->fetchAll(
            "SELECT t.*, f.name AS from_name, d.name AS to_name
             FROM account_transfers t
             JOIN finance_accounts f ON f.id = t.from_account_id
             JOIN finance_accounts d ON d.id = t.to_account_id
             WHERE t.tenant_id=? ORDER BY t.transfer_date DESC, t.id DESC LIMIT " . max(1, $limit), [$this->tid]);
    }

    private function entriesAgainst(int $accountId): int {
        return (int)($this->db->fetchOne(
            "SELECT (SELECT COUNT(*) FROM payments WHERE tenant_id=? AND account_id=?)
                  + (SELECT COUNT(*) FROM incomes  WHERE tenant_id=? AND account_id=?)
                  + (SELECT COUNT(*) FROM expenses WHERE tenant_id=? AND account_id=?)
                  + (SELECT COUNT(*) FROM account_transfers WHERE tenant_id=? AND (from_account_id=? OR to_account_id=?)) AS n",
            [$this->tid, $accountId, $this->tid, $accountId, $this->tid, $accountId, $this->tid, $accountId, $accountId])['n'] ?? 0);
    }

    /** The period a screen is showing: whatever was asked for, else this month. */
    private function range(): array {
        $from = $this->date($_GET['from'] ?? '', date('Y-m-01'));
        $to   = $this->date($_GET['to'] ?? '', date('Y-m-d'));
        if ($from !== '' && $to !== '' && $from > $to) { [$from, $to] = [$to, $from]; }
        return [$from, $to];
    }

    private function rangeLabel(string $from, string $to): string {
        if ($from === '' && $to === '') { return 'all entries'; }
        if ($from === '') { return 'up to ' . date('j M Y', strtotime($to)); }
        if ($to === '')   { return 'from ' . date('j M Y', strtotime($from)); }
        return date('j M Y', strtotime($from)) . ' to ' . date('j M Y', strtotime($to));
    }

    private function date($value, $fallback) {
        $v = trim((string)$value);
        if ($v === '' || !strtotime($v)) { return $fallback === null ? null : (string)$fallback; }
        return date('Y-m-d', strtotime($v));
    }
}
