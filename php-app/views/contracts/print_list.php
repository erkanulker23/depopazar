<?php
$currentPage = $currentPage ?? 'girisler';
$contracts = $contracts ?? [];
$contractDebt = $contractDebt ?? [];
$filterTags = $filterTags ?? [];
$listQuery = $listQuery ?? '';
$companyName = $companyName ?? null;
$activeCount = $activeCount ?? 0;
$inactiveCount = $inactiveCount ?? 0;
$overdueCount = $overdueCount ?? 0;
$unpaidCount = $unpaidCount ?? 0;
$q = $q ?? '';
$durum = $durum ?? '';
$borc = $borc ?? '';
$backUrl = '/girisler' . ($listQuery !== '' ? '?' . $listQuery : '');
$filterText = $filterTags !== [] ? implode(' · ', $filterTags) : 'Tüm sözleşmeler';
$hasPrintFilters = $filterTags !== [];
$printButtonLabel = $hasPrintFilters
    ? ('Filtrelenenleri yazdır (' . count($contracts) . ')')
    : ('Tümünü yazdır (' . count($contracts) . ')');
if (!function_exists('fmtMoneyPrint')) {
    function fmtMoneyPrint($n): string
    {
        return number_format((float) $n, 2, ',', '.') . ' ₺';
    }
}
ob_start();
?>
<div class="mb-6 screen-only">
    <nav class="text-sm text-gray-500 dark:text-gray-400 mb-2">
        <a href="<?= htmlspecialchars($backUrl) ?>" class="text-emerald-600 dark:text-emerald-400 hover:underline">Tüm Girişler</a>
        <span class="mx-1">/</span>
        <span class="text-gray-700 dark:text-gray-300">Yazdır / PDF</span>
    </nav>
    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white mb-1">Sözleşme listesi</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($filterText) ?> · <?= count($contracts) ?> sözleşme</p>
</div>

<form method="get" action="/girisler/yazdir" id="contractPrintFilterForm" class="screen-only mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <div>
        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase mb-1" for="print_q">Ara</label>
        <input type="search" name="q" id="print_q" value="<?= htmlspecialchars($q) ?>" placeholder="Sözleşme no, müşteri, oda..." class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 min-h-[44px]">
    </div>
    <div>
        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase mb-1" for="print_durum">Durum</label>
        <select name="durum" id="print_durum" class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 min-h-[44px]">
            <option value="">Tüm durumlar</option>
            <option value="active" <?= $durum === 'active' ? 'selected' : '' ?>>Aktif</option>
            <option value="inactive" <?= $durum === 'inactive' ? 'selected' : '' ?>>Sonlandırılanlar</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase mb-1" for="print_borc">Borç</label>
        <select name="borc" id="print_borc" class="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 min-h-[44px]">
            <option value="">Tümü</option>
            <option value="with_debt" <?= $borc === 'with_debt' ? 'selected' : '' ?>>Borcu olanlar</option>
            <option value="no_debt" <?= $borc === 'no_debt' ? 'selected' : '' ?>>Borcu olmayanlar</option>
        </select>
    </div>
    <div class="flex items-end gap-2">
        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Filtrele</button>
        <a href="/girisler/yazdir" class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">Tümü</a>
    </div>
</form>

