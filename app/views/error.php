<section class="box narrow error">
  <h2><?= (int) ($code ?? 400) >= 500 ? '오류' : '알림' ?></h2>
  <p><?= nl2br(e($message ?? '')) ?></p>
  <p><a class="btn" href="<?= e(url('home')) ?>" data-back>이전으로</a> <a class="btn" href="<?= e(url('home')) ?>">처음으로</a></p>
</section>
