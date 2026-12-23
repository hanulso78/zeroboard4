<?php
$setup = $b['setup'];
$m = $b['member'];
?>
<section class="board">
  <div class="board-head">
    <h2><a href="<?= e(burl('list', $b, $s)) ?>"><?= e($setup['title'] ?: $b['id']) ?></a></h2>
  </div>

  <article class="post">
    <header>
      <h3>
        <?php if ((int) $d['headnum'] <= ZB_NOTICE): ?><span class="tag">공지</span><?php endif; ?>
        <?php if ((string) $d['is_secret'] === '1'): ?><span class="icon" title="비밀글">🔒</span><?php endif; ?>
        <?php if ($b['cats'] && isset($b['cats'][(int) $d['category']])): ?><span class="muted">[<?= e($b['cats'][(int) $d['category']]['name']) ?>]</span><?php endif; ?>
        <?= e($d['subject']) ?>
      </h3>
      <dl class="meta">
        <dt>이름</dt><dd><?php if ((int) $d['ismember']): ?><a href="<?= e(url('member', ['member_no' => $d['ismember']])) ?>"><?= e($d['name']) ?></a><?php else: ?><?= e($d['name']) ?><?php endif; ?></dd>
        <?php if ($d['homepage']): ?><dt>홈페이지</dt><dd><a href="<?= e($d['homepage']) ?>" target="_blank" rel="nofollow noopener noreferrer"><?= e($d['homepage']) ?></a></dd><?php endif; ?>
        <dt>날짜</dt><dd><?= e(fmt_date($d['reg_date'], 'Y-m-d H:i:s')) ?></dd>
        <dt>조회</dt><dd><?= (int) $d['hit'] ?></dd>
        <dt>추천</dt><dd><?= (int) $d['vote'] ?></dd>
        <?php if ($b['admin']): ?><dt>IP</dt><dd><?= e($d['ip']) ?></dd><?php endif; ?>
      </dl>
      <?php foreach (['sitelink1', 'sitelink2'] as $k): if ($d[$k]): ?>
        <div class="link">링크: <a href="<?= e($d[$k]) ?>" target="_blank" rel="nofollow noopener noreferrer"><?= e($d[$k]) ?></a></div>
      <?php endif; endforeach; ?>
      <?php foreach ($files as $i => $f): ?>
        <div class="file">파일: <a href="<?= e(url('download', ['id' => $b['id'], 'no' => $d['no'], 'f' => $i])) ?>"><?= e($f['name']) ?></a>
          <span class="muted">(<?= e(fmt_size($f['size'])) ?>, 다운로드 <?= (int) $f['count'] ?>회)</span>
          <?php if (!$f['exists']): ?><span class="muted">- 파일 없음</span><?php endif; ?></div>
      <?php endforeach; ?>
    </header>

    <div class="content">
      <?php foreach ($files as $i => $f): if ($f['image']): ?>
        <p><img class="attach" src="<?= e(url('download', ['id' => $b['id'], 'no' => $d['no'], 'f' => $i, 'inline' => 1])) ?>" alt="<?= e($f['name']) ?>"></p>
      <?php endif; endforeach; ?>
      <?= $memoHtml ?>
    </div>

    <div class="post-actions">
      <?php if ($canVote): ?>
        <form method="post" action="<?= e(burl('vote', $b, $s, ['no' => $d['no']])) ?>" class="inline"><?= csrf_field() ?><button class="btn" type="submit">추천</button></form>
      <?php endif; ?>
      <span class="spacer"></span>
      <a class="btn" href="<?= e(burl('list', $b, $s, ['prev_no' => $d['no']])) ?>">목록</a>
      <?php if (can($b, 'reply') && (int) $d['headnum'] > ZB_NOTICE): ?><a class="btn" href="<?= e(burl('write', $b, $s, ['mode' => 'reply', 'no' => $d['no']])) ?>">답글</a><?php endif; ?>
      <?php if ($access !== 'deny'): ?>
        <a class="btn" href="<?= e(burl('write', $b, $s, ['mode' => 'modify', 'no' => $d['no']])) ?>">수정</a>
        <?php if (!(int) $d['child'] || $b['admin']): ?><a class="btn danger" href="<?= e(burl('delete', $b, $s, ['no' => $d['no']])) ?>">삭제</a><?php endif; ?>
      <?php endif; ?>
      <?php if (can($b, 'write')): ?><a class="btn primary" href="<?= e(burl('write', $b, $s, ['mode' => 'write'])) ?>">글쓰기</a><?php endif; ?>
    </div>
  </article>

  <?php if ((string) $setup['use_comment'] === '1'): ?>
  <section class="comments">
    <h4>코멘트 <?= count($comments) ?></h4>
    <?php foreach ($comments as $c): ?>
      <div class="comment" id="c<?= (int) $c['no'] ?>">
        <div class="c-head">
          <strong><?php if ((int) $c['ismember']): ?><a href="<?= e(url('member', ['member_no' => $c['ismember']])) ?>"><?= e($c['name']) ?></a><?php else: ?><?= e($c['name']) ?><?php endif; ?></strong>
          <span class="muted"><?= e(fmt_date($c['reg_date'], 'Y-m-d H:i')) ?><?= $b['admin'] ? ' · ' . e($c['ip']) : '' ?></span>
          <?php if (owner_access($b, $c) !== 'deny'): ?>
            <a class="del" href="<?= e(burl('comment_delete', $b, $s, ['no' => $d['no'], 'c_no' => $c['no']])) ?>" title="삭제">×</a>
          <?php endif; ?>
        </div>
        <div class="c-body"><?= Html::text((string) $c['memo'], (string) $setup['use_autolink'] === '1') ?></div>
      </div>
    <?php endforeach; ?>

    <?php if (can($b, 'comment')): ?>
    <form method="post" action="<?= e(burl('comment', $b, $s, ['no' => $d['no']])) ?>" class="comment-form">
      <?= csrf_field() ?>
      <?php if (!$m): ?>
        <div class="row">
          <input type="text" name="name" maxlength="20" placeholder="이름" required value="<?= e($_SESSION['zb_writer_name'] ?? '') ?>">
          <input type="password" name="password" maxlength="200" placeholder="비밀번호" required autocomplete="new-password">
        </div>
      <?php endif; ?>
      <textarea name="memo" rows="3" maxlength="10000" required placeholder="코멘트를 입력하세요"></textarea>
      <button type="submit" class="btn primary">등록</button>
    </form>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($thread): ?>
  <section class="thread">
    <h4>관련 글</h4>
    <ul>
      <?php foreach ($thread as $t): ?>
        <li class="d<?= min(15, (int) $t['depth']) ?><?= (int) $t['no'] === (int) $d['no'] ? ' current' : '' ?>">
          <a href="<?= e(burl('view', $b, $s, ['no' => $t['no']])) ?>"><?= (string) $t['is_secret'] === '1' ? '🔒 ' : '' ?><?= e($t['subject']) ?></a>
          <span class="muted"><?= e($t['name']) ?> · <?= e(fmt_date($t['reg_date'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <nav class="prevnext">
    <?php if ($prev): ?><div>▲ 윗글 <a href="<?= e(burl('view', $b, $s, ['no' => $prev['no']])) ?>"><?= e($prev['subject']) ?></a> <span class="muted"><?= e($prev['name']) ?></span></div><?php endif; ?>
    <?php if ($next): ?><div>▼ 아랫글 <a href="<?= e(burl('view', $b, $s, ['no' => $next['no']])) ?>"><?= e($next['subject']) ?></a> <span class="muted"><?= e($next['name']) ?></span></div><?php endif; ?>
  </nav>
</section>
