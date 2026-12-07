<?php
$currentPage = $currentPage ?? 'musteriler';
$customers = $customers ?? [];
$debtFilter = $debtFilter ?? null;
$filterTags = $filterTags ?? [];
$listQuery = $listQuery ?? '';
$backUrl = '/musteriler' . ($listQuery !== '' ? '?' . $listQuery : '');
$debtTotal = 0.0;
$lateContractTotal = 0;
foreach ($customers as $c) {
    if ($debtFilter === 'overdue') {
        $debtTotal += (float) ($c['overdue_debt_total'] ?? 0);
        $lateContractTotal += (int) ($c['overdue_contract_count'] ?? 0);
    } elseif ($debtFilter === 'unpaid') {
        $debtTotal += (float) ($c['unpaid_debt_total'] ?? 0);
        $lateContractTotal += (int) ($c['unpaid_contract_count'] ?? 0);
    }
}
$filterText = $filterTags !== [] ? implode(' · ', $filterTags) : 'Tüm müşteriler';
$q = $q ?? '';
$inDepo = $inDepo ?? '';
$warehouseId = $warehouseId ?? '';
$borc = $borc ?? ($debtFilter ?? '');
$tekrarlayan = $tekrarlayan ?? false;
$warehouses = $warehouses ?? [];
ob_start();
?>
<div class="mb-6 screen-only">
    <nav class="text-sm text-gray-500 dark:text-gray-400 mb-2">
        <a href="<?= htmlspecialchars($backUrl) ?>" class="text-emerald-600 dark:text-emerald-400 hover:underline">Müşteriler</a>
        <span class="mx-1">/</span>
        <span class="text-gray-700 dark:text-gray-300">Yazdır / PDF</span>
    </nav>
    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white mb-1">Müşteri listesi</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($filterText) ?> · <?= count($customers) ?> müşteri</p>
</div>

<form method="get" action="/musteriler/yazdir" class="screen-only mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
    <div>
        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase mb-1" for="print_q">Ara</label>
        <input type="search" name="q" id="print_q" value="<?= htmlspecialchars($q) ?>" placeholder="Ad, telefon, not" class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 min-h-[44px]">
    </div>
    <div>
        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase mb-1" for="print_borc">Borç</label>
        <select name="borc" id="print_borc" class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 min-h-[44px]">
            <option value="">Tüm müşteriler</option>
            <option value="overdue" <?= $borc === 'overdue' ? 'selected' : '' ?>>Vadesi geçmiş borcu olan</option>
            <option value="unpaid" <?= $borc === 'unpaid' ? 'selected' : '' ?>>Ödenmemiş borcu olan</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase mb-1" for="print_in_depo">Depo durumu</label>
        <select name="in_depo" id="print_in_depo" class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 min-h-[44px]">
            <option value="">Tümü</option>
            <option value="yes" <?= $inDepo === 'yes' ? 'selected' : '' ?>>Depoda olan</option>
            <option value="no" <?= $inDepo === 'no' ? 'selected' : '' ?>>Depoda olmayan</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase mb-1" for="print_warehouse">Depo</label>
        <select name="warehouse_id" id="print_warehouse" class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 min-h-[44px]">
            <option value="">Tüm depolar</option>
            <?php foreach ($warehouses as $wh): ?>
                <option value="<?= htmlspecialchars($wh['id'] ?? '') ?>" <?= $warehouseId === ($wh['id'] ?? '') ? 'selected' : '' ?>><?= htmlspecialchars($wh['name'] ?? '') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase mb-1" for="print_tekrar">Tekrarlayan</label>
        <select name="tekrarlayan" id="print_tekrar" class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 min-h-[44px]">
            <option value="">Tümü</option>
            <option value="1" <?= $tekrarlayan ? 'selected' : '' ?>>Yalnızca tekrarlayan</option>
        </select>
    </div>
    <div class="flex items-end">
        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Filtrele</button>
    </div>
</form>

<?php
$csvUrl = null;
require __DIR__ . '/../partials/report_export_toolbar.php';
?>

<div id="report-content">
<?php
$printTitle = 'Müşteri listesi';
$printMeta = [
    ['label' => 'Filtre', 'value' => $filterText],
    ['label' => 'Kayıt', 'value' => (string) count($customers)],
];
if ($debtFilter !== null) {
    $printMeta[] = ['label' => 'Toplam borç', 'value' => number_format($debtTotal, 2, ',', '.') . ' ₺'];
}
require __DIR__ . '/../partials/report_print_header.php';
?>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-x-auto report-print-table-wrap">
        <?php if ($customers === []): ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">Filtreye uygun müşteri yok.</div>
        <?php else: ?>
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600 text-sm report-data-table">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Ad Soyad</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Telefon</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Sözleşme</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Depo / Oda</th>
                    <?php if ($debtFilter === 'overdue'): ?>
                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Geciken sözleşme</th>
                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Gecikmiş borç</th>
                    <?php elseif ($debtFilter === 'unpaid'): ?>
                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Borçlu sözleşme</th>
                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Ödenmemiş borç</th>
                    <?php endif; ?>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Durum</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-600">
                <?php foreach ($customers as $c):
                    $name = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
                    $place = trim(($c['primary_warehouse_name'] ?? '') . ' / ' . ($c['primary_room_number'] ?? ''), ' /');
                ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white"><?= htmlspecialchars($name) ?></td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?= htmlspecialchars($c['phone'] ?? '–') ?></td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?= htmlspecialchars($c['primary_contract_number'] ?? '–') ?></td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?= htmlspecialchars($place !== '' ? $place : '–') ?></td>
                    <?php if ($debtFilter === 'overdue'): ?>
                    <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-white"><?= (int) ($c['overdue_contract_count'] ?? 0) ?></td>
                    <td class="px-4 py-3 text-right font-semibold text-red-700 dark:text-red-400"><?= number_format((float) ($c['overdue_debt_total'] ?? 0), 2, ',', '.') ?> ₺<span class="block text-xs font-normal text-gray-500"><?= (int) ($c['overdue_payment_count'] ?? 0) ?> ödeme</span></td>
                    <?php elseif ($debtFilter === 'unpaid'): ?>
                    <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-white"><?= (int) ($c['unpaid_contract_count'] ?? 0) ?></td>
                    <td class="px-4 py-3 text-right font-semibold text-amber-700 dark:text-amber-400"><?= number_format((float) ($c['unpaid_debt_total'] ?? 0), 2, ',', '.') ?> ₺<span class="block text-xs font-normal text-gray-500"><?= (int) ($c['unpaid_payment_count'] ?? 0) ?> ödeme</span></td>
                    <?php endif; ?>
                    <td class="px-4 py-3"><?= !empty($c['is_active']) ? 'Aktif' : 'Pasif' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($debtFilter !== null): ?>
            <tfoot>
                <tr>
                    <td colspan="4" class="px-4 py-3 text-right font-bold">Toplam</td>
                    <td class="px-4 py-3 text-right font-bold"><?= (int) $lateContractTotal ?></td>
                    <td class="px-4 py-3 text-right font-bold"><?= number_format($debtTotal, 2, ',', '.') ?> ₺</td>
                    <td></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
