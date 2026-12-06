<?php
class ReportsController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function index(): void
    {
        Auth::requireStaff();
        $user = Auth::user();
        $companyId = Company::getCompanyIdForUser($this->pdo, $user);
        $period = reportPeriodFromRequest($_GET);
        $periodMode = $period['mode'];
        $startDate = $period['start_date'];
        $endDate = $period['end_date'];
        $year = $period['year'];
        $monthRaw = $period['month'];
        $month = ($monthRaw === 0) ? (int) date('n') : $monthRaw;
        $allMonths = $period['all_months'];
        $monthDisplay = $monthRaw;
        $customerSegment = $this->customerReportSegment($_GET['musteri'] ?? null);

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportIndexCsv($companyId, $startDate, $endDate, $customerSegment);
        }

        if ($companyId) {
            $companyDebtSummary = computeCompanyDebtSummary($this->pdo, $companyId);
            $totalUnpaid = $companyDebtSummary['total'];
            $paidThisMonth = Payment::sumPaidThisMonthByCompany($this->pdo, $companyId);
            $activeContracts = Contract::countActiveByCompany($this->pdo, $companyId);
            $pendingCount = Payment::countByStatus($this->pdo, $companyId, 'pending');
            $overdueCount = Payment::countOverdueByDueDate($this->pdo, $companyId);
            $overdueCustomers = [];
            foreach (array_slice($companyDebtSummary['by_customer'] ?? [], 0, 50, true) as $customerId => $row) {
                if ((float) ($row['overdue'] ?? 0) <= 0.009) {
                    continue;
                }
                $overdueCustomers[] = [
                    'id' => $customerId,
                    'first_name' => $row['customer_first_name'] ?? '',
                    'last_name' => $row['customer_last_name'] ?? '',
                    'total_debt' => (float) ($row['overdue'] ?? 0),
                ];
            }
            $pendingCustomers = [];
            foreach (array_slice($companyDebtSummary['by_customer'] ?? [], 0, 50, true) as $customerId => $row) {
                $pendingTotal = (float) ($row['total'] ?? 0) - (float) ($row['overdue'] ?? 0);
                if ($pendingTotal <= 0.009) {
                    continue;
                }
                $pendingCustomers[] = [
                    'id' => $customerId,
                    'first_name' => $row['customer_first_name'] ?? '',
                    'last_name' => $row['customer_last_name'] ?? '',
                    'total_debt' => $pendingTotal,
                ];
            }
        } else {
            $companyDebtSummary = computeCompanyDebtSummary($this->pdo, null);
            $totalUnpaid = $companyDebtSummary['total'];
            $paidThisMonth = Payment::sumPaidThisMonthGlobal($this->pdo);
            $activeContracts = Contract::countActiveGlobal($this->pdo);
            $pendingCount = Payment::countByStatusGlobal($this->pdo, 'pending');
            $overdueCount = Payment::countOverdueByDueDateGlobal($this->pdo);
            $overdueCustomers = [];
            foreach (array_slice($companyDebtSummary['by_customer'] ?? [], 0, 50, true) as $customerId => $row) {
                if ((float) ($row['overdue'] ?? 0) <= 0.009) {
                    continue;
                }
                $overdueCustomers[] = [
                    'id' => $customerId,
                    'first_name' => $row['customer_first_name'] ?? '',
                    'last_name' => $row['customer_last_name'] ?? '',
                    'total_debt' => (float) ($row['overdue'] ?? 0),
                ];
            }
            $pendingCustomers = [];
            foreach (array_slice($companyDebtSummary['by_customer'] ?? [], 0, 50, true) as $customerId => $row) {
                $pendingTotal = (float) ($row['total'] ?? 0) - (float) ($row['overdue'] ?? 0);
                if ($pendingTotal <= 0.009) {
                    continue;
                }
                $pendingCustomers[] = [
                    'id' => $customerId,
                    'first_name' => $row['customer_first_name'] ?? '',
                    'last_name' => $row['customer_last_name'] ?? '',
                    'total_debt' => $pendingTotal,
                ];
            }
        }
        $paidInYear = $this->sumPaidInYear($companyId, $year);
        $occupancy = $this->getOccupancy($companyId);
        $revenueByMonth = $this->getRevenueInPeriod($companyId, $startDate, $endDate);
        $paymentBreakdown = $this->getPaymentBreakdownByMethodInPeriod($companyId, $startDate, $endDate);
        $customerRows = $this->buildCustomerReportRows($companyId, $startDate, $endDate, $customerSegment);
        $customerPaidTotal = 0.0;
        $customerUnpaidTotal = 0.0;
        foreach ($customerRows as $customerRow) {
            if (($customerRow['kind'] ?? '') === 'paid') {
                $customerPaidTotal += (float) ($customerRow['amount'] ?? 0);
            } else {
                $customerUnpaidTotal += (float) ($customerRow['amount'] ?? 0);
            }
        }
        $customerSegmentLabel = $this->customerReportSegmentLabel($customerSegment);
        $exportQuery = array_filter([
            'period_mode' => $periodMode,
            'year' => $periodMode === 'month' ? $year : null,
            'month' => $periodMode === 'month' ? $monthRaw : null,
            'start_date' => $periodMode === 'custom' ? $startDate : null,
            'end_date' => $periodMode === 'custom' ? $endDate : null,
            'musteri' => $customerSegment !== 'all' ? $customerSegment : null,
        ], static fn($v) => $v !== null && $v !== '');
        $csvUrl = reportExportUrl('/raporlar', $exportQuery);
        $pageTitle = 'Raporlar';
        require __DIR__ . '/../../views/reports/index.php';
    }

    /** Doluluk raporu: toplam oda, dolu, boş, doluluk oranı */
    private function getOccupancy(?string $companyId): array
    {
        $sql = 'SELECT COUNT(*) AS total,
                SUM(CASE WHEN r.status = \'occupied\' THEN 1 ELSE 0 END) AS occupied_rooms,
                SUM(CASE WHEN r.status = \'empty\' THEN 1 ELSE 0 END) AS empty_rooms
                FROM rooms r
                INNER JOIN warehouses w ON w.id = r.warehouse_id AND w.deleted_at IS NULL
                WHERE r.deleted_at IS NULL ';
        $params = [];
        if ($companyId) {
            $sql .= ' AND w.company_id = ? ';
            $params[] = $companyId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = (int) ($row['total'] ?? 0);
        $occupied = (int) ($row['occupied_rooms'] ?? 0);
        $empty = (int) ($row['empty_rooms'] ?? 0);
        $rate = $total > 0 ? round(($occupied / $total) * 100, 1) : 0;
        return [
            'total_rooms' => $total,
            'occupied_rooms' => $occupied,
            'empty_rooms' => $empty,
            'occupancy_rate' => $rate,
        ];
    }

    /** Seçilen tarih aralığı için gelir raporu */
    private function getRevenueInPeriod(?string $companyId, string $startDate, string $endDate): array
    {
        $sql = 'SELECT p.id, p.amount, p.paid_at, p.payment_number, c.contract_number
                FROM payments p
                INNER JOIN contracts c ON c.id = p.contract_id AND c.deleted_at IS NULL
                INNER JOIN rooms r ON r.id = c.room_id AND r.deleted_at IS NULL
                INNER JOIN warehouses w ON w.id = r.warehouse_id AND w.deleted_at IS NULL
                WHERE p.deleted_at IS NULL AND p.status = \'paid\'
                AND DATE(p.paid_at) >= ? AND DATE(p.paid_at) <= ? ';
        $params = [$startDate, $endDate];
        if ($companyId) {
            $sql .= ' AND w.company_id = ? ';
            $params[] = $companyId;
        }
        $sql .= ' ORDER BY p.paid_at DESC ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total = array_sum(array_column($payments, 'amount'));
        return [
            'total_revenue' => (float) $total,
            'total_payments' => count($payments),
            'payments' => $payments,
        ];
    }

    /** @deprecated use getRevenueInPeriod */
    private function getRevenueByMonth(?string $companyId, int $year, int $month): array
    {
        $start = $month === 0 ? sprintf('%04d-01-01', $year) : sprintf('%04d-%02d-01', $year, $month);
        $end = $month === 0 ? sprintf('%04d-12-31', $year) : date('Y-m-t', strtotime($start));
        return $this->getRevenueInPeriod($companyId, $start, $end);
    }

    private function sumPaidInYear(?string $companyId, int $year): float
    {
        $sql = 'SELECT COALESCE(SUM(p.amount), 0) FROM payments p
                INNER JOIN contracts c ON c.id = p.contract_id AND c.deleted_at IS NULL
                INNER JOIN rooms r ON r.id = c.room_id AND r.deleted_at IS NULL
                INNER JOIN warehouses w ON w.id = r.warehouse_id AND w.deleted_at IS NULL
                WHERE p.deleted_at IS NULL AND p.status = \'paid\'
                AND YEAR(p.paid_at) = ? ';
        $params = [$year];
        if ($companyId) {
            $sql .= ' AND w.company_id = ? ';
            $params[] = $companyId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }

    /** Banka hesaplarına göre ödemeler raporu */
    public function bankAccountPayments(): void
    {
        Auth::requireStaff();
        $user = Auth::user();
        $companyId = Company::getCompanyIdForUser($this->pdo, $user);
        $bankAccounts = [];
        if ($companyId) {
            $stmt = $this->pdo->prepare('SELECT * FROM bank_accounts WHERE company_id = ? AND deleted_at IS NULL ORDER BY bank_name');
            $stmt->execute([$companyId]);
            $bankAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $this->pdo->query('SELECT * FROM bank_accounts WHERE deleted_at IS NULL ORDER BY bank_name');
            $bankAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        $bankAccountId = isset($_GET['bank_account_id']) ? trim($_GET['bank_account_id']) : '';
        $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : date('Y-m-01');
        $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : date('Y-m-t');
        $search = isset($_GET['q']) ? trim($_GET['q']) : null;
        $search = $search !== '' ? $search : null;
        $paymentMethod = isset($_GET['payment_method']) && in_array($_GET['payment_method'], ['havale', 'kredi_karti'], true) ? $_GET['payment_method'] : null;
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportBankAccountPaymentsCsv($companyId, $bankAccountId ?: null, $startDate, $endDate, $search, $paymentMethod);
        }
        $rows = $this->fetchBankAccountPaymentRows($companyId, $bankAccountId ?: null, $startDate, $endDate, $search, $paymentMethod);
        $expenseRows = $this->safeFetchBankAccountExpenseRows($companyId, $bankAccountId ?: null, $startDate, $endDate, $search);
        $bankBalances = $this->safeComputeBankBalances($companyId, $bankAccounts, $endDate);
        $companyName = $this->resolveCompanyName($companyId);
        $pageTitle = 'Banka Hesaplarına Göre Ödemeler';
        require __DIR__ . '/../../views/reports/bank_accounts.php';
    }

    /** Vadesi gelen ödemeler raporu */
    public function duePaymentsReport(): void
    {
        Auth::requireStaff();
        $user = Auth::user();
        $companyId = Company::getCompanyIdForUser($this->pdo, $user);
        $warehouses = $this->loadReportWarehouses($companyId);
        $pickedMonth = isset($_GET['picker_month']) ? (int) $_GET['picker_month'] : 0;
        if ($pickedMonth >= 1 && $pickedMonth <= 12) {
            $pickedYear = isset($_GET['picker_year']) ? (int) $_GET['picker_year'] : (int) date('Y');
            $startDate = sprintf('%04d-%02d-01', $pickedYear, $pickedMonth);
            $endDate = date('Y-m-t', strtotime($startDate));
        } else {
            $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : date('Y-m-01');
            $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : date('Y-m-t');
        }
        $search = isset($_GET['q']) ? trim($_GET['q']) : null;
        $search = $search !== '' ? $search : null;
        $status = isset($_GET['status']) && in_array($_GET['status'], ['pending', 'overdue', 'paid', 'unpaid', 'early', 'collected'], true) ? $_GET['status'] : null;
        $warehouseId = $this->resolveReportWarehouseId($companyId, $_GET['warehouse_id'] ?? null);
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportDuePaymentsCsv($companyId, $startDate, $endDate, $search, $status, $warehouseId);
        }
        $rows = Payment::findDuePaymentRowsInPeriod($this->pdo, $companyId, $startDate, $endDate, 5000, $search, $status, $warehouseId);
        $totalCount = count($rows);
        $totalSum = array_sum(array_map(static fn($r) => (float) ($r['amount'] ?? 0), $rows));
        $pendingCount = 0;
        $overdueCount = 0;
        $paidCount = 0;
        $unpaidSum = 0.0;
        $paidSum = 0.0;
        $overdueSum = 0.0;
        foreach ($rows as $r) {
            $display = paymentStatusDisplay($r);
            if (($r['status'] ?? '') === 'paid') {
                if (!empty($display['early'])) {
                    continue;
                }
                $paidCount++;
                $paidSum += (float) ($r['amount'] ?? 0);
            } else {
                $unpaidSum += (float) ($r['amount'] ?? 0);
                if ($display['label'] === 'Vadesi geçmiş') {
                    $overdueCount++;
                    $overdueSum += (float) ($r['amount'] ?? 0);
                } elseif (in_array($display['label'], ['Bekliyor', 'Vadesi gelmemiş'], true)) {
                    $pendingCount++;
                }
            }
        }
        $companyName = $this->resolveCompanyName($companyId);
        $statusLabel = duePaymentStatusFilterLabel($status);
        $pageTitle = 'Vadesi Gelen Ödemeler';
        require __DIR__ . '/../../views/reports/due_payments.php';
    }

    /** Erken / peşin ödemeler raporu */
    public function earlyPaymentsReport(): void
    {
        Auth::requireStaff();
        $user = Auth::user();
        $companyId = Company::getCompanyIdForUser($this->pdo, $user);
        $warehouses = $this->loadReportWarehouses($companyId);
        $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : date('Y-m-01', strtotime('-11 months'));
        $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : date('Y-m-t');
        $warehouseId = $this->resolveReportWarehouseId($companyId, $_GET['warehouse_id'] ?? null);
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportEarlyPaymentsCsv($companyId, $startDate, $endDate, $warehouseId);
        }
        $rows = Payment::findEarlyPayments($this->pdo, $companyId, 500, $startDate, $endDate, $warehouseId);
        $prepaidContracts = Payment::findFullyPrepaidContracts($this->pdo, $companyId, 100, $warehouseId);
        $totalCount = Payment::countEarlyPayments($this->pdo, $companyId, $startDate, $endDate, $warehouseId);
        $totalSum = Payment::sumEarlyPayments($this->pdo, $companyId, $startDate, $endDate, $warehouseId);
        $companyName = $this->resolveCompanyName($companyId);
        $pageTitle = 'Erken ve Peşin Ödemeler';
        require __DIR__ . '/../../views/reports/early_payments.php';
    }

    /** Masraflar raporu */
    public function expensesReport(): void
    {
        Auth::requireStaff();
        $user = Auth::user();
        $companyId = Company::getCompanyIdForUser($this->pdo, $user);
        $categories = [];
        $bankAccounts = [];
        $creditCards = [];
        if ($companyId) {
            $categories = $this->safeExpenseCategoriesFindAll($companyId);
            $bankAccounts = BankAccount::findAll($this->pdo, $companyId);
            $creditCards = $this->safeCreditCardsFindAll($companyId);
        }
        $categoryId = isset($_GET['category_id']) ? trim($_GET['category_id']) : '';
        $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : date('Y-m-01');
        $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : date('Y-m-t');
        $paymentSourceType = isset($_GET['payment_source_type']) ? trim($_GET['payment_source_type']) : '';
        $paymentSourceId = isset($_GET['payment_source_id']) ? trim($_GET['payment_source_id']) : '';
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportExpensesCsv($companyId, $categoryId ?: null, $startDate, $endDate, $paymentSourceType ?: null, $paymentSourceId ?: null, $bankAccounts, $creditCards);
        }
        $rows = $this->safeFetchExpenseReportRows($companyId, $categoryId ?: null, $startDate, $endDate, $paymentSourceType ?: null, $paymentSourceId ?: null);
        $totalAmount = array_sum(array_map(fn($r) => (float) ($r['amount'] ?? 0), $rows));
        $byCategory = $this->groupExpensesByCategory($rows);
        $companyName = $this->resolveCompanyName($companyId);
        $pageTitle = 'Masraf Raporu';
        require __DIR__ . '/../../views/reports/expenses.php';
    }

    private function resolveCompanyName(?string $companyId): ?string
    {
        if (!$companyId) {
            return null;
        }
        $company = Company::findOne($this->pdo, $companyId);
        return $company['name'] ?? null;
    }

    /** @return list<array<string, mixed>> */
    private function loadReportWarehouses(?string $companyId): array
    {
        return $companyId
            ? Warehouse::findAll($this->pdo, $companyId)
            : Warehouse::findAll($this->pdo, null);
    }

    private function resolveReportWarehouseId(?string $companyId, mixed $warehouseId): ?string
    {
        $warehouseId = trim((string) ($warehouseId ?? ''));
        if ($warehouseId === '') {
            return null;
        }
        $warehouse = Warehouse::findOne($this->pdo, $warehouseId);
        if (!$warehouse) {
            return null;
        }
        if ($companyId && ($warehouse['company_id'] ?? '') !== $companyId) {
            return null;
        }
        return $warehouseId;
    }

    private function groupExpensesByCategory(array $rows): array
    {
        $groups = [];
        foreach ($rows as $r) {
            $cat = $r['category_name'] ?? 'Diğer';
            if (!isset($groups[$cat])) {
                $groups[$cat] = ['total' => 0, 'count' => 0];
            }
            $groups[$cat]['total'] += (float) ($r['amount'] ?? 0);
            $groups[$cat]['count']++;
        }
        return $groups;
    }

    private function fetchExpenseReportRows(?string $companyId, ?string $categoryId, string $startDate, string $endDate, ?string $paymentSourceType, ?string $paymentSourceId): array
    {
        $sql = 'SELECT e.*, ec.name AS category_name
                FROM expenses e
                INNER JOIN expense_categories ec ON ec.id = e.category_id AND ec.deleted_at IS NULL
                WHERE e.deleted_at IS NULL
                AND e.expense_date >= ? AND e.expense_date <= ? ';
        $params = [$startDate, $endDate];
        if ($companyId) {
            $sql .= ' AND e.company_id = ? ';
            $params[] = $companyId;
        }
        if ($categoryId) {
            $sql .= ' AND e.category_id = ? ';
            $params[] = $categoryId;
        }
        if ($paymentSourceType) {
            $sql .= ' AND e.payment_source_type = ? ';
            $params[] = $paymentSourceType;
        }
        if ($paymentSourceId) {
            $sql .= ' AND e.payment_source_id = ? ';
            $params[] = $paymentSourceId;
        }
        $sql .= ' ORDER BY e.expense_date DESC, e.created_at DESC ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function safeFetchBankAccountExpenseRows(?string $companyId, ?string $bankAccountId, string $startDate, string $endDate, ?string $search = null): array
    {
        try {
            return $this->fetchBankAccountExpenseRows($companyId, $bankAccountId, $startDate, $endDate, $search);
        } catch (Throwable $e) {
            return [];
        }
    }

    private function safeComputeBankBalances(?string $companyId, array $bankAccounts, string $untilDate): array
    {
        try {
            return $this->computeBankBalances($companyId, $bankAccounts, $untilDate);
        } catch (Throwable $e) {
            return array_fill_keys(array_column($bankAccounts, 'id'), 0);
        }
    }

    private function safeFetchExpenseReportRows(?string $companyId, ?string $categoryId, string $startDate, string $endDate, ?string $paymentSourceType, ?string $paymentSourceId): array
    {
        try {
            return $this->fetchExpenseReportRows($companyId, $categoryId, $startDate, $endDate, $paymentSourceType, $paymentSourceId);
        } catch (Throwable $e) {
            return [];
        }
    }

    private function safeExpenseCategoriesFindAll(?string $companyId): array
    {
        try {
            return $companyId ? ExpenseCategory::findAll($this->pdo, $companyId) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function safeCreditCardsFindAll(?string $companyId): array
    {
        try {
            return $companyId ? CreditCard::findAll($this->pdo, $companyId) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function fetchBankAccountExpenseRows(?string $companyId, ?string $bankAccountId, string $startDate, string $endDate, ?string $search = null): array
    {
        $sql = 'SELECT e.id, e.amount, e.expense_date, e.description, e.payment_source_id, ec.name AS category_name
                FROM expenses e
                INNER JOIN expense_categories ec ON ec.id = e.category_id AND ec.deleted_at IS NULL
                WHERE e.deleted_at IS NULL AND e.payment_source_type = \'bank_account\'
                AND e.expense_date >= ? AND e.expense_date <= ? ';
        $params = [$startDate, $endDate];
        if ($companyId) {
            $sql .= ' AND e.company_id = ? ';
            $params[] = $companyId;
        }
        if ($bankAccountId) {
            $sql .= ' AND e.payment_source_id = ? ';
            $params[] = $bankAccountId;
        }
        $search = trim((string) $search);
        if ($search !== '') {
            appendTurkishLikeClause($sql, $params, [
                'e.description',
                'e.notes',
                'ec.name',
            ], $search);
        }
        $sql .= ' ORDER BY e.expense_date DESC ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Her banka hesabı için: açılış + tahsilat - masraflar = bakiye (bitiş tarihine kadar) */
    private function computeBankBalances(?string $companyId, array $bankAccounts, string $untilDate): array
    {
        $result = [];
        foreach ($bankAccounts as $ba) {
            $id = $ba['id'] ?? '';
            $opening = (float) ($ba['opening_balance'] ?? 0);
            $payments = $this->sumPaymentsToBankAccount($companyId, $id, $untilDate);
            $expenses = Expense::sumExpensesFromBankAccount($this->pdo, $id, $untilDate);
            $result[$id] = $opening + $payments - $expenses;
        }
        return $result;
    }

    private function sumPaymentsToBankAccount(?string $companyId, string $bankAccountId, string $untilDate): float
    {
        $sql = 'SELECT COALESCE(SUM(p.amount), 0) FROM payments p
                INNER JOIN contracts c ON c.id = p.contract_id AND c.deleted_at IS NULL
                INNER JOIN rooms r ON r.id = c.room_id AND r.deleted_at IS NULL
                INNER JOIN warehouses w ON w.id = r.warehouse_id AND w.deleted_at IS NULL
                WHERE p.deleted_at IS NULL AND p.status = \'paid\'
                AND p.bank_account_id = ? AND DATE(p.paid_at) <= ? ';
        $params = [$bankAccountId, $untilDate];
        if ($companyId) {
            $sql .= ' AND w.company_id = ? ';
            $params[] = $companyId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }

    /** Ödeme yöntemine göre: Havale (eski nakit dahil), Kredi kartı */
    private function getPaymentBreakdownByMethodInPeriod(?string $companyId, string $startDate, string $endDate): array
    {
        $base = 'FROM payments p
                INNER JOIN contracts c ON c.id = p.contract_id AND c.deleted_at IS NULL
                INNER JOIN rooms r ON r.id = c.room_id AND r.deleted_at IS NULL
                INNER JOIN warehouses w ON w.id = r.warehouse_id AND w.deleted_at IS NULL
                WHERE p.deleted_at IS NULL AND p.status = \'paid\'
                AND DATE(p.paid_at) >= ? AND DATE(p.paid_at) <= ? ';
        $params = [$startDate, $endDate];
        if ($companyId) {
            $base .= ' AND w.company_id = ? ';
            $params[] = $companyId;
        }
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(p.amount), 0) AS t ' . $base . ' AND (p.bank_account_id IS NOT NULL OR LOWER(TRIM(COALESCE(p.payment_method,""))) IN ("havale","bank_transfer","banka","nakit","cash"))');
        $stmt->execute($params);
        $bankTotal = (float) $stmt->fetchColumn();
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(p.amount), 0) AS t ' . $base . ' AND (LOWER(TRIM(COALESCE(p.payment_method,""))) LIKE "%kredi%" OR LOWER(TRIM(COALESCE(p.payment_method,""))) = "credit_card")');
        $stmt->execute($params);
        $creditTotal = (float) $stmt->fetchColumn();
        return [
            'bank' => $bankTotal,
            'credit_card' => $creditTotal,
        ];
    }

    /** @deprecated use getPaymentBreakdownByMethodInPeriod */
    private function getPaymentBreakdownByMethod(?string $companyId, int $year, int $month): array
    {
        $start = $month === 0 ? sprintf('%04d-01-01', $year) : sprintf('%04d-%02d-01', $year, $month);
        $end = $month === 0 ? sprintf('%04d-12-31', $year) : date('Y-m-t', strtotime($start));
        return $this->getPaymentBreakdownByMethodInPeriod($companyId, $start, $end);
    }

    /** Bekleyen veya gecikmiş ödemesi olan müşteriler (isim + borç) */
    private function getCustomersWithPaymentsByStatus(?string $companyId, string $status): array
    {
        $sql = 'SELECT cu.id, cu.first_name, cu.last_name, SUM(p.amount) AS total_debt
                FROM payments p
                INNER JOIN contracts c ON c.id = p.contract_id AND c.deleted_at IS NULL
                INNER JOIN customers cu ON cu.id = c.customer_id AND cu.deleted_at IS NULL
                INNER JOIN rooms r ON r.id = c.room_id AND r.deleted_at IS NULL
                INNER JOIN warehouses w ON w.id = r.warehouse_id AND w.deleted_at IS NULL
                WHERE p.deleted_at IS NULL AND p.status = ? ';
        $params = [$status];
        if ($companyId) {
            $sql .= ' AND w.company_id = ? ';
            $params[] = $companyId;
        }
        $sql .= ' GROUP BY cu.id, cu.first_name, cu.last_name ORDER BY total_debt DESC LIMIT 50';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fetchBankAccountPaymentRows(?string $companyId, ?string $bankAccountId, string $startDate, string $endDate, ?string $search = null, ?string $paymentMethod = null): array
    {
        $sql = 'SELECT p.id, p.payment_number, p.amount, p.paid_at, p.payment_method, p.transaction_id, p.notes,
                       c.contract_number, c.id AS contract_id, cu.first_name AS customer_first_name, cu.last_name AS customer_last_name,
                       ba.bank_name, ba.account_holder_name, ba.id AS bank_account_id
                FROM payments p
                INNER JOIN contracts c ON c.id = p.contract_id AND c.deleted_at IS NULL
                INNER JOIN customers cu ON cu.id = c.customer_id AND cu.deleted_at IS NULL
                LEFT JOIN bank_accounts ba ON ba.id = p.bank_account_id AND ba.deleted_at IS NULL
                INNER JOIN rooms r ON r.id = c.room_id AND r.deleted_at IS NULL
                INNER JOIN warehouses w ON w.id = r.warehouse_id AND w.deleted_at IS NULL
                WHERE p.deleted_at IS NULL AND p.status = \'paid\'
                AND DATE(p.paid_at) >= ? AND DATE(p.paid_at) <= ? ';
        $params = [$startDate, $endDate];
        if ($companyId) {
            $sql .= ' AND w.company_id = ? ';
            $params[] = $companyId;
        }
        if ($bankAccountId) {
            $sql .= ' AND p.bank_account_id = ? ';
            $params[] = $bankAccountId;
        }
        if ($paymentMethod) {
            $sql .= ' AND p.payment_method = ? ';
            $params[] = $paymentMethod;
        }
        $search = trim((string) $search);
        if ($search !== '') {
            appendTurkishLikeClause($sql, $params, [
                'p.payment_number',
                'c.contract_number',
                'cu.first_name',
                'cu.last_name',
                "CONCAT(cu.first_name, ' ', cu.last_name)",
                'p.transaction_id',
                'p.notes',
            ], $search);
        }
        $sql .= ' ORDER BY p.paid_at DESC, ba.bank_name, p.payment_number ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function customerReportSegment(mixed $value): string
    {
        $value = trim((string) $value);
        return in_array($value, ['all', 'paid', 'unpaid'], true) ? $value : 'all';
    }

    private function customerReportSegmentLabel(string $segment): string
    {
        return match ($segment) {
            'paid' => 'Ödeme yapanlar',
            'unpaid' => 'Ödeme yapmayanlar',
            default => 'Tüm Müşteriler',
        };
    }

    /**
     * Seçilen dönemde vadesi gelen müşteriler (o ay tahsil edilecekler).
     *
     * @return list<array<string, mixed>>
     */
    private function buildCustomerReportRows(?string $companyId, string $startDate, string $endDate, string $segment): array
    {
        $status = match ($segment) {
            'paid' => 'collected',
            'unpaid' => 'unpaid',
            default => null,
        };
        $rows = [];
        foreach (Payment::findDuePaymentRowsInPeriod($this->pdo, $companyId, $startDate, $endDate, 5000, null, $status) as $r) {
            $isPaid = ($r['status'] ?? '') === 'paid';
            $rows[] = [
                'kind' => $isPaid ? 'paid' : 'unpaid',
                'customer_id' => $r['customer_id'] ?? '',
                'name' => trim(($r['customer_first_name'] ?? '') . ' ' . ($r['customer_last_name'] ?? '')),
                'phone' => $r['customer_phone'] ?? '',
                'contract_number' => $r['contract_number'] ?? '',
                'location' => trim(($r['warehouse_name'] ?? '') . ' / ' . ($r['room_number'] ?? ''), ' /'),
                'date' => $r['due_date'] ?? null,
                'paid_at' => $r['paid_at'] ?? null,
                'status' => $isPaid ? 'Ödeme yaptı' : 'Ödeme alınacak',
                'amount' => (float) ($r['amount'] ?? 0),
                'method' => $r['payment_method'] ?? '',
            ];
        }
        usort($rows, static function (array $a, array $b): int {
            $aUnpaid = ($a['kind'] ?? '') === 'unpaid' ? 0 : 1;
            $bUnpaid = ($b['kind'] ?? '') === 'unpaid' ? 0 : 1;
            if ($aUnpaid !== $bUnpaid) {
                return $aUnpaid <=> $bUnpaid;
            }
            $byDate = strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? ''));
            if ($byDate !== 0) {
                return $byDate;
            }
            return strcasecmp((string) $a['name'], (string) $b['name']);
        });
        return $rows;
    }

    private function exportIndexCsv(?string $companyId, string $startDate, string $endDate, string $customerSegment = 'all'): never
    {
        $customerRows = $this->buildCustomerReportRows($companyId, $startDate, $endDate, $customerSegment);
        $rows = [];
        $paidTotal = 0.0;
        $unpaidTotal = 0.0;
        foreach ($customerRows as $r) {
            $amount = (float) ($r['amount'] ?? 0);
            if (($r['kind'] ?? '') === 'paid') {
                $paidTotal += $amount;
            } else {
                $unpaidTotal += $amount;
            }
            $rows[] = [
                $r['name'] ?? '',
                $r['phone'] ?? '',
                $r['contract_number'] ?? '',
                $r['location'] ?? '',
                !empty($r['date']) ? date('d.m.Y', strtotime((string) $r['date'])) : '',
                $r['status'] ?? '',
                number_format($amount, 2, ',', '.'),
                !empty($r['paid_at']) ? date('d.m.Y', strtotime((string) $r['paid_at'])) : '',
                $r['method'] ?? '',
            ];
        }
        $segmentLabel = $this->customerReportSegmentLabel($customerSegment);
        $periodLabel = date('d.m.Y', strtotime($startDate)) . ' – ' . date('d.m.Y', strtotime($endDate));
        $customerCount = count(array_unique(array_filter(array_column($customerRows, 'customer_id'))));
        $slug = $customerSegment === 'paid' ? 'odeme-yapanlar' : ($customerSegment === 'unpaid' ? 'odeme-alinacaklar' : 'odemesi-gelenler');
        $companyName = $this->resolveCompanyName($companyId) ?? 'DepoPazar';
        streamHtmlExcelReport(
            'raporlar-' . $slug . '-' . $startDate . '-' . $endDate . '.xls',
            $periodLabel . ' — Ödemesi Gelen Müşteriler',
            [
                $companyName,
                'Dönem: ' . $periodLabel,
                'Liste: ' . $segmentLabel,
                'Oluşturulma: ' . date('d.m.Y H:i'),
            ],
            ['Müşteri', 'Telefon', 'Sözleşme', 'Depo/Oda', 'Vade', 'Durum', 'Tutar (₺)', 'Tahsilat', 'Yöntem'],
            $rows,
            [
                'Müşteri: ' . $customerCount . ' · Kayıt: ' . count($rows),
                'Tahsil edilen: ' . number_format($paidTotal, 2, ',', '.') . ' ₺ · Tahsil edilecek: ' . number_format($unpaidTotal, 2, ',', '.') . ' ₺',
            ]
        );
    }

    private function exportDuePaymentsCsv(?string $companyId, string $startDate, string $endDate, ?string $search, ?string $status, ?string $warehouseId = null): never
    {
        $rows = Payment::findDuePaymentRowsInPeriod($this->pdo, $companyId, $startDate, $endDate, 5000, $search, $status, $warehouseId);
        $companyName = 'DepoPazar';
        if ($companyId) {
            $company = Company::findOne($this->pdo, $companyId);
            $companyName = $company['name'] ?? $companyName;
        }
        $csvRows = [];
        $pendingCount = 0;
        $overdueCount = 0;
        $paidCount = 0;
        $totalSum = 0.0;
        foreach ($rows as $r) {
            $name = trim(($r['customer_first_name'] ?? '') . ' ' . ($r['customer_last_name'] ?? ''));
            $dStatus = paymentStatusDisplay($r);
            $amount = (float) ($r['amount'] ?? 0);
            $totalSum += $amount;
            if (($r['status'] ?? '') === 'paid') {
                $paidCount++;
            } elseif ($dStatus['label'] === 'Vadesi geçmiş') {
                $overdueCount++;
            } else {
                $pendingCount++;
            }
            $csvRows[] = [
                $r['payment_number'] ?? '',
                $name,
                $r['customer_phone'] ?? '',
                $r['contract_number'] ?? '',
                $r['warehouse_name'] ?? '',
                $r['room_number'] ?? '',
                number_format($amount, 2, ',', '.'),
                !empty($r['due_date']) ? date('d.m.Y', strtotime($r['due_date'])) : '',
                $dStatus['label'] ?? '',
                !empty($r['paid_at']) ? date('d.m.Y H:i', strtotime($r['paid_at'])) : '',
                $r['payment_method'] ?? '',
            ];
        }
        $meta = [
            $companyName,
            'Dönem: ' . date('d.m.Y', strtotime($startDate)) . ' – ' . date('d.m.Y', strtotime($endDate)),
            'Durum filtresi: ' . duePaymentStatusFilterLabel($status),
            'Oluşturulma: ' . date('d.m.Y H:i'),
        ];
        if ($search) {
            $meta[] = 'Arama: ' . $search;
        }
        if ($warehouseId) {
            $warehouse = Warehouse::findOne($this->pdo, $warehouseId);
            if ($warehouse) {
                $meta[] = 'Depo: ' . ($warehouse['name'] ?? '');
            }
        }
        $summary = [
            'Toplam kayıt: ' . count($rows) . ' · Toplam tutar: ' . number_format($totalSum, 2, ',', '.') . ' ₺',
            'Bekleyen: ' . $pendingCount . ' · Vadesi geçmiş: ' . $overdueCount . ' · Ödenmiş: ' . $paidCount,
        ];
        streamHtmlExcelReport(
            'vadesi-gelen-' . $startDate . '-' . $endDate . '.xls',
            'Vadesi Gelen Ödemeler Raporu',
            $meta,
            ['Ödeme No', 'Müşteri', 'Telefon', 'Sözleşme', 'Depo', 'Oda', 'Tutar (₺)', 'Vade', 'Durum', 'Tahsilat', 'Yöntem'],
            $csvRows,
            $summary
        );
    }

    private function exportEarlyPaymentsCsv(?string $companyId, string $startDate, string $endDate, ?string $warehouseId = null): never
    {
        $rows = Payment::findEarlyPayments($this->pdo, $companyId, 5000, $startDate, $endDate, $warehouseId);
        $prepaid = Payment::findFullyPrepaidContracts($this->pdo, $companyId, 500, $warehouseId);
        $csvRows = [];
        foreach ($prepaid as $c) {
            $name = trim(($c['customer_first_name'] ?? '') . ' ' . ($c['customer_last_name'] ?? ''));
            $csvRows[] = [
                'Peşin sözleşme',
                '',
                $name,
                $c['contract_number'] ?? '',
                ($c['warehouse_name'] ?? '') . ' / ' . ($c['room_number'] ?? ''),
                number_format((float) ($c['total_paid'] ?? 0), 2, ',', '.'),
                !empty($c['first_paid_at']) ? date('d.m.Y H:i', strtotime($c['first_paid_at'])) : '',
                !empty($c['last_due_date']) ? date('d.m.Y', strtotime($c['last_due_date'])) : '',
                (int) ($c['early_payment_count'] ?? 0) . ' erken taksit',
            ];
        }
        foreach ($rows as $r) {
            $name = trim(($r['customer_first_name'] ?? '') . ' ' . ($r['customer_last_name'] ?? ''));
            $csvRows[] = [
                'Erken ödeme',
                $r['payment_number'] ?? '',
                $name,
                $r['contract_number'] ?? '',
                '',
                number_format((float) ($r['amount'] ?? 0), 2, ',', '.'),
                !empty($r['paid_at']) ? date('d.m.Y H:i', strtotime($r['paid_at'])) : '',
                !empty($r['due_date']) ? date('d.m.Y', strtotime($r['due_date'])) : '',
                (int) ($r['days_early'] ?? paymentDaysEarly($r)) . ' gün erken',
            ];
        }
        streamHtmlExcelReport(
            'erken-odemeler-' . $startDate . '-' . $endDate . '.xls',
            'Erken ve Peşin Ödemeler',
            [
                $this->resolveCompanyName($companyId) ?? 'DepoPazar',
                'Dönem: ' . date('d.m.Y', strtotime($startDate)) . ' – ' . date('d.m.Y', strtotime($endDate)),
                'Kayıt: ' . count($csvRows),
            ],
            ['Tür', 'Ödeme No', 'Müşteri', 'Sözleşme', 'Depo/Oda', 'Tutar (₺)', 'Tahsilat', 'Vade', 'Not'],
            $csvRows,
            ['Toplam kayıt: ' . count($csvRows)]
        );
    }

    private function exportBankAccountPaymentsCsv(?string $companyId, ?string $bankAccountId, string $startDate, string $endDate, ?string $search, ?string $paymentMethod): never
    {
        $rows = $this->fetchBankAccountPaymentRows($companyId, $bankAccountId, $startDate, $endDate, $search, $paymentMethod);
        $csvRows = [];
        foreach ($rows as $r) {
            $csvRows[] = [
                $r['payment_number'] ?? '',
                !empty($r['paid_at']) ? date('d.m.Y H:i', strtotime($r['paid_at'])) : '',
                $r['bank_name'] ?? '',
                $r['contract_number'] ?? '',
                trim(($r['customer_first_name'] ?? '') . ' ' . ($r['customer_last_name'] ?? '')),
                number_format((float) ($r['amount'] ?? 0), 2, ',', '.'),
                $r['payment_method'] ?? '',
                $r['transaction_id'] ?? '',
            ];
        }
        $total = 0.0;
        foreach ($rows as $r) {
            $total += (float) ($r['amount'] ?? 0);
        }
        streamHtmlExcelReport(
            'banka-odemeleri-' . $startDate . '-' . $endDate . '.xls',
            'Banka Hesaplarına Göre Ödemeler',
            [
                $this->resolveCompanyName($companyId) ?? 'DepoPazar',
                'Dönem: ' . date('d.m.Y', strtotime($startDate)) . ' – ' . date('d.m.Y', strtotime($endDate)),
                'Kayıt: ' . count($csvRows),
            ],
            ['Ödeme No', 'Tarih', 'Banka', 'Sözleşme', 'Müşteri', 'Tutar (₺)', 'Yöntem', 'İşlem No'],
            $csvRows,
            ['Toplam tahsilat: ' . number_format($total, 2, ',', '.') . ' ₺']
        );
    }

    private function exportExpensesCsv(?string $companyId, ?string $categoryId, string $startDate, string $endDate, ?string $paymentSourceType, ?string $paymentSourceId, array $bankAccounts, array $creditCards): never
    {
        $rows = $this->safeFetchExpenseReportRows($companyId, $categoryId, $startDate, $endDate, $paymentSourceType, $paymentSourceId);
        $csvRows = [];
        foreach ($rows as $r) {
            $source = '—';
            $type = $r['payment_source_type'] ?? 'bank_account';
            $id = $r['payment_source_id'] ?? '';
            if ($type === 'bank_account') {
                foreach ($bankAccounts as $ba) {
                    if (($ba['id'] ?? '') === $id) {
                        $source = ($ba['bank_name'] ?? '') . ' - ' . ($ba['account_holder_name'] ?? '');
                        break;
                    }
                }
            } else {
                foreach ($creditCards as $cc) {
                    if (($cc['id'] ?? '') === $id) {
                        $source = CreditCard::getDisplayName($cc);
                        break;
                    }
                }
            }
            $csvRows[] = [
                !empty($r['expense_date']) ? date('d.m.Y', strtotime($r['expense_date'])) : '',
                $r['category_name'] ?? '',
                $r['description'] ?? '',
                $source,
                number_format((float) ($r['amount'] ?? 0), 2, ',', '.'),
            ];
        }
        $total = 0.0;
        foreach ($rows as $r) {
            $total += (float) ($r['amount'] ?? 0);
        }
        streamHtmlExcelReport(
            'masraflar-' . $startDate . '-' . $endDate . '.xls',
            'Masraf Raporu',
            [
                $this->resolveCompanyName($companyId) ?? 'DepoPazar',
                'Dönem: ' . date('d.m.Y', strtotime($startDate)) . ' – ' . date('d.m.Y', strtotime($endDate)),
                'Kayıt: ' . count($csvRows),
            ],
            ['Tarih', 'Kategori', 'Açıklama', 'Ödeme Kaynağı', 'Tutar (₺)'],
            $csvRows,
            ['Toplam masraf: ' . number_format($total, 2, ',', '.') . ' ₺']
        );
    }
}
