<?php
$currentPage = 'raporlar';
$occupancy = $occupancy ?? ['total_rooms' => 0, 'occupied_rooms' => 0, 'empty_rooms' => 0, 'occupancy_rate' => 0];
$revenueByMonth = $revenueByMonth ?? ['total_revenue' => 0, 'total_payments' => 0, 'payments' => []];
$paymentBreakdown = $paymentBreakdown ?? ['credit_card' => 0, 'bank' => 0];
$monthNames = ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
$todayLabel = ($monthNames[(int) date('n') - 1] ?? '') . ' ' . date('Y');
function fmtMoney($n) { return number_format((float)$n, 2, ',', '.'); }
ob_start();
?>
<div class="mb-8">
    <h1 class="page-title gradient-title">Raporlar</h1>
    <p class="page-subtitle">Bir rapor seçin. Müşteri listesi ve ay, açtığınız raporun içindedir.</p>
</div>

<h2 class="text-sm font-bold uppercase tracking-widest text-gray-500 dark:text-gray-400 mb-3">Tahsilat</h2>
<div class="mb-8 grid grid-cols-1 md:grid-cols-3 gap-4">
    <a href="/raporlar/vadesi-gelen?status=unpaid" class="block p-6 card-modern hover:border-red-500/50 group">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-red-600 flex items-center justify-center shrink-0">
                <i class="bi bi-exclamation-circle text-xl text-white"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Ödeme yapmayanlar</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Bu ay kimden tahsilat alınacak</p>
            </div>
        </div>
    </a>
    <a href="/raporlar/vadesi-gelen?status=collected" class="block p-6 card-modern hover:border-emerald-500/50 group">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-600 flex items-center justify-center shrink-0">
                <i class="bi bi-check-circle text-xl text-white"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Ödeme yapanlar</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Bu ay ödemesini yapan müşteriler</p>
            </div>
        </div>
    </a>
    <a href="/raporlar/vadesi-gelen" class="block p-6 card-modern hover:border-amber-500/50 group">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-500 flex items-center justify-center shrink-0">
                <i class="bi bi-calendar-event text-xl text-white"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Ayın tüm vadeleri</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Ödeyen ve ödemeyen, hepsi</p>
            </div>
        </div>
    </a>
</div>

<h2 class="text-sm font-bold uppercase tracking-widest text-gray-500 dark:text-gray-400 mb-3">Kasa ve masraf</h2>
<div class="mb-10 grid grid-cols-1 md:grid-cols-3 gap-4">
    <a href="/raporlar/banka-hesaplari" class="block p-6 card-modern hover:border-emerald-500/50">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Banka hesapları</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Hangi hesaba ne kadar para girdi</p>
    </a>
    <a href="/raporlar/masraflar" class="block p-6 card-modern hover:border-emerald-500/50">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Masraflar</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Kategoriye göre harcamalar</p>
    </a>
    <a href="/raporlar/erken-odemeler" class="block p-6 card-modern hover:border-emerald-500/50">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Erken / peşin ödemeler</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Vadesinden önce tahsil edilenler</p>
    </a>
</div>

<h2 class="text-sm font-bold uppercase tracking-widest text-gray-500 dark:text-gray-400 mb-1">Bu ay</h2>
<p class="text-sm text-gray-500 dark:text-gray-400 mb-4"><?= htmlspecialchars($todayLabel) ?> özeti. Geçmiş bir ayın listesi için yukarıdaki raporu açın.</p>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="stat-card">
        <p class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Havale / EFT</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white mt-1"><?= fmtMoney($paymentBreakdown['bank'] ?? 0) ?> ₺</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Kredi kartı</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white mt-1"><?= fmtMoney($paymentBreakdown['credit_card'] ?? 0) ?> ₺</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Bekleyen borç</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white mt-1"><?= fmtMoney($totalUnpaid ?? 0) ?> ₺</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Doluluk</p>
        <p class="text-xl font-bold text-gray-900 dark:text-white mt-1">%<?= number_format((float) ($occupancy['occupancy_rate'] ?? 0), 1, ',', '') ?></p>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?= (int) ($occupancy['occupied_rooms'] ?? 0) ?> dolu · <?= (int) ($occupancy['empty_rooms'] ?? 0) ?> boş</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="card-modern p-6">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4">Gelir</h2>
        <div class="flex justify-between items-center">
            <span class="text-gray-600 dark:text-gray-400">Toplam</span>
            <span class="text-xl font-bold text-emerald-600 dark:text-emerald-400"><?= fmtMoney($revenueByMonth['total_revenue'] ?? 0) ?> ₺</span>
        </div>
        <div class="flex justify-between items-center mt-3">
            <span class="text-gray-600 dark:text-gray-400">Ödeme sayısı</span>
            <span class="font-semibold text-gray-900 dark:text-white"><?= (int) ($revenueByMonth['total_payments'] ?? 0) ?></span>
        </div>
    </div>
    <div class="card-modern p-6">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4">Ödeme durumu</h2>
        <button type="button" onclick="document.getElementById('pendingCustomers').classList.toggle('hidden')" class="w-full flex justify-between items-center text-left py-2 border-b border-gray-100 dark:border-gray-700">
            <span class="text-gray-600 dark:text-gray-400">Bekleyen</span>
            <span class="font-semibold text-gray-900 dark:text-white"><?= (int) ($pendingCount ?? 0) ?></span>
        </button>
        <div id="pendingCustomers" class="hidden mt-2 pl-4 border-l-2 border-amber-200 dark:border-amber-800 space-y-1 max-h-40 overflow-y-auto">
            <?php foreach (($pendingCustomers ?? []) as $pc): ?>
            <a href="/musteriler/<?= htmlspecialchars($pc['id']) ?>" class="block text-sm text-gray-700 dark:text-gray-300 hover:text-emerald-600"><?= htmlspecialchars(trim(($pc['first_name'] ?? '') . ' ' . ($pc['last_name'] ?? ''))) ?> – <?= fmtMoney($pc['total_debt'] ?? 0) ?> ₺</a>
            <?php endforeach; ?>
            <?php if (empty($pendingCustomers)): ?><p class="text-sm text-gray-500">Müşteri yok</p><?php endif; ?>
        </div>
        <button type="button" onclick="document.getElementById('overdueCustomers').classList.toggle('hidden')" class="w-full flex justify-between items-center text-left py-2 mt-2">
            <span class="text-gray-600 dark:text-gray-400">Gecikmiş</span>
            <span class="font-semibold text-red-600 dark:text-red-400"><?= (int) ($overdueCount ?? 0) ?></span>
        </button>
        <div id="overdueCustomers" class="hidden mt-2 pl-4 border-l-2 border-red-200 dark:border-red-800 space-y-1 max-h-40 overflow-y-auto">
            <?php foreach (($overdueCustomers ?? []) as $oc): ?>
            <a href="/musteriler/<?= htmlspecialchars($oc['id']) ?>" class="block text-sm text-gray-700 dark:text-gray-300 hover:text-emerald-600"><?= htmlspecialchars(trim(($oc['first_name'] ?? '') . ' ' . ($oc['last_name'] ?? ''))) ?> – <?= fmtMoney($oc['total_debt'] ?? 0) ?> ₺</a>
            <?php endforeach; ?>
            <?php if (empty($overdueCustomers)): ?><p class="text-sm text-gray-500">Müşteri yok</p><?php endif; ?>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