<?php
$csvUrl = null;
require __DIR__ . '/../partials/report_export_toolbar.php';
?>
<script>
(function () {
    var toolbarBtn = document.querySelector('.no-print button[onclick="printReport()"]');
    if (toolbarBtn) {
        toolbarBtn.removeAttribute('onclick');
        toolbarBtn.id = 'contractPrintBtn';
        toolbarBtn.innerHTML = '<i class="bi bi-printer"></i> <?= htmlspecialchars($printButtonLabel, ENT_QUOTES) ?>';
    }
    <?php if ($hasPrintFilters): ?>
    if (toolbarBtn && toolbarBtn.parentNode) {
        var hint = document.createElement('p');
        hint.className = 'text-sm text-gray-500 dark:text-gray-400 w-full sm:w-auto';
        hint.textContent = 'Yalnızca: <?= htmlspecialchars($filterText, ENT_QUOTES) ?>';
        toolbarBtn.parentNode.appendChild(hint);
    }
    <?php endif; ?>

    function buildFilterQuery() {
        var form = document.getElementById('contractPrintFilterForm');
        if (!form) return '';
        var data = new FormData(form);
        var params = new URLSearchParams();
        data.forEach(function (value, key) {
            value = String(value || '').trim();
            if (value !== '') params.set(key, value);
        });
        return params.toString();
    }
    function currentQuery() {
        var params = new URLSearchParams(window.location.search);
        var clean = new URLSearchParams();
        ['q', 'durum', 'borc'].forEach(function (key) {
            var v = params.get(key);
            if (v !== null && String(v).trim() !== '') clean.set(key, v);
        });
        return clean.toString();
    }
    function runPrint() {
        if (typeof printReport === 'function') printReport();
        else window.print();
    }
    function printWithCurrentFilters() {
        var next = buildFilterQuery();
        var cur = currentQuery();
        if (next !== cur) {
            window.location.href = '/girisler/yazdir' + (next ? ('?' + next + '&autoprint=1') : '?autoprint=1');
            return;
        }
        runPrint();
    }
    if (toolbarBtn) toolbarBtn.addEventListener('click', printWithCurrentFilters);
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        var url = new URL(window.location.href);
        url.searchParams.delete('autoprint');
        window.history.replaceState({}, '', url.pathname + (url.searchParams.toString() ? '?' + url.searchParams.toString() : ''));
        setTimeout(runPrint, 400);
    }
})();
</script>

<div id="report-content">
<?php
$printTitle = 'Sözleşme listesi';
$printMeta = [
    ['label' => 'Filtre', 'value' => $filterText],
    ['label' => 'Kayıt', 'value' => (string) count($contracts)],
];
$printSummary = [
    'headers' => ['Toplam', 'Aktif', 'Sonlandı', 'Gecikmiş', 'Ödenmedi'],
    'values' => [
        (string) count($contracts),
        (string) $activeCount,
        (string) $inactiveCount,
        (string) $overdueCount,
        (string) $unpaidCount,
    ],
];
require __DIR__ . '/../partials/report_print_header.php';
?>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-x-auto report-print-table-wrap">
        <?php if ($contracts === []): ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">Filtreye uygun sözleşme yok.</div>
        <?php else: ?>
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600 text-sm report-data-table">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Sözleşme No</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Müşteri</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Telefon</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Depo / Oda</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Kayıt</th>
                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase">Aylık</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Durum</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-600">
                <?php foreach ($contracts as $c):
                    $name = trim(($c['customer_first_name'] ?? '') . ' ' . ($c['customer_last_name'] ?? ''));
                    $place = trim(($c['warehouse_name'] ?? '') . ' / ' . ($c['room_number'] ?? ''), ' /');
                    $debt = $contractDebt[$c['id'] ?? ''] ?? ['overdue' => 0, 'pending' => 0];
                    $statusParts = [];
                    if (!empty($c['is_active'])) {
                        $statusParts[] = 'Aktif';
                        if (($debt['overdue'] ?? 0) > 0) {
                            $statusParts[] = 'Gecikmiş';
                        } elseif (($debt['pending'] ?? 0) > 0) {
                            $statusParts[] = 'Ödenmedi';
                        }
                    } else {
                        $statusParts[] = 'Sonlandı';
                    }
                ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white"><?= htmlspecialchars($c['contract_number'] ?? '-') ?></td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?= htmlspecialchars($name !== '' ? $name : '-') ?></td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?= htmlspecialchars(($c['customer_phone'] ?? '') !== '' ? $c['customer_phone'] : '–') ?></td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?= htmlspecialchars($place !== '' ? $place : '-') ?></td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?= !empty($c['created_at']) ? date('d.m.Y', strtotime($c['created_at'])) : '-' ?></td>
                    <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-white"><?= fmtMoneyPrint($c['monthly_price'] ?? 0) ?></td>
                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300"><?= htmlspecialchars(implode(' · ', $statusParts)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="print-only">
                <tr>
                    <td colspan="7" class="px-4 py-3 font-bold">
                        Filtre: <?= htmlspecialchars($filterText) ?>
                        · Toplam <?= count($contracts) ?> sözleşme
                        · Aktif <?= (int) $activeCount ?>
                        · Sonlandı <?= (int) $inactiveCount ?>
                        · Gecikmiş <?= (int) $overdueCount ?>
                        · Ödenmedi <?= (int) $unpaidCount ?>
                    </td>
                </tr>
            </tfoot>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
