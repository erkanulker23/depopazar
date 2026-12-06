<?php
$csvUrl = $csvUrl ?? null;
$csvLabel = $csvLabel ?? 'Excel Dışa Aktar';
require __DIR__ . '/report_print_styles.php';
?>
<div class="no-print flex flex-wrap items-center gap-2 mb-4">
    <?php if (!empty($csvUrl)): ?>
    <a href="<?= htmlspecialchars($csvUrl) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
        <i class="bi bi-file-earmark-excel"></i> <?= htmlspecialchars($csvLabel) ?>
    </a>
    <?php endif; ?>
    <button type="button" onclick="printReport()" class="inline-flex items-center justify-center gap-2 px-4 py-2 min-h-[44px] rounded-xl bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 transition-colors">
        <i class="bi bi-printer"></i> Yazdır / PDF
    </button>
</div>
<script>
function printReport() {
    var root = document.getElementById('report-content');
    var mobile = window.matchMedia('(max-width: 767px)').matches
        || window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
    if (!root || !mobile) {
        prepareReportPrintLayout();
        window.print();
        return;
    }
    openMobileReportPrint(root);
}
function openMobileReportPrint(root) {
    var clone = root.cloneNode(true);
    clone.querySelectorAll('.no-print, script, style').forEach(function (el) { el.remove(); });
    var layer = document.getElementById('reportPrintLayer');
    if (!layer) {
        layer = document.createElement('div');
        layer.id = 'reportPrintLayer';
        document.body.appendChild(layer);
    }
    layer.innerHTML = '<div class="popup-print-bar">'
        + '<button type="button" id="reportPrintNow" style="background:#059669;color:#fff;border:0">Yazdır / PDF</button>'
        + '<button type="button" id="reportPrintClose" style="background:#fff;color:#111;border:1px solid #d1d5db">Geri</button>'
        + '</div>' + clone.innerHTML;
    document.body.classList.add('report-print-open');
    prepareReportPrintLayout();
    window.scrollTo(0, 0);
    document.getElementById('reportPrintNow').addEventListener('click', function () { window.print(); });
    document.getElementById('reportPrintClose').addEventListener('click', closeMobileReportPrint);
    setTimeout(function () { window.print(); }, 350);
}
function closeMobileReportPrint() {
    document.body.classList.remove('report-print-open');
    var layer = document.getElementById('reportPrintLayer');
    if (layer) layer.innerHTML = '';
    document.documentElement.style.removeProperty('overflow');
    document.documentElement.style.removeProperty('height');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('height');
    document.body.style.removeProperty('max-width');
    document.body.style.removeProperty('position');
}
function prepareReportPrintLayout() {
    var root = document.documentElement;
    var body = document.body;
    root.style.setProperty('overflow', 'visible', 'important');
    root.style.setProperty('height', 'auto', 'important');
    body.style.setProperty('overflow', 'visible', 'important');
    body.style.setProperty('height', 'auto', 'important');
    body.style.setProperty('max-width', 'none', 'important');
    body.style.setProperty('position', 'static', 'important');
}
</script>
