<?php
if (empty($pagination) || ($pagination['total'] ?? 0) <= 0) {
    return;
}
$page = (int) ($pagination['page'] ?? 1);
$lastPage = max(1, (int) ceil(($pagination['total'] ?? 0) / max(1, (int) ($pagination['per_page'] ?? 12))));
$total = (int) $pagination['total'];
$from = (($page - 1) * (int) $pagination['per_page']) + 1;
$to = min($total, $page * (int) $pagination['per_page']);
?>
<div class="pagination-wrap">
    <span class="pagination-summary">Showing <?= $from ?>–<?= $to ?> of <?= $total ?></span>
    <nav aria-label="Pagination">
        <ul class="pagination app-pagination">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e(page_url(max(1, $page - 1))) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a>
            </li>
            <?php
            $start = max(1, $page - 2);
            $end = min($lastPage, $page + 2);
            if ($start > 1): ?>
                <li class="page-item"><a class="page-link" href="<?= e(page_url(1)) ?>">1</a></li>
                <?php if ($start > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
            <?php endif; ?>
            <?php for ($i = $start; $i <= $end; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e(page_url($i)) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <?php if ($end < $lastPage): ?>
                <?php if ($end < $lastPage - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                <li class="page-item"><a class="page-link" href="<?= e(page_url($lastPage)) ?>"><?= $lastPage ?></a></li>
            <?php endif; ?>
            <li class="page-item <?= $page >= $lastPage ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e(page_url(min($lastPage, $page + 1))) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a>
            </li>
        </ul>
    </nav>
</div>
