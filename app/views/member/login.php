<section class="box narrow">
  <h2>로그인</h2>
  <?php if ($error): ?><p class="error-msg"><?= e($error) ?></p><?php endif; ?>
  <form method="post" action="<?= e(url('login')) ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="s_url" value="<?= e($sUrl) ?>">
    <label>아이디 <input type="text" name="user_id" maxlength="20" required autofocus autocomplete="username" value="<?= e($userId) ?>"></label>
    <label>비밀번호 <input type="password" name="password" maxlength="200" required autocomplete="current-password"></label>
    <label class="inline"><input type="checkbox" name="auto_login" value="1"> 로그인 유지 (공용 PC에서는 사용하지 마세요)</label>
    <div class="board-actions"><a href="<?= e(url('join')) ?>">회원가입</a><span class="spacer"></span><button type="submit" class="btn primary">로그인</button></div>
  </form>
</section>
