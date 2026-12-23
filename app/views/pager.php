<?php
/** @var int $page @var int $pages @var callable $link @var int $show */
$show = max(1, (int) ($show ?? 10));
$start = (int) (floor(($page - 1) / $show) * $show) + 1;
$end = min($pages, $start + $show - 1);
?>
<nav class="pager">
  <?php if ($start > 1): ?><a href="<?= e($link(1)) ?>">[1]</a><a href="<?= e($link($start - 1)) ?>">‹ 이전</a><?php endif; ?>
  <?php for ($i = $start; $i <= $end; $i++): ?>
    <?php if ($i === $page): ?><strong><?= $i ?></strong><?php else: ?><a href="<?= e($link($i)) ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
  <?php if ($end < $pages): ?><a href="<?= e($link($end + 1)) ?>">다음 ›</a><a href="<?= e($link($pages)) ?>">[<?= $pages ?>]</a><?php endif; ?>
</nav>
