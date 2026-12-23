<section class="box narrow">
  <h2><?= e($title) ?></h2>
  <p><?= e($message) ?></p>
  <form method="post" action="<?= e($action) ?>" class="form">
    <?= csrf_field() ?>
    <label>비밀번호 <input type="password" name="password" maxlength="200" required autofocus autocomplete="current-password"></label>
    <div class="board-actions"><span class="spacer"></span>
      <a class="btn" href="<?= e($cancel) ?>">목록</a>
      <button type="submit" class="btn primary">확인</button>
    </div>
  </form>
</section>
