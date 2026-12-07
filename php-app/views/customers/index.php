<?php
$currentPage = 'musteriler';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$inDepo = isset($_GET['in_depo']) && in_array($_GET['in_depo'], ['yes', 'no'], true) ? $_GET['in_depo'] : '';
$warehouseId = isset($_GET['warehouse_id']) ? trim($_GET['warehouse_id']) : '';
$debtFilter = $debtFilter ?? null;
$borc = $debtFilter ?? '';
$warehouses = $warehouses ?? [];
$customers = $customers ?? [];
$customersTotal = $customersTotal ?? 0;
$customersWithContractTotal = $customersWithContractTotal ?? 0;
$duplicateFullNames = $duplicateFullNames ?? [];
$tekrarlayan = isset($_GET['tekrarlayan']) && $_GET['tekrarlayan'] === '1';
$borcQuery = array_key_exists('borc', $_GET)
    ? ($borc !== '' ? $borc : '')
    : ($borc !== '' ? $borc : null);
$filterQuery = http_build_query(array_filter([
    'q' => $q !== '' ? $q : null,
    'in_depo' => $inDepo !== '' ? $inDepo : null,
    'warehouse_id' => $warehouseId !== '' ? $warehouseId : null,
    'borc' => $borcQuery,
    'tekrarlayan' => $tekrarlayan ? '1' : null,
], fn($v) => $v !== null && $v !== ''));
$hasActiveFilters = $q !== '' || $inDepo !== '' || $warehouseId !== '' || array_key_exists('borc', $_GET) || $tekrarlayan;
$activeFilterTags = [];
if ($q !== '') $activeFilterTags[] = 'Arama: ' . $q;
if ($inDepo === 'yes') $activeFilterTags[] = 'Depoda olan';
elseif ($inDepo === 'no') $activeFilterTags[] = 'Depoda olmayan';
if ($warehouseId !== '') {
    foreach ($warehouses as $wh) {
        if (($wh['id'] ?? '') === $warehouseId) {
            $activeFilterTags[] = 'Depo: ' . ($wh['name'] ?? '');
            break;
        }
    }
}
if ($borc === 'overdue') $activeFilterTags[] = 'Vadesi geçmiş borcu olan';
elseif ($borc === 'unpaid') $activeFilterTags[] = 'Ödenmemiş borcu olan';
if ($tekrarlayan) $activeFilterTags[] = 'Tekrarlayan müşteriler';
$tableColspan = $debtFilter !== null ? 10 : 9;
ob_start();
?>
<div class="mb-6">
    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white mb-1">Müşteriler</h1>
    <p class="text-sm text-gray-600 dark:text-gray-400 flex flex-wrap items-center gap-x-2 gap-y-1">
        <span class="font-semibold text-emerald-700 dark:text-emerald-400"><?= number_format((int) $customersTotal, 0, ',', '.') ?> müşteri</span>
        <span class="text-gray-400 dark:text-gray-500" aria-hidden="true">·</span>
        <span class="font-semibold text-gray-700 dark:text-gray-300"><?= number_format((int) $customersWithContractTotal, 0, ',', '.') ?> sözleşmeli müşteri</span>
    </p>
</div>

<div class="page-toolbar flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
    <?php
    $filterModalId = 'customerFilterModal';
    $filterClearUrl = '/musteriler?borc=';
    require __DIR__ . '/../partials/page_filter_trigger.php';
    ?>
    <div class="page-toolbar-actions">
        <button type="submit" id="bulkDeleteBtn" form="bulkDeleteForm" class="btn-touch hidden inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-red-300 dark:border-red-700 bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 text-sm font-medium hover:bg-red-100 dark:hover:bg-red-900/40">
            <i class="bi bi-trash"></i> Seçilenleri sil
        </button>
        <a href="/musteriler/excel-disari-aktar<?= $filterQuery !== '' ? '?' . $filterQuery : '' ?>" class="btn-touch inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
            <i class="bi bi-file-earmark-excel"></i> Excel Dışa Aktar
        </a>
        <a href="/musteriler/yazdir<?= $filterQuery !== '' ? '?' . $filterQuery : '' ?>" class="btn-touch inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 transition-colors">
            <i class="bi bi-printer"></i> Yazdır / PDF
        </a>
        <a href="/musteriler/excel-ice-aktar" class="btn-touch inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
            <i class="bi bi-file-earmark-arrow-up"></i> Excel İçe Aktar
        </a>
        <button type="button" onclick="document.getElementById('addCustomerModal').classList.remove('hidden')" class="col-span-2 btn-touch inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-medium hover:bg-emerald-700 transition-colors">
            <i class="bi bi-plus-lg mr-2"></i> Yeni Müşteri
        </button>
    </div>
