<?php
require_once ROOT_DIR . '/app/Controllers/FinanceBaseController.php';

/** Finance Settings: currencies, approval switches, the school's accounts, and the
 *  revenue / expense / collection account lists the reports are grouped by. */
class FinanceSettingsController extends FinanceBaseController {

    public function index(): void {
        $this->guard(['finance.manage', 'settings.manage']);
        $cats = [];
        foreach (['revenue', 'expense', 'collection'] as $kind) {
            // Expenses and collections carry their category as text, so a use is a row
            // whose category matches the name. A revenue account is referenced by id
            // from the fee bills, so its uses are counted through that key instead.
            $uses = $kind === 'revenue'
                ? "(SELECT COUNT(*) FROM fee_bills b WHERE b.revenue_category_id=c.id)"
                : "(SELECT COUNT(*) FROM " . ($kind === 'expense' ? 'expenses' : 'incomes')
                  . " t WHERE t.tenant_id=c.tenant_id AND t.category=c.name)";
            $cats[$kind] = $this->db->fetchAll(
                "SELECT c.*, {$uses} AS uses
                 FROM finance_categories c WHERE c.tenant_id=? AND c.kind=? ORDER BY c.is_active DESC, c.name", [$this->tid, $kind]);
        }
        // Bills still waiting for an account: shown so the gap on the income statement
        // can be traced back to the bills that cause it.
        $unclassified = $this->db->fetchAll(
            "SELECT b.id, b.description, y.name AS year_name, cl.name AS class_name
             FROM fee_bills b
             LEFT JOIN academic_years y ON y.id=b.academic_year_id
             LEFT JOIN classes cl ON cl.id=b.class_id
             WHERE b.tenant_id=? AND b.revenue_category_id IS NULL
             ORDER BY b.description LIMIT 50", [$this->tid]);
        $this->financeView('finance_settings', [
            'pageTitle' => 'Finance Settings',
            'cats'      => $cats,
            'unclassifiedBills' => $unclassified,
            'types'     => $this->studentTypes(false),
            // The accounts the school keeps its money in, set up from this page.
            'accounts'  => Accounts::all($this->db, $this->tid),
        ]);
    }

    public function save(): void {
        $this->guard(['finance.manage', 'settings.manage']);
        $def = array_key_exists($_POST['default_currency'] ?? '', Finance::CURRENCIES) ? $_POST['default_currency'] : 'LRD';
        $sec = !empty($_POST['allow_secondary']) && array_key_exists($_POST['secondary_currency'] ?? '', Finance::CURRENCIES) && $_POST['secondary_currency'] !== $def
            ? $_POST['secondary_currency'] : '';
        Finance::saveSetting($this->db, $this->tid, 'default_currency', $def);
        Finance::saveSetting($this->db, $this->tid, 'secondary_currency', $sec);
        foreach (['payment_approval', 'expense_approval', 'payment_audit', 'daily_receipts', 'block_arrears_enrollment'] as $k) {
            Finance::saveSetting($this->db, $this->tid, $k, !empty($_POST[$k]) ? '1' : '0');
        }
        // Keep the school's general currency label (used on older screens) in step.
        $this->db->execute("UPDATE tenants SET currency=? WHERE id=?", [$def, $this->tid]);
        $this->flash('success', 'Finance settings saved.');
        $this->redirect('/school/finance/settings');
    }

    /**
     * Add / rename / switch off accounts.
     *
     * Renaming an expense or collection category rewrites the name on every entry
     * that used it, because those entries store the name. A revenue account is
     * pointed at by id from the fee bills, so renaming it needs no rewrite — the
     * bills keep pointing at the same account under its new name.
     */
    public function saveCategories(): void {
        $this->guard(['finance.manage', 'settings.manage']);
        $kind = in_array($_POST['kind'] ?? '', ['collection', 'revenue'], true) ? $_POST['kind'] : 'expense';
        $table = $kind === 'expense' ? 'expenses' : 'incomes';
        foreach ((array)($_POST['cats'] ?? []) as $id => $c) {
            $row = $this->db->fetchOne("SELECT * FROM finance_categories WHERE id=? AND tenant_id=? AND kind=?", [(int)$id, $this->tid, $kind]);
            if (!$row) { continue; }
            $name = mb_substr(trim((string)($c['name'] ?? '')), 0, 120);
            $active = !empty($c['active']) ? 1 : 0;
            if ($name !== '' && $name !== $row['name']) {
                $onto = $this->db->fetchOne("SELECT id FROM finance_categories WHERE tenant_id=? AND kind=? AND name=? AND id<>?", [$this->tid, $kind, $name, $id]);
                if ($onto) {
                    // Renaming onto an existing account is a merge.
                    if ($kind === 'revenue') {
                        $this->db->execute("UPDATE fee_bills SET revenue_category_id=? WHERE tenant_id=? AND revenue_category_id=?",
                            [$onto['id'], $this->tid, $id]);
                    } else {
                        $this->db->execute("UPDATE {$table} SET category=? WHERE tenant_id=? AND category=?", [$name, $this->tid, $row['name']]);
                    }
                    $this->db->execute("DELETE FROM finance_categories WHERE id=?", [$id]);
                    continue;
                }
                if ($kind !== 'revenue') {
                    $this->db->execute("UPDATE {$table} SET category=? WHERE tenant_id=? AND category=?", [$name, $this->tid, $row['name']]);
                    $this->db->execute("UPDATE budget_lines SET category=? WHERE tenant_id=? AND category=?", [$name, $this->tid, $row['name']]);
                }
            }
            $this->db->execute("UPDATE finance_categories SET name=?, is_active=? WHERE id=?", [$name !== '' ? $name : $row['name'], $active, $id]);
        }
        foreach ((array)($_POST['new'] ?? []) as $n) {
            $n = trim((string)$n);
            if ($n !== '') { $this->db->execute("INSERT IGNORE INTO finance_categories (tenant_id,kind,name) VALUES (?,?,?)", [$this->tid, $kind, mb_substr($n, 0, 120)]); }
        }
        $this->flash('success', $kind === 'revenue' ? 'Revenue accounts saved.' : ucfirst($kind) . ' categories saved.');
        $this->redirect('/school/finance/settings#' . $kind);
    }

    /** Merge several categories into one (moves every entry that used them). */
    public function merge(): void {
        $this->guard(['finance.manage', 'settings.manage']);
        $kind = in_array($_POST['kind'] ?? '', ['collection', 'revenue'], true) ? $_POST['kind'] : 'expense';
        $table = $kind === 'expense' ? 'expenses' : 'incomes';
        $target = trim((string)($_POST['target'] ?? ''));
        $sources = array_filter(array_map('trim', (array)($_POST['sources'] ?? [])), fn($s) => $s !== '' && $s !== $target);
        if ($target === '' || !$sources) { $this->flash('danger', 'Tick the accounts to merge and choose the one to keep.'); $this->redirect('/school/finance/settings#' . $kind); }
        $in = implode(',', array_fill(0, count($sources), '?'));
        $this->db->execute("INSERT IGNORE INTO finance_categories (tenant_id,kind,name) VALUES (?,?,?)", [$this->tid, $kind, $target]);
        if ($kind === 'revenue') {
            // Point every bill on a merged account at the one being kept, then drop
            // the empties. Done before the delete so no bill is left orphaned.
            $keep = $this->db->fetchOne("SELECT id FROM finance_categories WHERE tenant_id=? AND kind='revenue' AND name=?", [$this->tid, $target]);
            $n = $keep ? $this->db->execute(
                "UPDATE fee_bills SET revenue_category_id=? WHERE tenant_id=? AND revenue_category_id IN
                 (SELECT id FROM (SELECT id FROM finance_categories WHERE tenant_id=? AND kind='revenue' AND name IN ($in)) x)",
                array_merge([$keep['id'], $this->tid, $this->tid], $sources)) : 0;
        } else {
            $n = $this->db->execute("UPDATE {$table} SET category=? WHERE tenant_id=? AND category IN ($in)", array_merge([$target, $this->tid], $sources));
        }
        $this->db->execute("DELETE FROM finance_categories WHERE tenant_id=? AND kind=? AND name IN ($in)", array_merge([$this->tid, $kind], $sources));
        $this->flash('success', "Merged into \"{$target}\" — {$n} record(s) moved.");
        $this->redirect('/school/finance/settings#' . $kind);
    }
}
