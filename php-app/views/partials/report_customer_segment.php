<?php
$segmentLinks = $segmentLinks ?? [];
?>
<div class="screen-only grid grid-cols-1 sm:grid-cols-3 gap-2 mb-3">
    <?php foreach ($segmentLinks as $link): ?>
        <a href="<?= htmlspecialchars($link['href'] ?? '#') ?>" class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-xl text-sm font-semibold text-center <?= !empty($link['active']) ? 'bg-emerald-600 text-white' : 'border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800' ?>">
            <?= htmlspecialchars($link['label'] ?? '') ?>
        </a>
    <?php endforeach; ?>
</div>
