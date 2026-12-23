<section class="box">
  <h2>게시판 목록</h2>
  <?php if (!$groups): ?><p class="muted">아직 게시판이 없습니다.</p><?php endif; ?>
  <?php foreach ($groups as $g): ?>
    <h3><?= e($g['group']['name']) ?></h3>
    <ul class="boardlist">
      <?php foreach ($g['boards'] as $bd): ?>
        <li><a href="<?= e(url('list', ['id' => $bd['name']])) ?>"><?= e($bd['title'] ?: $bd['name']) ?></a>
          <span class="muted">(<?= (int) $bd['total_article'] ?>)</span></li>
      <?php endforeach; ?>
      <?php if (!$g['boards']): ?><li class="muted">게시판 없음</li><?php endif; ?>
    </ul>
  <?php endforeach; ?>
</section>
