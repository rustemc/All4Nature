<?php
// Liste sayfalarının altındaki "Previous / Page 2 of 5 / Next" bağlantıları.
// Çağırmadan önce: $page (şu anki sayfa), $pages (toplam sayfa), $pager_path (ör. 'admin/news'),
// $pager_query (korunacak filtreler, ör. ['center' => 3]). Tek sayfa varsa hiçbir şey basmaz.
if ($pages > 1): ?>
    <nav class="mt-3 d-flex flex-wrap align-items-center gap-2" aria-label="<?= e(at('common.pagination')) ?>">
        <?php if ($page > 1): ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(admin_page_url($pager_path, $pager_query, $page - 1)) ?>">&larr; <?= e(at('common.prev')) ?></a>
        <?php endif; ?>
        <span class="small text-muted"><?= e(at('common.page_of', ['page' => $page, 'pages' => $pages])) ?></span>
        <?php if ($page < $pages): ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(admin_page_url($pager_path, $pager_query, $page + 1)) ?>"><?= e(at('common.next')) ?> &rarr;</a>
        <?php endif; ?>
    </nav>
<?php endif;
