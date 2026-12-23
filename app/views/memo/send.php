<section class="box narrow">
  <h2>쪽지 보내기</h2>
  <form method="post" action="<?= e(url('memo_send')) ?>" class="form">
    <?= csrf_field() ?>
    <label>받는 사람 아이디 <input type="text" name="to" maxlength="20" required value="<?= e($to) ?>"></label>
    <label>제목 <input type="text" name="subject" maxlength="200" required value="<?= e($subject) ?>"></label>
    <label>내용 <textarea name="memo" rows="8" maxlength="20000" required></textarea></label>
    <div class="board-actions"><a class="btn" href="<?= e(url('memo')) ?>">취소</a><span class="spacer"></span><button class="btn primary" type="submit">보내기</button></div>
  </form>
</section>