</div>

<?php if (isset($flashSuccess) && $flashSuccess): ?>
    <div class="mb-4 p-3 rounded-xl bg-green-50 dark:bg-green-900/20 text-green-800 dark:text-green-300 text-sm"><?= htmlspecialchars($flashSuccess) ?></div>
<?php endif; ?>
<?php if (isset($flashError) && $flashError): ?>
    <div class="mb-4 p-3 rounded-xl bg-red-50 dark:bg-red-900/20 text-red-800 dark:text-red-300 text-sm"><?= htmlspecialchars($flashError) ?></div>
<?php endif; ?>

<form id="bulkDeleteForm" method="post" action="/musteriler/toplu-sil<?= $filterQuery !== '' ? '?' . $filterQuery : '' ?>" onsubmit="var n=document.querySelectorAll('.customer-cb:checked').length;if(!n)return false;return confirm(deleteConfirmMsg('müşteri',n));" class="hidden" aria-hidden="true"></form>
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 shadow-sm mobile-card overflow-visible md:overflow-hidden">
    <?php if (empty($customers)): ?>
        <div class="p-8 text-center text-gray-500 dark:text-gray-400">Henüz müşteri kaydı yok<?= $filterQuery !== '' ? ' veya filtreye uygun müşteri bulunamadı.' : '.' ?></div>
    <?php else: ?>
        <!-- Mobil: kart listesi -->
        <div class="md:hidden divide-y divide-gray-200 dark:divide-gray-600">
            <?php foreach ($customers as $c): ?>
                <div class="mobile-data-card" data-customer-id="<?= htmlspecialchars($c['id']) ?>">
                    <div class="flex items-start gap-3">
                        <label class="flex-shrink-0 flex items-center mt-1 cursor-pointer">
                            <input type="checkbox" name="ids[]" value="<?= htmlspecialchars($c['id']) ?>" form="bulkDeleteForm" class="customer-cb rounded border-gray-300 dark:border-gray-600 text-emerald-600 focus:ring-emerald-500">
                        </label>
                        <div class="flex-shrink-0 w-11 h-11 rounded-xl bg-emerald-100 dark:bg-emerald-900/40 flex items-center justify-center text-emerald-700 dark:text-emerald-300 font-bold text-sm">
                            <?= strtoupper(mb_substr($c['first_name'] ?? '?', 0, 1) . mb_substr($c['last_name'] ?? '', 0, 1)) ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <a href="/musteriler/<?= htmlspecialchars($c['id']) ?>" class="font-semibold text-gray-900 dark:text-white block truncate"><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></a>
                            <p class="text-sm text-gray-500 dark:text-gray-400 truncate mt-0.5"><?= htmlspecialchars($c['email'] ?? '–') ?></p>
                            <p class="text-sm text-gray-500 dark:text-gray-400 truncate"><?= htmlspecialchars($c['phone'] ?? '–') ?></p>
                            <?php if ((int) ($c['contract_count'] ?? 0) > 0): ?>
                                <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                    <a href="/girisler/<?= htmlspecialchars($c['primary_contract_id'] ?? '') ?>" class="font-medium text-emerald-600 dark:text-emerald-400 hover:underline"><?= htmlspecialchars($c['primary_contract_number'] ?? '') ?></a>
                                    <span class="text-gray-400 dark:text-gray-500"> · </span>
                                    <?= htmlspecialchars(trim(($c['primary_warehouse_name'] ?? '') . ' / ' . ($c['primary_room_number'] ?? ''), ' /')) ?>
                                    <?php if ((int) ($c['contract_count'] ?? 0) > 1): ?>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">(+<?= (int) $c['contract_count'] - 1 ?> sözleşme)</span>
                                    <?php endif; ?>
                                    <?php if (!empty($c['primary_contract_active'])): ?>
                                        <span class="ml-1 px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">Aktif</span>
                                    <?php endif; ?>
                                </p>
                            <?php else: ?>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Sözleşme yok</p>
                            <?php endif; ?>
                            <?php if (!empty(trim($c['notes'] ?? ''))): ?>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 line-clamp-2"><?= nl2br(htmlspecialchars(mb_substr(trim($c['notes']), 0, 100) . (mb_strlen(trim($c['notes'])) > 100 ? '…' : ''))) ?></p>
                            <?php endif; ?>
                            <?php if ($debtFilter === 'overdue'): ?>
                                <p class="text-sm font-semibold text-red-600 dark:text-red-400 mt-1"><?= (int) ($c['overdue_contract_count'] ?? 0) ?> geciken sözleşme · <?= (int) ($c['overdue_payment_count'] ?? 0) ?> ödeme · <?= number_format((float) ($c['overdue_debt_total'] ?? 0), 2, ',', '.') ?> ₺</p>
                            <?php elseif ($debtFilter === 'unpaid'): ?>
                                <p class="text-sm font-semibold text-amber-600 dark:text-amber-400 mt-1"><?= (int) ($c['unpaid_payment_count'] ?? 0) ?> ödenmemiş · <?= number_format((float) ($c['unpaid_debt_total'] ?? 0), 2, ',', '.') ?> ₺</p>
                            <?php endif; ?>
                            <div class="flex flex-wrap items-center gap-2 mt-2">
                                <?php
                                $fullName = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
                                $isDuplicate = in_array($fullName, $duplicateFullNames, true);
                                if ($isDuplicate): ?>
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">Tekrarlanan müşteri</span>
                                <?php endif; ?>
                                <?php if (!empty($c['is_active'])): ?>
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">Aktif</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300">Pasif</span>
                                <?php endif; ?>
                                <a href="/musteriler/<?= htmlspecialchars($c['id']) ?>" class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 btn-touch">Detay</a>
                                <?php if ($debtFilter !== null): ?>
                                    <a href="/odemeler?collect=1&customer=<?= htmlspecialchars($c['id']) ?>" class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-900/20 hover:bg-emerald-100 btn-touch">Ödeme Al</a>
                                <?php endif; ?>
                                <a href="/musteriler/<?= htmlspecialchars($c['id']) ?>/barkod" target="_blank" rel="noopener" class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-600 hover:bg-gray-200 btn-touch">QR Etiket</a>
                            </div>
                        </div>
                        <button type="button" class="expand-row-mobile flex-shrink-0 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-600 dark:text-gray-400" aria-label="Hızlı özet" aria-expanded="false"><i class="bi bi-chevron-down expand-icon-mobile text-lg"></i></button>
                    </div>
                    <div class="expandable-mobile hidden mt-3 pt-3 border-t border-gray-100 dark:border-gray-700 fragment-cell-mobile"></div>
                </div>
            <?php endforeach; ?>
        </div>
        <!-- Masaüstü: tablo -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                <thead class="bg-gray-50 dark:bg-gray-700/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest w-10">
                            <label class="cursor-pointer flex items-center gap-1"><input type="checkbox" id="selectAllCb" form="bulkDeleteForm" class="rounded border-gray-300 dark:border-gray-600 text-emerald-600 focus:ring-emerald-500" title="Tümünü seç"><span class="sr-only">Tümünü seç</span></label>
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest w-10"></th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Ad Soyad</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">E-posta</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Telefon</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Sözleşme</th>
                        <?php if ($debtFilter === 'overdue'): ?>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Gecikmiş borç</th>
                        <?php elseif ($debtFilter === 'unpaid'): ?>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Ödenmemiş borç</th>
                        <?php endif; ?>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Bilgi notu</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Durum</th>
                        <th class="px-4 py-3 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">İşlem</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-600">
                    <?php foreach ($customers as $c):
                        $detail = [];
                        if (!empty($c['phone'])) $detail[] = 'Tel: ' . $c['phone'];
                        if (!empty($c['email'])) $detail[] = 'E-posta: ' . $c['email'];
                        if (!empty($c['identity_number'])) $detail[] = 'TC: ' . $c['identity_number'];
                        if (!empty($c['address'])) $detail[] = 'Adres: ' . $c['address'];
                        if (!empty($c['notes'])) $detail[] = 'Not: ' . $c['notes'];
                        $detailStr = implode("\n", $detail);
                    ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" data-customer-id="<?= htmlspecialchars($c['id']) ?>">
                            <td class="px-4 py-3">
                                <label class="cursor-pointer"><input type="checkbox" name="ids[]" value="<?= htmlspecialchars($c['id']) ?>" form="bulkDeleteForm" class="customer-cb rounded border-gray-300 dark:border-gray-600 text-emerald-600 focus:ring-emerald-500"></label>
                            </td>
                            <td class="px-4 py-3">
                                <button type="button" class="expand-row p-1.5 rounded-lg text-gray-500 hover:bg-gray-200 dark:hover:bg-gray-600 hover:text-gray-900 dark:hover:text-white" title="Detayı göster" aria-expanded="false">
                                    <i class="bi bi-chevron-down expand-icon"></i>
                                </button>
                            </td>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                                <?php $fullName = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')); $isDuplicate = in_array($fullName, $duplicateFullNames, true); ?>
                                <a href="/musteriler/<?= htmlspecialchars($c['id']) ?>" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-700"><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></a>
                                <?php if ($isDuplicate): ?>
                                    <span class="ml-1.5 px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">Tekrarlanan müşteri</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300"><?= htmlspecialchars($c['email'] ?? '') ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300"><?= htmlspecialchars($c['phone'] ?? '-') ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300 max-w-[220px]">
                                <?php if ((int) ($c['contract_count'] ?? 0) > 0): ?>
                                    <a href="/girisler/<?= htmlspecialchars($c['primary_contract_id'] ?? '') ?>" class="font-medium text-emerald-600 dark:text-emerald-400 hover:underline block truncate"><?= htmlspecialchars($c['primary_contract_number'] ?? '-') ?></a>
                                    <span class="block text-xs text-gray-500 dark:text-gray-400 truncate"><?= htmlspecialchars(trim(($c['primary_warehouse_name'] ?? '') . ' / ' . ($c['primary_room_number'] ?? ''), ' /')) ?></span>
                                    <span class="flex flex-wrap items-center gap-1 mt-0.5">
                                        <?php if (!empty($c['primary_contract_active'])): ?>
                                            <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">Aktif</span>
                                        <?php else: ?>
                                            <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300">Pasif</span>
                                        <?php endif; ?>
                                        <?php if ((int) ($c['contract_count'] ?? 0) > 1): ?>
                                            <span class="text-[10px] text-gray-500 dark:text-gray-400">+<?= (int) $c['contract_count'] - 1 ?> sözleşme</span>
                                        <?php endif; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-400 dark:text-gray-500">–</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($debtFilter === 'overdue'): ?>
                            <td class="px-4 py-3 text-sm">
                                <span class="font-semibold text-red-600 dark:text-red-400 tabular-nums"><?= number_format((float) ($c['overdue_debt_total'] ?? 0), 2, ',', '.') ?> ₺</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400"><?= (int) ($c['overdue_contract_count'] ?? 0) ?> geciken sözleşme · <?= (int) ($c['overdue_payment_count'] ?? 0) ?> ödeme</span>
                            </td>
                            <?php elseif ($debtFilter === 'unpaid'): ?>
                            <td class="px-4 py-3 text-sm">
                                <span class="font-semibold text-amber-600 dark:text-amber-400 tabular-nums"><?= number_format((float) ($c['unpaid_debt_total'] ?? 0), 2, ',', '.') ?> ₺</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400"><?= (int) ($c['unpaid_payment_count'] ?? 0) ?> ödeme</span>
                            </td>
                            <?php endif; ?>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400 max-w-[200px]">
                                <?php if (!empty(trim($c['notes'] ?? ''))): ?>
                                    <span class="line-clamp-2" title="<?= htmlspecialchars($c['notes']) ?>"><?= nl2br(htmlspecialchars(mb_substr(trim($c['notes']), 0, 120) . (mb_strlen(trim($c['notes'])) > 120 ? '…' : ''))) ?></span>
                                <?php else: ?>
                                    <span class="text-gray-400 dark:text-gray-500">–</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <?php if (!empty($c['is_active'])): ?>
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">Aktif</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="/musteriler/<?= htmlspecialchars($c['id']) ?>" class="inline-flex items-center px-2 py-1 rounded-lg text-sm text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 mr-1">Detay</a>
                                <?php if ($debtFilter !== null): ?>
                                <a href="/odemeler?collect=1&customer=<?= htmlspecialchars($c['id']) ?>" class="inline-flex items-center px-2 py-1 rounded-lg text-sm text-white bg-emerald-600 hover:bg-emerald-700">Ödeme Al</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr class="expandable-row hidden" id="expand-<?= htmlspecialchars($c['id']) ?>"><td colspan="<?= (int) $tableColspan ?>" class="p-0 fragment-cell"></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
