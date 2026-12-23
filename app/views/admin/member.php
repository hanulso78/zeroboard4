<?php $myBoards = Auth::boardList($u); ?>
<section class="box narrow">
  <h2>회원 정보 수정 - <?= e($u['user_id']) ?></h2>
  <form method="post" action="<?= e(url('admin_member')) ?>" class="form">
    <?= csrf_field() ?><input type="hidden" name="no" value="<?= (int) $u['no'] ?>">
    <label>이름 <input type="text" name="name" maxlength="20" required value="<?= e($u['name']) ?>"></label>
    <label>이메일 <input type="email" name="email" maxlength="255" value="<?= e($u['email']) ?>"></label>
    <label>홈페이지 <input type="text" name="homepage" maxlength="255" value="<?= e($u['homepage']) ?>"></label>
    <label>레벨 (1~10) <input type="number" name="level" min="1" max="10" value="<?= (int) $u['level'] ?>"></label>
    <?php if (Auth::isSuper() && (int) $u['no'] !== (int) $me['no']): ?>
      <label>권한
        <select name="is_admin">
          <option value="3" <?= (string) $u['is_admin'] === '3' ? 'selected' : '' ?>>일반 회원</option>
          <option value="2" <?= (string) $u['is_admin'] === '2' ? 'selected' : '' ?>>그룹 관리자</option>
          <option value="1" <?= (string) $u['is_admin'] === '1' ? 'selected' : '' ?>>최고 관리자</option>
        </select>
      </label>
      <label>그룹
        <select name="group_no"><?php foreach ($groups as $g): ?><option value="<?= (int) $g['no'] ?>" <?= (int) $g['no'] === (int) $u['group_no'] ? 'selected' : '' ?>><?= e($g['name']) ?></option><?php endforeach; ?></select>
      </label>
    <?php endif; ?>
    <?php if (Auth::isGroupAdmin((int) $u['group_no'])): ?>
    <fieldset><legend>게시판 관리자로 지정</legend>
      <?php foreach ($boards as $bd): ?>
        <label><input type="checkbox" name="board_name[]" value="<?= (int) $bd['no'] ?>" <?= in_array((int) $bd['no'], $myBoards, true) ? 'checked' : '' ?>> <?= e($bd['name']) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <?php endif; ?>
    <label>새 비밀번호 (바꿀 때만) <input type="password" name="new_password" maxlength="200" autocomplete="new-password"></label>
    <div class="board-actions"><a class="btn" href="<?= e(url('admin_members', ['group_no' => $u['group_no']])) ?>">목록</a><span class="spacer"></span><button type="submit" class="btn primary">저장</button></div>
  </form>
  <?php if ((int) $u['no'] !== (int) $me['no']): ?>
  <form method="post" action="<?= e(url('admin_member_delete')) ?>" class="form danger-zone">
    <?= csrf_field() ?><input type="hidden" name="no" value="<?= (int) $u['no'] ?>">
    <button type="submit" class="btn danger" data-confirm="이 회원을 삭제하시겠습니까?">회원 삭제</button>
  </form>
  <?php endif; ?>
</section>
