<?php
$v = $g ?? ['name' => '', 'is_open' => '1', 'use_join' => '1', 'join_level' => '9', 'join_return_url' => '', 'use_comment' => '1',
    'use_job' => '0', 'use_hobby' => '0', 'use_handphone' => '0', 'use_mailing' => '1', 'header' => '', 'footer' => ''];
$chk = static fn($k) => (string) $v[$k] === '1' ? 'checked' : '';
?>
<section class="box narrow">
  <h2><?= e($title) ?></h2>
  <form method="post" action="<?= e(url('admin_group', ['no' => $g['no'] ?? null])) ?>" class="form">
    <?= csrf_field() ?>
    <label>그룹 이름 <input type="text" name="name" maxlength="20" required value="<?= e($v['name']) ?>"></label>
    <div class="opts">
      <label><input type="checkbox" name="is_open" value="1" <?= $chk('is_open') ?>> 공개 그룹</label>
      <label><input type="checkbox" name="use_join" value="1" <?= $chk('use_join') ?>> 회원 가입 받기</label>
    </div>
    <label>가입 시 레벨 (2~10) <input type="number" name="join_level" min="2" max="10" value="<?= (int) $v['join_level'] ?>"></label>
    <label>가입 후 이동할 주소 (이 사이트 안의 /경로) <input type="text" name="join_return_url" maxlength="255" value="<?= e($v['join_return_url']) ?>"></label>
    <fieldset><legend>가입 양식 항목</legend>
      <label><input type="checkbox" name="use_comment" value="1" <?= $chk('use_comment') ?>> 자기소개</label>
      <label><input type="checkbox" name="use_job" value="1" <?= $chk('use_job') ?>> 직업</label>
      <label><input type="checkbox" name="use_hobby" value="1" <?= $chk('use_hobby') ?>> 취미</label>
      <label><input type="checkbox" name="use_handphone" value="1" <?= $chk('use_handphone') ?>> 휴대폰</label>
      <label><input type="checkbox" name="use_mailing" value="1" <?= $chk('use_mailing') ?>> 메일 수신 여부</label>
    </fieldset>
    <label>상단 HTML <textarea name="header" rows="4"><?= e($v['header']) ?></textarea></label>
    <label>하단 HTML <textarea name="footer" rows="4"><?= e($v['footer']) ?></textarea></label>
    <div class="board-actions"><a class="btn" href="<?= e(url('admin')) ?>">관리자 홈</a><span class="spacer"></span><button type="submit" class="btn primary">저장</button></div>
  </form>
  <?php if ($g && Auth::isSuper()): ?>
  <form method="post" action="<?= e(url('admin_group_delete')) ?>" class="form danger-zone">
    <?= csrf_field() ?><input type="hidden" name="no" value="<?= (int) $g['no'] ?>">
    <button type="submit" class="btn danger" data-confirm="그룹을 삭제하시겠습니까?">그룹 삭제</button>
    <small class="muted">게시판과 회원이 없는 그룹만 삭제됩니다.</small>
  </form>
  <?php endif; ?>
</section>
