<?php
$isJoin = $m === null;
$v = $m ?? ['name' => '', 'email' => '', 'homepage' => '', 'comment' => '', 'job' => '', 'hobby' => '', 'handphone' => '',
    'mailing' => '0', 'openinfo' => '1', 'open_email' => '0', 'open_homepage' => '1', 'open_comment' => '1'];
$chk = static fn($k) => (string) ($v[$k] ?? '0') === '1' ? 'checked' : '';
?>
<section class="box narrow">
  <h2><?= e($title) ?></h2>
  <form method="post" action="<?= e(url($isJoin ? 'join' : 'modify')) ?>" class="form">
    <?= csrf_field() ?>
    <?php if ($isJoin): ?>
      <input type="hidden" name="group_no" value="<?= (int) $g['no'] ?>">
      <label>아이디 <input type="text" name="user_id" maxlength="20" pattern="[A-Za-z0-9_]{3,20}" required autocomplete="username">
        <small class="muted">영문, 숫자, _ 3~20자</small></label>
    <?php else: ?>
      <p>아이디: <strong><?= e($m['user_id']) ?></strong> · 레벨 <?= (int) $m['level'] ?> · 점수 <?= (int) $m['point1'] * 10 + (int) $m['point2'] ?></p>
      <label>현재 비밀번호 <input type="password" name="old_password" maxlength="200" required autocomplete="current-password"></label>
    <?php endif; ?>
    <label><?= $isJoin ? '비밀번호' : '새 비밀번호 (바꿀 때만)' ?> <input type="password" name="password" maxlength="200" <?= $isJoin ? 'required' : '' ?> minlength="<?= (int) cfg('password_min', 8) ?>" autocomplete="new-password"></label>
    <label>비밀번호 확인 <input type="password" name="password2" maxlength="200" <?= $isJoin ? 'required' : '' ?> autocomplete="new-password"></label>
    <label>이름 <input type="text" name="name" maxlength="20" required value="<?= e($v['name']) ?>"></label>
    <label>이메일 <input type="email" name="email" maxlength="255" value="<?= e($v['email']) ?>"></label>
    <label>홈페이지 <input type="text" name="homepage" maxlength="255" value="<?= e($v['homepage']) ?>"></label>
    <?php if ((string) ($g['use_job'] ?? '0') === '1'): ?><label>직업 <input type="text" name="job" maxlength="50" value="<?= e($v['job']) ?>"></label><?php endif; ?>
    <?php if ((string) ($g['use_hobby'] ?? '0') === '1'): ?><label>취미 <input type="text" name="hobby" maxlength="50" value="<?= e($v['hobby']) ?>"></label><?php endif; ?>
    <?php if ((string) ($g['use_handphone'] ?? '0') === '1'): ?><label>휴대폰 <input type="tel" name="handphone" maxlength="20" value="<?= e($v['handphone']) ?>"></label><?php endif; ?>
    <?php if ((string) ($g['use_comment'] ?? '1') === '1'): ?><label>자기소개 <textarea name="comment" rows="4" maxlength="2000"><?= e($v['comment']) ?></textarea></label><?php endif; ?>
    <div class="opts">
      <label><input type="checkbox" name="openinfo" value="1" <?= $chk('openinfo') ?>> 정보 공개</label>
      <label><input type="checkbox" name="open_email" value="1" <?= $chk('open_email') ?>> 이메일 공개</label>
      <label><input type="checkbox" name="open_homepage" value="1" <?= $chk('open_homepage') ?>> 홈페이지 공개</label>
      <label><input type="checkbox" name="open_comment" value="1" <?= $chk('open_comment') ?>> 자기소개 공개</label>
      <?php if ((string) ($g['use_mailing'] ?? '1') === '1'): ?><label><input type="checkbox" name="mailing" value="1" <?= $chk('mailing') ?>> 메일 수신</label><?php endif; ?>
    </div>
    <div class="board-actions">
      <?php if (!$isJoin): ?><a href="<?= e(url('leave')) ?>" class="muted">회원 탈퇴</a><?php endif; ?>
      <span class="spacer"></span>
      <button type="submit" class="btn primary"><?= $isJoin ? '가입하기' : '수정하기' ?></button>
    </div>
  </form>
</section>