if (!empty($customers)):
    $paginationParams = array_filter([
        'q' => $q !== '' ? $q : null,
        'in_depo' => $inDepo !== '' ? $inDepo : null,
        'warehouse_id' => $warehouseId !== '' ? $warehouseId : null,
        'tekrarlayan' => $tekrarlayan ? '1' : null,
    ], fn($v) => $v !== null && $v !== '');
    if (array_key_exists('borc', $_GET)) {
        $paginationParams['borc'] = $borc !== '' ? $borc : '';
    }
    $pageNum = $page ?? max(1, (int) ($_GET['page'] ?? 1));
    $perPageNum = $perPage ?? 50;
    echo renderPagination((int) $customersTotal, $perPageNum, $pageNum, '/musteriler', $paginationParams);
endif;
?>

<?php
ob_start();
?>
    <div class="filter-field">
        <label class="filter-label" for="customer_filter_q">Ara</label>
        <input type="search" name="q" id="customer_filter_q" value="<?= htmlspecialchars($q) ?>" placeholder="Ad, e-posta, telefon veya bilgi notu ara..." class="filter-input">
    </div>
    <div class="filter-field">
        <label class="filter-label" for="customer_filter_in_depo">Depo durumu</label>
        <select name="in_depo" id="customer_filter_in_depo" class="filter-input">
            <option value="">Tüm müşteriler</option>
            <option value="yes" <?= $inDepo === 'yes' ? 'selected' : '' ?>>Depoda olan</option>
            <option value="no" <?= $inDepo === 'no' ? 'selected' : '' ?>>Depoda olmayan</option>
        </select>
    </div>
    <div class="filter-field">
        <label class="filter-label" for="customer_filter_warehouse">Depo</label>
        <select name="warehouse_id" id="customer_filter_warehouse" class="filter-input">
            <option value="">Tüm depolar</option>
            <?php foreach ($warehouses as $wh): ?>
                <option value="<?= htmlspecialchars($wh['id']) ?>" <?= $warehouseId === ($wh['id'] ?? '') ? 'selected' : '' ?>><?= htmlspecialchars($wh['name'] ?? '') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-field">
        <label class="filter-label" for="customer_filter_borc">Borç durumu</label>
        <select name="borc" id="customer_filter_borc" class="filter-input">
            <option value="">Tüm müşteriler</option>
            <option value="overdue" <?= $borc === 'overdue' ? 'selected' : '' ?>>Vadesi geçmiş borcu olan</option>
            <option value="unpaid" <?= $borc === 'unpaid' ? 'selected' : '' ?>>Ödenmemiş borcu olan</option>
        </select>
    </div>
    <div class="filter-field">
        <label class="filter-label" for="customer_filter_tekrarlayan">Tekrarlayan müşteriler</label>
        <select name="tekrarlayan" id="customer_filter_tekrarlayan" class="filter-input">
            <option value="">Tüm müşteriler</option>
            <option value="1" <?= $tekrarlayan ? 'selected' : '' ?>>Yalnızca tekrarlayan (aynı ad-soyad)</option>
        </select>
    </div>
