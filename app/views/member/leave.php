<section class="box narrow">
  <h2>회원 탈퇴</h2>
  <p>탈퇴하면 회원 정보와 쪽지가 삭제됩니다. 작성한 글은 남습니다.</p>
  <form method="post" action="<?= e(url('leave')) ?>" class="form">
    <?= csrf_field() ?>
    <label>비밀번호 <input type="password" name="password" maxlength="200" required autocomplete="current-password"></label>
    <div class="board-actions"><span class="spacer"></span>
      <a class="btn" href="<?= e(url('modify')) ?>">취소</a>
      <button type="submit" class="btn danger" data-confirm="정말 탈퇴하시겠습니까?">탈퇴</button>
    </div>
  </form>
</section>
