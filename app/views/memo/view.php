<section class="box narrow">
  <h2><?= e($r['subject']) ?></h2>
  <p class="muted"><?= $box === 'inbox' ? '보낸 사람' : '받는 사람' ?>: <?= e(($r['name'] ?? '(탈퇴)') . ($r['user_id'] ? ' (' . $r['user_id'] . ')' : '')) ?> · <?= e(fmt_date($r['reg_date'], 'Y-m-d H:i')) ?></p>
  <div class="content"><?= Html::text((string) $r['memo']) ?></div>
  <div class="board-actions">
    <a class="btn" href="<?= e(url('memo', ['box' => $box === 'sent' ? 'sent' : null])) ?>">목록</a>
    <span class="spacer"></span>
    <?php if ($box === 'inbox' && $r['other_no']): ?><a class="btn primary" href="<?= e(url('memo_send', ['to' => $r['other_no'], 'subject' => 'Re: ' . $r['subject']])) ?>">답장</a><?php endif; ?>
    <form method="post" action="<?= e(url('memo_delete')) ?>" class="inline">
      <?= csrf_field() ?><input type="hidden" name="box" value="<?= e($box) ?>"><input type="hidden" name="nos[]" value="<?= (int) $r['no'] ?>">
      <button class="btn danger" type="submit" data-confirm="삭제하시겠습니까?">삭제</button>
    </form>
  </div>
</section>
