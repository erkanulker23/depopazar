<?php
$currentPage = $currentPage ?? 'musteriler';
$customers = $customers ?? [];
$debtFilter = $debtFilter ?? null;
$filterTags = $filterTags ?? [];
$listQuery = $listQuery ?? '';
$backUrl = '/musteriler' . ($listQuery !== '' ? '?' . $listQuery : '');
$debtTotal = 0.0;
foreach ($customers as $c) {
    if ($debtFilter === 'overdue') {
        $debtTotal += (float) ($c['overdue_debt_total'] ?? 0);
    } elseif ($debtFilter === 'unpaid') {
        $debtTotal += (float) ($c['unpaid_debt_total'] ?? 0);
    }
}
$filterText = $filterTags !== [] ? implode(' · ', $filterTags) : 'Tüm müşteriler';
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
                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Gecikmiş borç</th>
                    <?php elseif ($debtFilter === 'unpaid'): ?>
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
                    <td class="px-4 py-3 text-right font-semibold text-red-700 dark:text-red-400"><?= number_format((float) ($c['overdue_debt_total'] ?? 0), 2, ',', '.') ?> ₺</td>
                    <?php elseif ($debtFilter === 'unpaid'): ?>
                    <td class="px-4 py-3 text-right font-semibold text-amber-700 dark:text-amber-400"><?= number_format((float) ($c['unpaid_debt_total'] ?? 0), 2, ',', '.') ?> ₺</td>
                    <?php endif; ?>
                    <td class="px-4 py-3"><?= !empty($c['is_active']) ? 'Aktif' : 'Pasif' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($debtFilter !== null): ?>
            <tfoot>
                <tr>
                    <td colspan="4" class="px-4 py-3 text-right font-bold">Toplam</td>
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
