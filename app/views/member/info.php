<?php $open = static fn(string $k) => $full || ((string) $u['openinfo'] === '1' && (string) ($u['open_' . $k] ?? '0') === '1'); ?>
<section class="box narrow">
  <h2><?= e($u['name']) ?> <small class="muted"><?= e($u['user_id']) ?></small></h2>
  <dl class="info">
    <dt>레벨</dt><dd><?= (int) $u['level'] ?></dd>
    <dt>점수</dt><dd><?= (int) $u['point1'] * 10 + (int) $u['point2'] ?> (글 <?= (int) $u['point1'] ?>, 코멘트 <?= (int) $u['point2'] ?>)</dd>
    <dt>가입일</dt><dd><?= e(fmt_date($u['reg_date'], 'Y-m-d')) ?></dd>
    <?php if ($u['email'] && $open('email')): ?><dt>이메일</dt><dd><a href="mailto:<?= e($u['email']) ?>"><?= e($u['email']) ?></a></dd><?php endif; ?>
    <?php if ($u['homepage'] && $open('homepage')): ?><dt>홈페이지</dt><dd><a href="<?= e($u['homepage']) ?>" target="_blank" rel="nofollow noopener noreferrer"><?= e($u['homepage']) ?></a></dd><?php endif; ?>
    <?php if ($u['job'] && $open('job')): ?><dt>직업</dt><dd><?= e($u['job']) ?></dd><?php endif; ?>
    <?php if ($u['hobby'] && $open('hobby')): ?><dt>취미</dt><dd><?= e($u['hobby']) ?></dd><?php endif; ?>
    <?php if ($u['comment'] && $open('comment')): ?><dt>자기소개</dt><dd><?= Html::text((string) $u['comment'], false) ?></dd><?php endif; ?>
  </dl>
  <?php if ($canMemo): ?><p><a class="btn" href="<?= e(url('memo_send', ['to' => $u['no']])) ?>">쪽지 보내기</a></p><?php endif; ?>
</section>
