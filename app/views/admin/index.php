<?php $role = (int) $m['is_admin'] === 1 ? '최고 관리자' : ((int) $m['is_admin'] === 2 ? '그룹 관리자' : '게시판 관리자'); ?>
<section class="box">
  <h2>관리자 <small class="muted"><?= e($m['user_id']) ?> · <?= e($role) ?> · v<?= e(ZB_VERSION) ?></small></h2>

  <?php if ($groups): ?>
  <h3>그룹 <?php if (Auth::isSuper()): ?><a class="btn small" href="<?= e(url('admin_group')) ?>">그룹 추가</a><?php endif; ?></h3>
  <table class="list">
    <thead><tr><th class="c-no">번호</th><th>이름</th><th class="c-num">회원</th><th class="c-num">게시판</th><th>관리</th></tr></thead>
    <tbody>
    <?php foreach ($groups as $g): ?>
      <tr>
        <td class="c-no"><?= (int) $g['no'] ?></td>
        <td><?= e($g['name']) ?><?= (string) $g['is_open'] === '0' ? ' <span class="tag">비공개</span>' : '' ?></td>
        <td class="c-num"><?= (int) $g['member_num'] ?></td>
        <td class="c-num"><?= (int) $g['board_num'] ?></td>
        <td>
          <a href="<?= e(url('admin_group', ['no' => $g['no']])) ?>">설정</a> ·
          <a href="<?= e(url('admin_members', ['group_no' => $g['no']])) ?>">회원</a> ·
          <a href="<?= e(url('admin_board', ['group_no' => $g['no']])) ?>">게시판 추가</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h3>게시판</h3>
  <table class="list">
    <thead><tr><th class="c-no">번호</th><th>이름</th><th>제목</th><th class="c-num">그룹</th><th class="c-num">글</th><th>관리</th></tr></thead>
    <tbody>
    <?php foreach ($boards as $bd): ?>
      <tr>
        <td class="c-no"><?= (int) $bd['no'] ?></td>
        <td><a href="<?= e(url('list', ['id' => $bd['name']])) ?>"><?= e($bd['name']) ?></a></td>
        <td><?= e($bd['title']) ?></td>
        <td class="c-num"><?= (int) $bd['group_no'] ?></td>
        <td class="c-num"><?= (int) $bd['total_article'] ?></td>
        <td><a href="<?= e(url('admin_board', ['no' => $bd['no']])) ?>">설정</a> · <a href="<?= e(url('admin_category', ['no' => $bd['no']])) ?>">카테고리</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$boards): ?><tr><td colspan="6" class="empty">게시판이 없습니다.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