<?php
$filterModalBody = ob_get_clean();
$filterFormId = 'customerFilterForm';
$filterFormAction = '/musteriler';
$filterSubmitLabel = 'Filtrele';
$filterModalTitle = 'Müşteri Filtreleri';
require __DIR__ . '/../partials/page_filter_modal.php';
?>

<!-- Modal: Yeni Müşteri -->
<div id="addCustomerModal" class="modal-overlay hidden fixed inset-0 z-50 overflow-y-auto" aria-hidden="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50" onclick="document.getElementById('addCustomerModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-600">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Yeni Müşteri Ekle</h3>
                <button type="button" onclick="document.getElementById('addCustomerModal').classList.add('hidden')" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600"><i class="bi bi-x-lg"></i></button>
            </div>
            <form method="post" action="/musteriler/ekle">
                <div class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ad <span class="text-red-500">*</span></label>
                            <input type="text" name="first_name" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Soyad <span class="text-red-500">*</span></label>
                            <input type="text" name="last_name" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">E-posta</label>
                        <input type="email" name="email" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Telefon</label>
                        <input type="tel" name="phone" inputmode="numeric" autocomplete="tel" placeholder="0555 123 45 67" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white" title="11 hane: 05xx xxx xx xx" data-phone-mask>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">11 hane: 05xx xxx xx xx</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Telefon 2</label>
                        <input type="tel" name="phone_2" inputmode="numeric" autocomplete="tel" placeholder="0555 123 45 67" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white" title="11 hane: 05xx xxx xx xx" data-phone-mask>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">TC Kimlik No</label>
                        <input type="text" name="identity_number" maxlength="11" inputmode="numeric" pattern="[0-9]*" placeholder="En fazla 11 hane" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white" title="Sadece rakam, en fazla 11 hane">
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">En fazla 11 haneli rakam girebilirsiniz.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Adres</label>
                        <textarea name="address" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Not</label>
                        <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white"></textarea>
                    </div>
                </div>
                <div class="form-submit-bar mt-6 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('addCustomerModal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600">İptal</button>
                    <button type="submit" class="btn-touch px-4 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700">Ekle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function(){
    var selectAllCb = document.getElementById('selectAllCb');
    var bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    var customerCbs = document.querySelectorAll('.customer-cb');
    function updateBulkUi() {
        var n = document.querySelectorAll('.customer-cb:checked').length;
        if (bulkDeleteBtn) bulkDeleteBtn.classList.toggle('hidden', n === 0);
        if (selectAllCb) {
            selectAllCb.checked = n > 0 && n === customerCbs.length;
            selectAllCb.indeterminate = n > 0 && n < customerCbs.length;
        }
    }
    if (selectAllCb) {
        selectAllCb.addEventListener('change', function() {
            customerCbs.forEach(function(cb){ cb.checked = selectAllCb.checked; });
            updateBulkUi();
        });
    }
    customerCbs.forEach(function(cb) {
        cb.addEventListener('change', updateBulkUi);
    });
    updateBulkUi();

    function loadFragment(id, cell, icon, isOpen, btn) {
        if (cell.innerHTML === '') {
            cell.innerHTML = '<p class="text-sm text-gray-500 dark:text-gray-400 py-2">Yükleniyor…</p>';
            fetch('/musteriler/' + encodeURIComponent(id) + '/satir-detay', { credentials: 'same-origin' })
                .then(function(r) {
                    if (!r.ok) throw new Error('Detay yüklenemedi');
                    return r.text();
                })
                .then(function(html) {
                    if (!html || !html.trim()) {
                        cell.innerHTML = '<p class="text-sm text-red-600 dark:text-red-400 py-2">Detay gösterilemedi.</p>';
                        return;
                    }
                    cell.innerHTML = html;
                })
                .catch(function() {
                    cell.innerHTML = '<p class="text-sm text-red-600 dark:text-red-400 py-2">Detay yüklenemedi. <a href="/musteriler/' + encodeURIComponent(id) + '" class="text-emerald-600 underline">Müşteri sayfasına git</a></p>';
                })
                .finally(function() {
                    if (btn) btn.disabled = false;
                });
        } else if (btn) {
            btn.disabled = false;
        }
        if (icon) { icon.classList.toggle('bi-chevron-down', !isOpen); icon.classList.toggle('bi-chevron-up', isOpen); }
    }
    document.querySelectorAll('.expand-row').forEach(function(btn){
        btn.addEventListener('click', function(e){
            e.preventDefault();
            e.stopPropagation();
            var tr = this.closest('tr');
            var id = tr.getAttribute('data-customer-id');
            var expandRow = document.getElementById('expand-' + id);
            var cell = expandRow && expandRow.querySelector('.fragment-cell');
            var icon = this.querySelector('.expand-icon');
            if (!expandRow || !cell) return;
            var isOpen = !expandRow.classList.contains('hidden');
            if (!isOpen) {
                loadFragment(id, cell, icon, true, null);
                expandRow.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
            } else {
                expandRow.classList.add('hidden');
                if (icon) { icon.classList.remove('bi-chevron-up'); icon.classList.add('bi-chevron-down'); }
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    });
    document.querySelectorAll('.expand-row-mobile').forEach(function(btn){
        btn.addEventListener('click', function(e){
            e.preventDefault();
            e.stopPropagation();
            var card = this.closest('[data-customer-id]');
            var id = card && card.getAttribute('data-customer-id');
            var panel = card && card.querySelector('.expandable-mobile');
            var cell = panel && panel.querySelector('.fragment-cell-mobile');
            var icon = this.querySelector('.expand-icon-mobile');
            if (!panel || !cell || !id) return;
            var isOpen = !panel.classList.contains('hidden');
            if (isOpen) {
                panel.classList.add('hidden');
                if (icon) { icon.classList.remove('bi-chevron-up'); icon.classList.add('bi-chevron-down'); }
                btn.setAttribute('aria-expanded', 'false');
            } else {
                btn.disabled = true;
                loadFragment(id, cell, icon, true, btn);
                panel.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
            }
        });
    });
})();
</script>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
