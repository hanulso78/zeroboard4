<?php
$v = $bd ?? [
    'title' => '', 'skinname' => 'default', 'table_width' => 95, 'header' => '', 'footer' => '', 'memo_num' => 15, 'page_num' => 8, 'cut_length' => 0,
    'max_upload_size' => 2097152, 'use_category' => '0', 'use_html' => '1', 'use_filter' => '1', 'use_status' => '1',
    'use_pds' => '0', 'pds_ext1' => '', 'pds_ext2' => '', 'max_files' => 2, 'use_homelink' => '0', 'use_autolink' => '1', 'use_comment' => '1',
    'use_showreply' => '1', 'use_secret' => '1', 'grant_html' => 2, 'grant_list' => 10, 'grant_view' => 10,
    'grant_comment' => 10, 'grant_write' => 10, 'grant_reply' => 10, 'grant_delete' => 1, 'grant_notice' => 1,
    'grant_view_secret' => 1, 'filter' => '', 'avoid_tag' => 'b,i,u,font,br,p,span,a,img,strong,em', 'avoid_ip' => '',
];
$chk = static fn($k) => (string) $v[$k] === '1' ? 'checked' : '';
$grants = ['grant_list' => '목록 보기', 'grant_view' => '글 읽기', 'grant_write' => '글 쓰기', 'grant_reply' => '답글 쓰기',
    'grant_comment' => '코멘트 쓰기', 'grant_delete' => '남의 글 수정/삭제', 'grant_notice' => '공지 쓰기',
    'grant_view_secret' => '비밀글 보기', 'grant_html' => 'HTML 전체 사용'];
