<?php
$setup = $b['setup'];
$action = burl('write', $b, $s, ['mode' => $mode, 'no' => $mode === 'write' ? null : $no]);
?>
<section class="board">
  <div class="board-head"><h2><?= e($setup['title'] ?: $b['id']) ?> · <?= e($title) ?></h2></div>
  <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form write">
    <?= csrf_field() ?>
    <?php if ($guest): ?>
      <label>이름 <input type="text" name="name" maxlength="20" required value="<?= e($f['name']) ?>"></label>
    <?php endif; ?>
    <?php if ($needPassword): ?>
      <label>비밀번호 <input type="password" name="password" maxlength="200" required autocomplete="<?= $mode === 'modify' ? 'current-password' : 'new-password' ?>">
        <?php if ($mode === 'modify'): ?><small class="muted">글 작성 시 입력한 비밀번호</small><?php endif; ?></label>
    <?php endif; ?>
    <?php if ($guest): ?>
      <label>이메일 <input type="email" name="email" maxlength="255" value="<?= e($f['email']) ?>"></label>
      <label>홈페이지 <input type="text" name="homepage" maxlength="255" value="<?= e($f['homepage']) ?>"></label>
    <?php endif; ?>

    <?php if ($b['cats']): ?>
      <label>분류
        <select name="category">
          <?php foreach ($b['cats'] as $c): ?><option value="<?= (int) $c['no'] ?>" <?= (int) $f['category'] === (int) $c['no'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>

    <div class="opts">
      <?php if ($canNotice): ?><label><input type="checkbox" name="notice" value="1" <?= $f['notice'] ? 'checked' : '' ?>> 공지</label><?php endif; ?>
      <?php if ((string) $setup['use_secret'] === '1'): ?><label><input type="checkbox" name="is_secret" value="1" <?= $f['is_secret'] ? 'checked' : '' ?>> 비밀글</label><?php endif; ?>
      <?php if ($htmlMode !== 'none'): ?>
        <label>HTML
          <select name="use_html">
            <option value="0" <?= (int) $f['use_html'] === 0 ? 'selected' : '' ?>>사용 안 함</option>
            <option value="1" <?= (int) $f['use_html'] === 1 ? 'selected' : '' ?>>사용 (자동 줄바꿈)</option>
            <option value="2" <?= (int) $f['use_html'] === 2 ? 'selected' : '' ?>>사용</option>
          </select>
        </label>
        <?php if ($htmlMode === 'partial'): ?><small class="muted">허용 태그: <?= e(implode(', ', partial_tags($setup))) ?></small><?php endif; ?>
      <?php endif; ?>
      <?php if (cfg('mail.enabled')): ?><label><input type="checkbox" name="reply_mail" value="1" <?= $f['reply_mail'] ? 'checked' : '' ?>> 답글을 메일로 받기</label><?php endif; ?>
    </div>

    <label>제목 <input type="text" name="subject" maxlength="250" required value="<?= e($f['subject']) ?>"></label>
    <label>내용 <textarea name="memo" rows="16" required><?= e($f['memo']) ?></textarea></label>

    <?php if ((string) $setup['use_homelink'] === '1'): ?>
      <label>링크 #1 <input type="url" name="sitelink1" maxlength="255" value="<?= e($f['sitelink1']) ?>"></label>
      <label>링크 #2 <input type="url" name="sitelink2" maxlength="255" value="<?= e($f['sitelink2']) ?>"></label>
    <?php endif; ?>

    <?php if ((string) $setup['use_pds'] === '1'): ?>
      <?php foreach ([1, 2] as $i): ?>
        <label>파일 #<?= $i ?> <input type="file" name="file<?= $i ?>">
          <small class="muted">최대 <?= e(fmt_size((int) $setup['max_upload_size'])) ?><?= $setup['pds_ext' . $i] ? ' · 허용: ' . e($setup['pds_ext' . $i]) : '' ?></small>
          <?php if ($mode === 'modify' && $src && $src['s_file_name' . $i]): ?>
            <span class="muted">현재: <?= e($src['s_file_name' . $i]) ?></span>
            <label class="inline"><input type="checkbox" name="del_file<?= $i ?>" value="1"> 삭제</label>
          <?php endif; ?>
        </label>
      <?php endforeach; ?>
    <?php endif; ?>

    <div class="board-actions">
      <span class="spacer"></span>
      <a class="btn" href="<?= e($mode === 'write' ? burl('list', $b, $s) : burl('view', $b, $s, ['no' => $no])) ?>">취소</a>
      <button type="submit" class="btn primary">작성 완료</button>
    </div>
  </form>
</section>
