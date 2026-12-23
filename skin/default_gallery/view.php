<?php
$tc_btn = function ($a, $label) {
    return eregi("Zeroboard", $a) ? '' : str_replace('<a ', '<a class="btn" ', $a) . $label . '</a>';
};
$tc_imgs = [];
$tc_other = [];
foreach ($zb_files as $tc_i => $tc_f) {
    if ($tc_f['image']) $tc_imgs[$tc_i] = $tc_f; else $tc_other[$tc_i] = $tc_f;
}
$tc_first = $tc_imgs ? array_key_first($tc_imgs) : 0;
?>
<table class="tc-view" width="<?=$width?>" cellspacing=1 cellpadding=0>
<tr>
  <th><?php if ($setup['use_category'] && trim($category_name) !== '&nbsp;') echo '<span class="muted">[' . $category_name . ']</span> '; ?><?=$subject?></th>
</tr>
<tr>
  <td class="info">
    글쓴이 <b><?=$name?></b>
    &nbsp;·&nbsp; <?=$date?>
    &nbsp;·&nbsp; 조회 <b><?=number_format($hit)?></b>
    &nbsp;·&nbsp; 추천 <b><?=$vote?></b>
    <?php if ($tc_imgs) echo '&nbsp;·&nbsp; 사진 <b>' . count($tc_imgs) . '</b>장'; ?>
    <?php if ($homepage) echo '&nbsp;·&nbsp; ' . $homepage; ?>
  </td>
</tr>
<?php if ($tc_imgs) { ?>
<tr>
  <td class="tg-photo">
    <a id="tg-main-link" href="<?=$tc_imgs[$tc_first]['inline']?>" target="_blank" title="원본 보기"><img id="tg-main" src="<?=$tc_imgs[$tc_first]['medium']?>" alt="<?=$tc_imgs[$tc_first]['name']?>"></a>
    <?php if (count($tc_imgs) > 1) { ?>
    <div class="tg-strip">
      <?php foreach ($tc_imgs as $tc_i => $tc_f) { ?>
      <a href="<?=$tc_f['inline']?>" class="tg-thumb<?=$tc_i == $tc_first ? ' on' : ''?>" data-i="<?=$tc_i?>" data-medium="<?=$tc_f['medium']?>" onclick="return tgShow(this)"><img src="<?=$tc_f['thumb']?>" alt="<?=$tc_f['name']?>"></a>
      <?php } ?>
    </div>
    <?php } ?>
    <?php foreach ($tc_imgs as $tc_i => $tc_f) { ?>
    <div class="tg-exif" id="tg-exif-<?=$tc_i?>"<?=$tc_i == $tc_first ? '' : ' hidden'?>>
      <span class="tg-fname"><a href="<?=$tc_f['link']?>"><?=$tc_f['name']?></a> (<?=$tc_f['size']?>, 받은 수 <?=$tc_f['count']?>)</span>
      <?php foreach ($tc_f['exif'] as $tc_k => $tc_v) { ?><span><b><?=$tc_k?></b> <?=$tc_v?></span><?php } ?>
    </div>
    <?php } ?>
  </td>
</tr>
<?php } ?>
<?=$hide_sitelink1_start?><tr><td class="att">링크 #1 : <?=$sitelink1?></td></tr><?=$hide_sitelink1_end?>
<?=$hide_sitelink2_start?><tr><td class="att">링크 #2 : <?=$sitelink2?></td></tr><?=$hide_sitelink2_end?>
<?php foreach ($tc_other as $tc_i => $tc_f) { ?>
<tr><td class="att">첨부 #<?=$tc_i?> : <a href="<?=$tc_f['link']?>"><?=$tc_f['name']?></a> (<?=$tc_f['size']?>, 받은 수 <?=$tc_f['count']?>)</td></tr>
<?php } ?>
<tr>
  <td class="body">
    <?=$memo?>
    <?php if ($ip) echo '<div class="ip">' . $ip . '</div>'; ?>
  </td>
</tr>
</table>
<script>
function tgShow(a) {
  var main = document.getElementById('tg-main');
  main.src = a.getAttribute('data-medium');
  main.alt = a.querySelector('img').alt;
  document.getElementById('tg-main-link').href = a.href;
  var t = document.querySelectorAll('.tg-thumb');
  for (var k = 0; k < t.length; k++) t[k].className = 'tg-thumb' + (t[k] === a ? ' on' : '');
  var x = document.querySelectorAll('.tg-exif');
  for (var k = 0; k < x.length; k++) x[k].hidden = x[k].id !== 'tg-exif-' + a.getAttribute('data-i');
  return false;
}
</script>
<table class="tc-tools" width="<?=$width?>" cellspacing=0 cellpadding=0>
<tr>
  <td>
    <?=$tc_btn($a_reply, '답글')?>
    <?=$tc_btn($a_modify, '수정')?>
    <?=$tc_btn($a_delete, '삭제')?>
    <?=$tc_btn($a_vote, '추천')?>
  </td>
  <td align=right>
    <?=$tc_btn($a_list, '목록')?>
    <?=str_replace('class="btn"', 'class="btn primary"', $tc_btn($a_write, '사진 올리기'))?>
  </td>
</tr>
</table>
<?=$hide_comment_start?>
<table width="<?=$width?>" cellspacing=0 cellpadding=0 class="tc-box"><tr><td class="small muted" style="padding-top:8px">코멘트 <?=$comment_num ? $comment_num : '[0]'?></td></tr></table>
<?=$hide_comment_end?>
