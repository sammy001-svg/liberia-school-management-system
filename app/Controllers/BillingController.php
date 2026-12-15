<?php
require_once ROOT_DIR . '/app/Controllers/FinanceBaseController.php';

/**
 * Billing Setup: what each class pays in an academic year, split by new/old students and
 * by student type (Regular, Ward, Scholarship…), usually as dated installments.
 *
 * Saving always re-syncs the enrolled students' own copies of the bills (their invoices),
 * so a price change reaches every unpaid bill and the ledger records the difference.
 */
class BillingController extends FinanceBaseController {

    public function index(): void {
        $this->guard(['finance.manage']);
        $year = $this->selectedYear();
        $classes = $this->classes();
        $classId = (int)($_GET['class'] ?? 0);
        $class = null;
        foreach ($classes as $c) { if ((int)$c['id'] === $classId) { $class = $c; } }

        $bills = ['new' => [], 'old' => []];
        $typeTotals = [];
        $types = $this->studentTypes(false);
        $typeNames = array_column($types, 'name', 'id');
        if ($year && $class) {
            $rows = $this->db->fetchAll(
                "SELECT b.*, GROUP_CONCAT(t.student_type_id) type_ids FROM fee_bills b LEFT JOIN fee_bill_types t ON t.bill_id=b.id
                 WHERE b.tenant_id=? AND b.academic_year_id=? AND b.class_id=? GROUP BY b.id ORDER BY b.category, b.sort_order, b.start_date, b.id",
                [$this->tid, $year['id'], $class['id']]
            );
            foreach ($rows as $r) {
                $r['type_ids'] = $r['type_ids'] ? array_map('intval', explode(',', $r['type_ids'])) : [];
                $bills[$r['category']][] = $r;
            }
            // What a student of each type owes for the year, per category and currency.
            foreach (['new', 'old'] as $cat) {
                foreach ($types as $t) {
                    foreach ($bills[$cat] as $b) {
                        if ($b['applies_all'] || in_array((int)$t['id'], $b['type_ids'], true)) {
                            $typeTotals[$t['name']][$cat][$b['currency']] = ($typeTotals[$t['name']][$cat][$b['currency']] ?? 0) + (float)$b['amount'];
                        }
                    }
                }
            }
        }
        $descriptions = $year ? array_column($this->db->fetchAll(
            "SELECT description, COUNT(*) n FROM fee_bills WHERE tenant_id=? AND academic_year_id=? GROUP BY description ORDER BY description",
            [$this->tid, $year['id']]), 'n', 'description') : [];
        $enrolled = ($year && $class) ? (int)($this->db->fetchOne(
            "SELECT COUNT(*) c FROM enrollments WHERE tenant_id=? AND academic_year_id=? AND class_id=? AND status='active'",
            [$this->tid, $year['id'], $class['id']])['c'] ?? 0) : 0;

        $this->financeView('billing', [
            'pageTitle' => 'Billing Setup', 'year' => $year, 'years' => $this->years(), 'classes' => $classes,
            'class' => $class, 'bills' => $bills, 'types' => $types, 'typeNames' => $typeNames,
            'typeTotals' => $typeTotals, 'descriptions' => $descriptions, 'enrolled' => $enrolled,
            // The revenue accounts a bill can report under on the income statement.
            'revenueAccounts' => $this->db->fetchAll(
                "SELECT id, name FROM finance_categories WHERE tenant_id=? AND kind='revenue' AND is_active=1 ORDER BY name",
                [$this->tid]),
            'misplaced' => ['new' => self::misplaced($bills['new'], 'new', $bills['old']),
                            'old' => self::misplaced($bills['old'], 'old', $bills['new'])],
        ]);
    }

    /**
     * Bills sitting in the wrong list — an "…Old Student" bill typed into the New Students
     * list bills every new student for it, which is how a student ends up with both sets.
     */
    public static function misplaced(array $bills, string $category, array $otherList = []): array {
        $wrongWord = $category === 'new' ? 'old' : 'new';
        $pattern = '/(^|[^a-z])' . $wrongWord . '[ _.-]*(student|pupil)/i';
        $otherNames = array_column($otherList, 'description');
        $out = [];
        foreach ($bills as $b) {
            if (!preg_match($pattern, (string)$b['description'])) { continue; }
            // Both lists carrying the same name is a naming problem, not a filing one: moving it
            // would bill it twice, so the school is told to rename this one instead.
            $b['clash'] = in_array($b['description'], $otherNames, true);
            $out[] = $b;
        }
        return $out;
    }