?>
<section class="box">
  <h2><?= e($title) ?><?= $bd ? ' - ' . e($bd['name']) : '' ?></h2>
  <form method="post" action="<?= e(url('admin_board', ['no' => $bd['no'] ?? null])) ?>" class="form">
    <?= csrf_field() ?>
    <?php if (!$bd): ?>
      <label>게시판 이름(영문) <input type="text" name="name" maxlength="40" pattern="[A-Za-z0-9_]{1,40}" required></label>
      <label>그룹
        <select name="group_no"><?php foreach ($groups as $g): ?><option value="<?= (int) $g['no'] ?>" <?= (int) $g['no'] === $groupNo ? 'selected' : '' ?>><?= e($g['name']) ?></option><?php endforeach; ?></select>
      </label>
    <?php endif; ?>
    <label>제목 <input type="text" name="title" maxlength="255" value="<?= e($v['title']) ?>"></label>
    <div class="grid3">
      <label>화면(스킨)
        <select name="skinname">
          <option value="default">기본 화면</option>
          <?php foreach (LegacySkin::available() as $sk): ?><option value="<?= e($sk) ?>" <?= (string) $v['skinname'] === $sk ? 'selected' : '' ?>><?= e($sk) ?> (기존 스킨)</option><?php endforeach; ?>
        </select>
      </label>
      <label>게시판 폭(100 이하는 %) <input type="number" name="table_width" min="10" max="3000" value="<?= (int) $v['table_width'] ?>"></label>
    </div>
    <p class="muted">기존 스킨은 skin/ 폴더에 넣으면 여기에 나타납니다. 기존 스킨 화면에서는 스킨의 인라인 스크립트 때문에 보안 정책(CSP)이 조금 완화됩니다.</p>
    <div class="grid3">
      <label>한 페이지 글 수 <input type="number" name="memo_num" min="1" max="200" value="<?= (int) $v['memo_num'] ?>"></label>
      <label>페이지 링크 수 <input type="number" name="page_num" min="1" max="50" value="<?= (int) $v['page_num'] ?>"></label>
      <label>제목 길이 제한(0=없음) <input type="number" name="cut_length" min="0" value="<?= (int) $v['cut_length'] ?>"></label>
    </div>
    <fieldset><legend>기능</legend>
      <label><input type="checkbox" name="use_category" value="1" <?= $chk('use_category') ?>> 카테고리</label>
      <label><input type="checkbox" name="use_comment" value="1" <?= $chk('use_comment') ?>> 코멘트</label>
      <label><input type="checkbox" name="use_secret" value="1" <?= $chk('use_secret') ?>> 비밀글</label>
      <label><input type="checkbox" name="use_showreply" value="1" <?= $chk('use_showreply') ?>> 목록에 답글 표시</label>
      <label><input type="checkbox" name="use_homelink" value="1" <?= $chk('use_homelink') ?>> 링크 입력</label>
      <label><input type="checkbox" name="use_autolink" value="1" <?= $chk('use_autolink') ?>> 자동 링크</label>
      <label><input type="checkbox" name="use_status" value="1" <?= $chk('use_status') ?>> 목록에서 내용 미리보기</label>
      <label><input type="checkbox" name="use_filter" value="1" <?= $chk('use_filter') ?>> 금지어 필터</label>
    </fieldset>
    <label>HTML 사용
      <select name="use_html">
        <option value="0" <?= (int) $v['use_html'] === 0 ? 'selected' : '' ?>>사용 안 함</option>
        <option value="1" <?= (int) $v['use_html'] === 1 ? 'selected' : '' ?>>일부 태그만 (아래 목록)</option>
        <option value="2" <?= (int) $v['use_html'] === 2 ? 'selected' : '' ?>>모두 허용 (안전한 태그만 남김)</option>
      </select>
    </label>
    <label>일부 허용 태그 (쉼표 구분) <input type="text" name="avoid_tag" value="<?= e($v['avoid_tag']) ?>"></label>
    <fieldset><legend>자료실</legend>
      <label><input type="checkbox" name="use_pds" value="1" <?= $chk('use_pds') ?>> 파일 업로드</label>
      <label>최대 크기(byte) <input type="number" name="max_upload_size" min="0" value="<?= (int) $v['max_upload_size'] ?>"></label>
      <label>첨부 파일 개수 (1~20) <input type="number" name="max_files" min="1" max="20" value="<?= (int) $v['max_files'] ?>"></label>
      <label>파일 #1 허용 확장자 (비우면 모두, 위험한 형식은 항상 차단) <input type="text" name="pds_ext1" value="<?= e($v['pds_ext1']) ?>"></label>
      <label>파일 #2 이후 허용 확장자 <input type="text" name="pds_ext2" value="<?= e($v['pds_ext2']) ?>"></label>
    </fieldset>
    <fieldset><legend>권한 (해당 레벨 이하만 가능, 1=최고 ~ 10=비회원)</legend>
      <div class="grid3">
      <?php foreach ($grants as $k => $label): ?>
        <label><?= e($label) ?> <input type="number" name="<?= e($k) ?>" min="1" max="10" value="<?= (int) $v[$k] ?>"></label>
      <?php endforeach; ?>
      </div>
    </fieldset>
    <label>금지어 (쉼표 구분) <textarea name="filter" rows="2"><?= e($v['filter']) ?></textarea></label>
    <label>차단 IP (쉼표 구분, 앞부분 일치. 예: 10.0.0.) <textarea name="avoid_ip" rows="2"><?= e($v['avoid_ip']) ?></textarea></label>
    <label>상단 HTML <textarea name="header" rows="3"><?= e($v['header']) ?></textarea></label>
    <label>하단 HTML <textarea name="footer" rows="3"><?= e($v['footer']) ?></textarea></label>
    <div class="board-actions"><a class="btn" href="<?= e(url('admin')) ?>">관리자 홈</a>
      <?php if ($bd): ?><a class="btn" href="<?= e(url('list', ['id' => $bd['name']])) ?>">게시판 보기</a><?php endif; ?>
      <span class="spacer"></span><button type="submit" class="btn primary">저장</button></div>
  </form>
  <?php if ($bd && Auth::isGroupAdmin((int) $bd['group_no'])): ?>
  <form method="post" action="<?= e(url('admin_board_delete')) ?>" class="form danger-zone">
    <?= csrf_field() ?><input type="hidden" name="no" value="<?= (int) $bd['no'] ?>">
    <label>게시판 삭제 - 확인을 위해 게시판 이름 입력 <input type="text" name="confirm_name" required></label>
    <button type="submit" class="btn danger" data-confirm="게시판과 모든 글, 첨부파일이 삭제됩니다. 계속할까요?">게시판 삭제</button>
  </form>
  <?php endif; ?>
</section>
