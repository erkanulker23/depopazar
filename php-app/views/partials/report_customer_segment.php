<?php
$segmentLinks = $segmentLinks ?? [];
?>
<div class="screen-only flex flex-wrap gap-2 mb-3" role="tablist">
    <?php foreach ($segmentLinks as $link): ?>
        <a href="<?= htmlspecialchars($link['href'] ?? '#') ?>" class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 rounded-full text-sm font-semibold <?= !empty($link['active']) ? 'bg-emerald-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200' ?>">
            <?= htmlspecialchars($link['label'] ?? '') ?>
        </a>
    <?php endforeach; ?>
</div>
