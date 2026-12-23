<?php
$setup = $b['setup'];
$useCat = (string) $setup['use_category'] === '1';
$num = $total - ($s['page'] - 1) * $per;
$sortLink = static function (string $col) use ($b, $s): string {
    $desc = ($s['select_arrange'] === $col && $s['desc'] === 'asc') ? 'desc' : 'asc';
    return url('list', ['id' => $b['id'], 'select_arrange' => $col, 'desc' => $desc, 'category' => $s['category'] ?: null]);
};
?>
<section class="board">
  <div class="board-head">
    <h2><a href="<?= e(url('list', ['id' => $b['id']])) ?>"><?= e($setup['title'] ?: $b['id']) ?></a></h2>
    <div class="muted">전체 <?= (int) $total ?>개 · <?= (int) $s['page'] ?>/<?= (int) $pages ?> 페이지</div>
  </div>

  <?php if ($useCat && $b['cats']): ?>
  <nav class="cats">
    <a href="<?= e(url('list', ['id' => $b['id']])) ?>" class="<?= $s['category'] ? '' : 'on' ?>">전체</a>
    <?php foreach ($b['cats'] as $c): ?>
      <a href="<?= e(url('list', ['id' => $b['id'], 'category' => $c['no']])) ?>" class="<?= $s['category'] === (int) $c['no'] ? 'on' : '' ?>"><?= e($c['name']) ?> <span class="muted"><?= (int) $c['num'] ?></span></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>

  <form method="post" action="<?= e(burl('delete_selected', $b, $s)) ?>" id="cartform">
  <?= csrf_field() ?>
  <table class="list">
    <thead><tr>
      <?php if ($b['admin']): ?><th class="c-chk"><input type="checkbox" data-checkall="cart[]" aria-label="전체 선택"></th><?php endif; ?>
      <th class="c-no"><a href="<?= e($sortLink('headnum')) ?>">번호</a></th>
      <?php if ($useCat): ?><th class="c-cat">분류</th><?php endif; ?>
      <th><a href="<?= e($sortLink('subject')) ?>">제목</a></th>
      <th class="c-name"><a href="<?= e($sortLink('name')) ?>">이름</a></th>
      <th class="c-date"><a href="<?= e($sortLink('reg_date')) ?>">날짜</a></th>
      <th class="c-num"><a href="<?= e($sortLink('hit')) ?>">조회</a></th>
      <th class="c-num"><a href="<?= e($sortLink('vote')) ?>">추천</a></th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $notice = (int) $r['headnum'] <= ZB_NOTICE;
        $subj = Html::highlight(cut_str((string) $r['subject'], (int) $setup['cut_length']), $s['ss'] === 'on' ? $s['keyword'] : '');
        $name = Html::highlight((string) $r['name'], $s['sn'] === 'on' ? $s['keyword'] : '');
        $new = time() - (int) $r['reg_date'] < 43200;
    ?>
      <tr class="<?= $notice ? 'notice' : '' ?><?= (int) $r['no'] === $prevNo ? ' current' : '' ?>">
        <?php if ($b['admin']): ?><td class="c-chk"><input type="checkbox" name="cart[]" value="<?= (int) $r['no'] ?>"></td><?php endif; ?>
        <td class="c-no"><?= $notice ? '<span class="tag">공지</span>' : ((int) $r['no'] === $prevNo ? '▶' : (int) $num) ?></td>
        <?php if ($useCat): ?><td class="c-cat"><?= e($b['cats'][(int) $r['category']]['name'] ?? '') ?></td><?php endif; ?>
        <td class="c-subject d<?= min(15, (int) $r['depth']) ?>">
          <?php if ((int) $r['depth'] > 0): ?><span class="re">↳</span><?php endif; ?>
          <?php if ((string) $r['is_secret'] === '1'): ?><span class="icon" title="비밀글">🔒</span><?php endif; ?>
          <?php if (can($b, 'view')): ?>
            <a href="<?= e(burl('view', $b, $s, ['no' => $r['no']])) ?>"<?= $r['preview'] !== '' ? ' title="' . e($r['preview']) . '"' : '' ?>><?= $subj ?></a>
          <?php else: ?><?= $subj ?><?php endif; ?>
          <?php if ((int) $r['total_comment'] > 0): ?><span class="cmt">[<?= (int) $r['total_comment'] ?>]</span><?php endif; ?>
          <?php if ($r['s_file_name1'] || $r['s_file_name2']): ?><span class="icon" title="첨부파일">📎</span><?php endif; ?>
          <?php if ($new): ?><span class="new">N</span><?php endif; ?>
        </td>
        <td class="c-name"><?php if ((int) $r['ismember']): ?><a href="<?= e(url('member', ['member_no' => $r['ismember']])) ?>"><?= $name ?></a><?php else: ?><?= $name ?><?php endif; ?></td>
        <td class="c-date" title="<?= e(fmt_date($r['reg_date'], 'Y-m-d H:i:s')) ?>"><?= e(fmt_date($r['reg_date'], 'Y/m/d')) ?></td>
        <td class="c-num"><?= (int) $r['hit'] ?></td>
        <td class="c-num"><?= (int) $r['vote'] ?></td>
      </tr>
    <?php if (!$notice) $num--; endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">게시물이 없습니다.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <div class="board-actions">
    <?php if ($b['admin'] && $rows): ?><button type="submit" class="btn danger" data-confirm="선택한 글을 삭제하시겠습니까? (답글도 함께 삭제됩니다)">선택 삭제</button><?php endif; ?>
    <span class="spacer"></span>
    <?php if ($b['admin']): ?><a class="btn" href="<?= e(url('admin_board', ['no' => $setup['no']])) ?>">설정</a><?php endif; ?>
    <a class="btn" href="<?= e(url('list', ['id' => $b['id']])) ?>">목록</a>
    <?php if (can($b, 'write')): ?><a class="btn primary" href="<?= e(burl('write', $b, $s, ['mode' => 'write'])) ?>">글쓰기</a><?php endif; ?>
  </div>
  </form>

  <?php
  $link = static fn(int $p) => url('list', ['id' => $b['id']] + array_merge(state_params($s), ['page' => $p > 1 ? $p : null]));
  echo View::fetch('pager', ['page' => $s['page'], 'pages' => $pages, 'link' => $link, 'show' => (int) $setup['page_num']]);
  ?>

  <form class="search" method="get" action="<?= e(base_url() . '/index.php') ?>">
    <input type="hidden" name="act" value="list">
    <input type="hidden" name="id" value="<?= e($b['id']) ?>">
    <?php if ($s['category']): ?><input type="hidden" name="category" value="<?= (int) $s['category'] ?>"><?php endif; ?>
    <label><input type="checkbox" name="sn" value="on" <?= $s['sn'] === 'on' && $s['keyword'] !== '' ? 'checked' : '' ?>> 이름</label>
    <label><input type="checkbox" name="ss" value="on" <?= $s['ss'] === 'on' ? 'checked' : '' ?>> 제목</label>
    <label><input type="checkbox" name="sc" value="on" <?= $s['sc'] === 'on' ? 'checked' : '' ?>> 내용</label>
    <input type="search" name="keyword" value="<?= e($s['keyword']) ?>" maxlength="100" placeholder="검색어">
    <button type="submit" class="btn">검색</button>
    <?php if ($s['keyword'] !== ''): ?><a class="btn" href="<?= e(url('list', ['id' => $b['id']])) ?>">취소</a><?php endif; ?>
  </form>
</section>
