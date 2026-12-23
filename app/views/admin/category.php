<section class="box narrow">
  <h2>카테고리 - <?= e($bd['name']) ?></h2>
  <table class="list">
    <thead><tr><th class="c-no">번호</th><th>이름</th><th class="c-num">글</th><th>관리</th></tr></thead>
    <tbody>
    <?php foreach ($cats as $c): ?>
      <tr>
        <td class="c-no"><?= (int) $c['no'] ?></td>
        <td>
          <form method="post" action="<?= e(url('admin_category')) ?>" class="inline">
            <?= csrf_field() ?><input type="hidden" name="no" value="<?= (int) $bd['no'] ?>"><input type="hidden" name="op" value="rename"><input type="hidden" name="cno" value="<?= (int) $c['no'] ?>">
            <input type="text" name="name" maxlength="100" value="<?= e($c['name']) ?>"> <button class="btn small" type="submit">이름 변경</button>
          </form>
        </td>
        <td class="c-num"><?= (int) $c['num'] ?></td>
        <td>
          <?php if (count($cats) > 1): ?>
          <form method="post" action="<?= e(url('admin_category')) ?>" class="inline">
            <?= csrf_field() ?><input type="hidden" name="no" value="<?= (int) $bd['no'] ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="cno" value="<?= (int) $c['no'] ?>">
            글 옮길 곳 <select name="move_to"><?php foreach ($cats as $o): if ($o['no'] !== $c['no']): ?><option value="<?= (int) $o['no'] ?>"><?= e($o['name']) ?></option><?php endif; endforeach; ?></select>
            <button class="btn small danger" type="submit" data-confirm="삭제하시겠습니까?">삭제</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <form method="post" action="<?= e(url('admin_category')) ?>" class="form">
    <?= csrf_field() ?><input type="hidden" name="no" value="<?= (int) $bd['no'] ?>"><input type="hidden" name="op" value="add">
    <label>새 카테고리 <input type="text" name="name" maxlength="100" required></label>
    <div class="board-actions"><a class="btn" href="<?= e(url('admin_board', ['no' => $bd['no']])) ?>">게시판 설정</a><span class="spacer"></span><button class="btn primary" type="submit">추가</button></div>
  </form>
</section>
