<?php
/** @var string $content */
$me = Auth::member();
$flashes = take_flash();
$bctx = $b ?? null;
?><!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? '') !== '' ? $title . ' - ' . cfg('site_name') : cfg('site_name')) ?></title>
<link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
<script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<body>
<!--
<?= e(@file_get_contents(ZB_ROOT . '/license.txt') ?: '') ?>
-->
<header class="topbar">
  <a class="brand" href="<?= e(url('home')) ?>"><?= e(cfg('site_name')) ?></a>
  <nav class="usernav">
    <?php if ($me): ?>
      <a href="<?= e(url('member', ['member_no' => $me['no']])) ?>"><strong><?= e($me['name']) ?></strong>님</a>
      <a href="<?= e(url('memo')) ?>">쪽지<?= (string) $me['new_memo'] === '1' ? ' <span class="badge">새 쪽지</span>' : '' ?></a>
      <a href="<?= e(url('modify')) ?>">정보수정</a>
      <?php if (Auth::canUseAdmin()): ?><a href="<?= e(url('admin')) ?>">관리자</a><?php endif; ?>
      <form method="post" action="<?= e(url('logout')) ?>" class="inline">
        <?= csrf_field() ?><input type="hidden" name="s_url" value="<?= e(current_url()) ?>">
        <button type="submit" class="linkbtn">로그아웃</button>
      </form>
    <?php else: ?>
      <a href="<?= e(url('login', ['s_url' => current_url()])) ?>">로그인</a>
      <a href="<?= e(url('join', $bctx ? ['group_no' => $bctx['setup']['group_no']] : [])) ?>">회원가입</a>
    <?php endif; ?>
  </nav>
</header>
<main class="wrap">
<?php foreach ($flashes as $f): ?><div class="flash"><?= e($f) ?></div><?php endforeach; ?>
<?php if ($bctx): ?><?= (string) ($bctx['group']['header'] ?? '') !== '' ? Html::sanitize((string) $bctx['group']['header']) : '' ?><?= (string) $bctx['setup']['header'] !== '' ? Html::sanitize((string) $bctx['setup']['header']) : '' ?><?php endif; ?>
<?= $content ?>
<?php if ($bctx): ?><?= (string) $bctx['setup']['footer'] !== '' ? Html::sanitize((string) $bctx['setup']['footer']) : '' ?><?= (string) ($bctx['group']['footer'] ?? '') !== '' ? Html::sanitize((string) $bctx['group']['footer']) : '' ?><?php endif; ?>
</main>
<footer class="copyright">
  <small>Copyright 1999-<?= date('Y') ?></small> <a href="http://www.zeroboard.com" target="_blank" rel="noopener">Zeroboard</a>
</footer>
</body>
</html>
