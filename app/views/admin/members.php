<section class="box">
  <h2>회원 관리 <small class="muted">(<?= (int) $total ?>명)</small></h2>
  <form method="get" action="<?= e(base_url() . '/index.php') ?>" class="search">
    <input type="hidden" name="act" value="admin_members">
    <select name="group_no"><?php foreach ($groups as $g): ?><option value="<?= (int) $g['no'] ?>" <?= (int) $g['no'] === $gno ? 'selected' : '' ?>><?= e($g['name']) ?></option><?php endforeach; ?></select>
    <input type="search" name="keyword" value="<?= e($keyword) ?>" placeholder="아이디, 이름, 이메일">
    <button class="btn" type="submit">검색</button>
  </form>
  <table class="list">
    <thead><tr><th class="c-no">번호</th><th>아이디</th><th>이름</th><th>이메일</th><th class="c-num">레벨</th><th class="c-num">권한</th><th class="c-date">가입</th><th class="c-date">최근 로그인</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="c-no"><?= (int) $r['no'] ?></td>
        <td><a href="<?= e(url('admin_member', ['no' => $r['no']])) ?>"><?= e($r['user_id']) ?></a></td>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['email']) ?></td>
        <td class="c-num"><?= (int) $r['level'] ?></td>
        <td class="c-num"><?= ['1' => '최고', '2' => '그룹'][(string) $r['is_admin']] ?? ($r['board_name'] !== '' ? '게시판' : '') ?></td>
        <td class="c-date"><?= e(fmt_date($r['reg_date'])) ?></td>
        <td class="c-date"><?= e(fmt_date($r['last_login'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">회원이 없습니다.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <?= View::fetch('pager', ['page' => $page, 'pages' => $pages, 'link' => static fn(int $p) => url('admin_members', ['group_no' => $gno, 'keyword' => $keyword, 'page' => $p])]) ?>
</section>