    /** Moves bills into the other list (new ↔ old) and rebuilds the class's students' bills. */
    public function move(): void {
        $this->guard(['finance.manage']);
        $yearId = (int)($_POST['academic_year_id'] ?? 0);
        $classId = (int)($_POST['class_id'] ?? 0);
        $from = ($_POST['category'] ?? 'new') === 'old' ? 'old' : 'new';
        $to = $from === 'new' ? 'old' : 'new';
        $ids = array_filter(array_map('intval', (array)($_POST['bill_ids'] ?? [])));
        if (!$ids) {
            $this->flash('danger', 'Tick the bills to move first.');
            $this->back($yearId, $classId, $from);
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $bills = $this->db->fetchAll(
            "SELECT * FROM fee_bills WHERE tenant_id=? AND academic_year_id=? AND class_id=? AND category=? AND id IN ($in)",
            array_merge([$this->tid, $yearId, $classId, $from], $ids));
        $moved = 0; $clashes = [];
        foreach ($bills as $b) {
            // The other list already has a bill of that name: moving would bill it twice.
            if ($this->db->fetchOne("SELECT id FROM fee_bills WHERE tenant_id=? AND academic_year_id=? AND class_id=? AND category=? AND description=?",
                [$this->tid, $yearId, $classId, $to, $b['description']])) {
                $clashes[] = $b['description'];
                continue;
            }
            $this->db->execute("UPDATE fee_bills SET category=? WHERE id=?", [$to, $b['id']]);
            $moved++;
        }
        if ($moved) { Finance::syncClass($this->db, $this->tid, $yearId, $classId); }
        $label = $to === 'old' ? 'Old Students' : 'New Students';
        $msg = $moved ? "{$moved} bill(s) moved to the {$label} list. The students' bills were rebuilt — unpaid copies on the wrong students were removed." : '';
        if ($clashes) { $msg .= ($msg ? ' ' : '') . 'Left alone (the ' . $label . ' list already has a bill with that name): ' . implode(', ', $clashes) . '.'; }
        $this->flash($moved ? 'success' : 'warning', $msg ?: 'Nothing was moved.');
        $this->back($yearId, $classId, $from);
    }

    /** Checks every class and year for bills sitting in the wrong list, and puts them right. */
    public function fixLists(): void {
        $this->guard(['finance.manage']);
        $moved = Finance::repairBillLists($this->db, $this->tid);
        $this->flash($moved ? 'success' : 'info', $moved
            ? "{$moved} bill(s) were in the wrong list and have been moved. Every affected student's bills were rebuilt — unpaid copies on the wrong students are gone, and bills with money on them were kept."
            : 'Checked every class: no bills are sitting in the wrong list.');
        $this->back((int)($_POST['academic_year_id'] ?? 0), (int)($_POST['class_id'] ?? 0), (string)($_POST['tab'] ?? ''));
    }

    /**
     * Rebuilds every enrolled student's bills for a year, class by class, from the current
     * billing setup. This is what clears bills left over from an earlier setup. Bills with
     * money on them are kept.
     */
    public function rebuildYear(): void {
        $this->guard(['finance.manage']);
        $yearId = (int)($_POST['academic_year_id'] ?? 0);
        $year = $this->db->fetchOne("SELECT * FROM academic_years WHERE id=? AND tenant_id=?", [$yearId, $this->tid]);
        if (!$year) { $this->flash('danger', 'Choose a school year first.'); $this->back($yearId); }
        $classes = array_column($this->db->fetchAll(
            "SELECT DISTINCT class_id FROM enrollments WHERE tenant_id=? AND academic_year_id=?", [$this->tid, $yearId]), 'class_id');
        set_time_limit(300);
        $students = $created = $updated = $removed = $kept = 0;
        foreach ($classes as $cid) {
            foreach ($this->db->fetchAll("SELECT id FROM enrollments WHERE tenant_id=? AND academic_year_id=? AND class_id=?",
                [$this->tid, $yearId, (int)$cid]) as $e) {
                [$c, $u, $r, $k] = Finance::syncEnrollment($this->db, (int)$e['id']);
                $students++; $created += $c; $updated += $u; $removed += $r; $kept += $k;
            }
        }
        $this->flash('success', "Rebuilt the bills of {$students} student(s) in {$year['name']}: {$created} added, {$updated} re-priced, "
            . "{$removed} left-over bill(s) removed, {$kept} kept because money was received against them.");
        $this->back($yearId, (int)($_POST['class_id'] ?? 0), (string)($_POST['tab'] ?? ''));
    }

    private function back(int $yearId, int $classId = 0, string $tab = ''): never {
        $this->redirect('/school/finance/billing?year=' . $yearId . ($classId ? '&class=' . $classId : '') . ($tab ? '&tab=' . $tab : ''));
    }

    /** Saves every bill of one class+year+category in one go (the table on screen). */
    public function save(): void {
        $this->guard(['finance.manage']);
        $yearId = (int)($_POST['academic_year_id'] ?? 0);
        $classId = (int)($_POST['class_id'] ?? 0);
        $category = ($_POST['category'] ?? 'new') === 'old' ? 'old' : 'new';
        if (!$this->db->fetchOne("SELECT id FROM academic_years WHERE id=? AND tenant_id=?", [$yearId, $this->tid])
            || !$this->db->fetchOne("SELECT id FROM classes WHERE id=? AND tenant_id=?", [$classId, $this->tid])) {
            $this->flash('danger', 'Choose an academic year and class first.');
            $this->redirect('/school/finance/billing');
        }
        $validTypes = array_map('intval', array_column($this->studentTypes(false), 'id'));
        $validRevenue = array_map('intval', array_column($this->db->fetchAll(
            "SELECT id FROM finance_categories WHERE tenant_id=? AND kind='revenue'", [$this->tid]), 'id'));
        $rows = $_POST['bills'] ?? [];
        $keep = [];
        $errors = [];
        $pdo = $this->db->pdo();
        $pdo->beginTransaction();
        try {
            foreach (array_values($rows) as $i => $r) {
                $desc = trim((string)($r['description'] ?? ''));
                if ($desc === '' && trim((string)($r['amount'] ?? '')) === '') { continue; }
                if ($desc === '') { $errors[] = 'Row ' . ($i + 1) . ': a description is required.'; continue; }
                $amount = (float)($r['amount'] ?? 0);
                if ($amount < 0) { $errors[] = "\"{$desc}\": the amount can't be negative."; continue; }
                $start = ($r['start_date'] ?? '') ?: null;
                $end = ($r['end_date'] ?? '') ?: null;
                if ($start && $end && $end < $start) { $errors[] = "\"{$desc}\": the end date is before the start date."; continue; }
                $typeIds = array_values(array_intersect(array_map('intval', (array)($r['types'] ?? [])), $validTypes));
                $all = in_array('all', (array)($r['types'] ?? []), true) || !$typeIds ? 1 : 0;
                // The revenue account this bill reports under on the income statement. Left
                // to the description when nobody picked one, so typing "Tuition: 3rd
                // Installment" files itself under Tuition the way the seeded bills did.
                $revId = (int)($r['revenue_category_id'] ?? 0);
                if ($revId && !in_array($revId, $validRevenue, true)) { $revId = 0; }
                if (!$revId) { $revId = $this->revenueAccountFor($desc); }

                $data = [mb_substr($desc, 0, 150), $amount, $this->currencyOrDefault($r['currency'] ?? null), $start, $end, $all, !empty($r['once_per_year']) ? 1 : 0, $i, $revId ?: null];
                $id = (int)($r['id'] ?? 0);
                if ($id && $this->db->fetchOne("SELECT id FROM fee_bills WHERE id=? AND tenant_id=? AND academic_year_id=? AND class_id=? AND category=?", [$id, $this->tid, $yearId, $classId, $category])) {
                    $this->db->execute("UPDATE fee_bills SET description=?, amount=?, currency=?, start_date=?, end_date=?, applies_all=?, once_per_year=?, sort_order=?, revenue_category_id=? WHERE id=?", array_merge($data, [$id]));
                } else {
                    $id = (int)$this->db->insert("INSERT INTO fee_bills (description, amount, currency, start_date, end_date, applies_all, once_per_year, sort_order, revenue_category_id, tenant_id, academic_year_id, class_id, category)
                                                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)", array_merge($data, [$this->tid, $yearId, $classId, $category]));
                }
                $this->db->execute("DELETE FROM fee_bill_types WHERE bill_id=?", [$id]);
                if (!$all) {
                    foreach ($typeIds as $t) { $this->db->execute("INSERT INTO fee_bill_types (bill_id, student_type_id) VALUES (?,?)", [$id, $t]); }
                }
                $keep[] = $id;
            }
            if ($errors) { throw new \DomainException(implode(' ', $errors)); }
            // Rows removed on screen are deleted; students' paid copies survive the sync.
            $params = [$this->tid, $yearId, $classId, $category];
            $notIn = $keep ? ' AND id NOT IN (' . implode(',', array_map('intval', $keep)) . ')' : '';
            $this->db->execute("DELETE FROM fee_bills WHERE tenant_id=? AND academic_year_id=? AND class_id=? AND category=?{$notIn}", $params);
            $synced = Finance::syncClass($this->db, $this->tid, $yearId, $classId);
            $pdo->commit();
        } catch (\DomainException $e) {
            $pdo->rollBack();
            $this->flash('danger', $e->getMessage());
            $this->back($yearId, $classId, $category);
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        $this->flash('success', 'Billing saved' . ($synced ? " — {$synced} enrolled student(s) updated to the new bills." : '.'));
        $this->back($yearId, $classId, $category);
    }

    /**
     * The revenue account id for a bill nobody assigned one to, found from its own
     * name and created if the school has not used it before. Returns 0 when the
     * name carries no account — a bill called only "2nd Installment" is left for a
     * person to classify rather than filed under a guess.
     */
    private function revenueAccountFor(string $description): int {
        $name = Finance::revenueAccountFromBill($description);
        if ($name === null) { return 0; }
        $this->db->execute("INSERT IGNORE INTO finance_categories (tenant_id,kind,name) VALUES (?,'revenue',?)",
            [$this->tid, mb_substr($name, 0, 120)]);
        $row = $this->db->fetchOne("SELECT id FROM finance_categories WHERE tenant_id=? AND kind='revenue' AND name=?",
            [$this->tid, mb_substr($name, 0, 120)]);
        return $row ? (int)$row['id'] : 0;
    }

    /** Copies one category (or the whole class) to other classes/categories in the same year. */
    public function copy(): void {
        $this->guard(['finance.manage']);
        $yearId = (int)($_POST['academic_year_id'] ?? 0);
        $fromClass = (int)($_POST['class_id'] ?? 0);
        $fromCat = ($_POST['category'] ?? 'new') === 'old' ? 'old' : 'new';
        $scope = ($_POST['scope'] ?? 'category') === 'class' ? 'class' : 'category';
        $targetCat = ($_POST['target_category'] ?? $fromCat) === 'old' ? 'old' : 'new';
        $targets = array_map('intval', (array)($_POST['target_classes'] ?? []));
        $replace = !empty($_POST['replace']);
        $validClasses = array_map('intval', array_column($this->classes(), 'id'));
        $targets = array_values(array_intersect($targets, $validClasses));
        if (!$targets) { $this->flash('danger', 'Choose at least one class to copy to.'); $this->back($yearId, $fromClass, $fromCat); }

        $cats = $scope === 'class' ? ['new' => 'new', 'old' => 'old'] : [$fromCat => $targetCat];
        $copied = 0;
        foreach ($targets as $to) {
            foreach ($cats as $src => $dst) {
                if ($to === $fromClass && $src === $dst) { continue; }
                $copied += $this->copyBills($yearId, $fromClass, $src, $yearId, $to, $dst, $replace, 0);
            }
            Finance::syncClass($this->db, $this->tid, $yearId, $to);
        }
        $this->flash('success', "Copied {$copied} bill(s) to " . count($targets) . ' class(es).');
        $this->back($yearId, $fromClass, $fromCat);
    }

    /** Copies every class's bills from an earlier year, moving the dates forward by the gap between the years. */
    public function carryForward(): void {
        $this->guard(['finance.manage']);
        $toYear = $this->db->fetchOne("SELECT * FROM academic_years WHERE id=? AND tenant_id=?", [(int)($_POST['academic_year_id'] ?? 0), $this->tid]);
        $fromYear = $this->db->fetchOne("SELECT * FROM academic_years WHERE id=? AND tenant_id=?", [(int)($_POST['from_year_id'] ?? 0), $this->tid]);
        if (!$toYear || !$fromYear || $toYear['id'] === $fromYear['id']) {
            $this->flash('danger', 'Choose a different year to copy the bills from.');
            $this->redirect('/school/finance/billing');
        }
        $shiftDays = (int)round((strtotime($toYear['start_date']) - strtotime($fromYear['start_date'])) / 86400);
        $copied = 0;
        $classIds = array_column($this->db->fetchAll("SELECT DISTINCT class_id FROM fee_bills WHERE tenant_id=? AND academic_year_id=?", [$this->tid, $fromYear['id']]), 'class_id');
        foreach ($classIds as $cid) {
            foreach (['new', 'old'] as $cat) {
                $copied += $this->copyBills((int)$fromYear['id'], (int)$cid, $cat, (int)$toYear['id'], (int)$cid, $cat, false, $shiftDays);
            }
            Finance::syncClass($this->db, $this->tid, (int)$toYear['id'], (int)$cid);
        }
        $this->flash('success', "Carried forward {$copied} bill(s) from {$fromYear['name']} into {$toYear['name']}. Review the amounts and dates for each class.");
        $this->redirect('/school/finance/billing?year=' . $toYear['id']);
    }

    private function copyBills(int $fromYear, int $fromClass, string $fromCat, int $toYear, int $toClass, string $toCat, bool $replace, int $shiftDays): int {
        $src = $this->db->fetchAll("SELECT * FROM fee_bills WHERE tenant_id=? AND academic_year_id=? AND class_id=? AND category=? ORDER BY sort_order, id",
            [$this->tid, $fromYear, $fromClass, $fromCat]);
        if ($replace) {
            $this->db->execute("DELETE FROM fee_bills WHERE tenant_id=? AND academic_year_id=? AND class_id=? AND category=?", [$this->tid, $toYear, $toClass, $toCat]);
        }
        $existing = array_column($this->db->fetchAll("SELECT description FROM fee_bills WHERE tenant_id=? AND academic_year_id=? AND class_id=? AND category=?",
            [$this->tid, $toYear, $toClass, $toCat]), 'description');
        $shift = fn($d) => $d ? date('Y-m-d', strtotime("{$d} {$shiftDays} days")) : null;
        $n = 0;
        foreach ($src as $b) {
            if (in_array($b['description'], $existing, true)) { continue; }
            $newId = (int)$this->db->insert(
                "INSERT INTO fee_bills (tenant_id,academic_year_id,class_id,category,description,amount,currency,start_date,end_date,applies_all,once_per_year,sort_order)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                [$this->tid, $toYear, $toClass, $toCat, $b['description'], $b['amount'], $b['currency'], $shift($b['start_date']), $shift($b['end_date']),
                 $b['applies_all'], $b['once_per_year'], $b['sort_order']]
            );
            $this->db->execute("INSERT INTO fee_bill_types (bill_id, student_type_id) SELECT ?, student_type_id FROM fee_bill_types WHERE bill_id=?", [$newId, $b['id']]);
            $n++;
        }
        return $n;
    }

    /** Renames several bill descriptions to one (e.g. merging "1st Inst." and "First Installment"). */
    public function mergeDescriptions(): void {
        $this->guard(['finance.manage']);
        $yearId = (int)($_POST['academic_year_id'] ?? 0);
        $target = trim((string)($_POST['target'] ?? ''));
        $sources = array_filter(array_map('trim', (array)($_POST['sources'] ?? [])), 'strlen');
        if ($target === '' || !$sources) {
            $this->flash('danger', 'Tick the descriptions to merge and enter the name to keep.');
            $this->back($yearId, (int)($_POST['class_id'] ?? 0));
        }
        $in = implode(',', array_fill(0, count($sources), '?'));
        $classes = array_column($this->db->fetchAll("SELECT DISTINCT class_id FROM fee_bills WHERE tenant_id=? AND academic_year_id=? AND description IN ($in)",
            array_merge([$this->tid, $yearId], $sources)), 'class_id');
        $n = $this->db->execute("UPDATE fee_bills SET description=? WHERE tenant_id=? AND academic_year_id=? AND description IN ($in)",
            array_merge([mb_substr($target, 0, 150), $this->tid, $yearId], $sources));
        foreach ($classes as $cid) { Finance::syncClass($this->db, $this->tid, $yearId, (int)$cid); }
        $this->flash('success', "{$n} bill(s) now use the description \"{$target}\".");
        $this->back($yearId, (int)($_POST['class_id'] ?? 0));
    }

    /** Adds, renames and switches off student types. */
    public function saveTypes(): void {
        $this->guard(['finance.manage']);
        foreach ((array)($_POST['types'] ?? []) as $id => $t) {
            $name = trim((string)($t['name'] ?? ''));
            if ($name === '') { continue; }
            $this->db->execute("UPDATE student_types SET name=?, is_active=? WHERE id=? AND tenant_id=?",
                [mb_substr($name, 0, 80), !empty($t['active']) ? 1 : 0, (int)$id, $this->tid]);
        }
        foreach ((array)($_POST['new_types'] ?? []) as $name) {
            $name = trim((string)$name);
            if ($name !== '') {
                $this->db->execute("INSERT IGNORE INTO student_types (tenant_id, name, sort_order) VALUES (?,?,100)", [$this->tid, mb_substr($name, 0, 80)]);
            }
        }
        $this->flash('success', 'Student types saved.');
        $this->back((int)($_POST['academic_year_id'] ?? 0), (int)($_POST['class_id'] ?? 0));
    }
}
