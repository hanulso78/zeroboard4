<section class="box">
  <h2>쪽지함</h2>
  <nav class="cats">
    <a href="<?= e(url('memo')) ?>" class="<?= $box === 'inbox' ? 'on' : '' ?>">받은 쪽지</a>
    <a href="<?= e(url('memo', ['box' => 'sent'])) ?>" class="<?= $box === 'sent' ? 'on' : '' ?>">보낸 쪽지</a>
    <a href="<?= e(url('memo_send')) ?>">쪽지 쓰기</a>
  </nav>
  <form method="post" action="<?= e(url('memo_delete')) ?>">
    <?= csrf_field() ?><input type="hidden" name="box" value="<?= e($box) ?>">
    <table class="list">
      <thead><tr><th class="c-chk"><input type="checkbox" data-checkall="nos[]" aria-label="전체 선택"></th><th>제목</th><th class="c-name"><?= $box === 'inbox' ? '보낸 사람' : '받는 사람' ?></th><th class="c-date">날짜</th><th class="c-num">읽음</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= (string) $r['readed'] === '0' ? 'unread' : '' ?>">
          <td class="c-chk"><input type="checkbox" name="nos[]" value="<?= (int) $r['no'] ?>"></td>
          <td><a href="<?= e(url('memo_view', ['box' => $box === 'sent' ? 'sent' : null, 'no' => $r['no']])) ?>"><?= e($r['subject']) ?></a></td>
          <td class="c-name"><?= e($r['name'] ?? '(탈퇴)') ?></td>
          <td class="c-date"><?= e(fmt_date($r['reg_date'], 'Y/m/d H:i')) ?></td>
          <td class="c-num"><?= (string) $r['readed'] === '1' ? '✓' : '' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="empty">쪽지가 없습니다.</td></tr><?php endif; ?>
      </tbody>
    </table>
    <?php if ($rows): ?><div class="board-actions"><button class="btn danger" type="submit" data-confirm="선택한 쪽지를 삭제하시겠습니까?">선택 삭제</button></div><?php endif; ?>
  </form>
  <?= View::fetch('pager', ['page' => $page, 'pages' => $pages, 'link' => static fn(int $p) => url('memo', ['box' => $box === 'sent' ? 'sent' : null, 'page' => $p])]) ?>
</section>
