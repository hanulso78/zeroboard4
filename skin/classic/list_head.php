<?php $coloring = 0; $tc_rows = 0; ?>
<form method=post name=list action=list_all.php style="margin:0">
<input type=hidden name=page value="<?=$page?>">
<input type=hidden name=id value="<?=$id?>">
<input type=hidden name=select_arrange value="<?=$select_arrange?>">
<input type=hidden name=desc value="<?=$desc?>">
<input type=hidden name=page_num value="<?=$page_num?>">
<input type=hidden name=selected>
<input type=hidden name=exec>
<input type=hidden name=keyword value="<?=$keyword?>">
<input type=hidden name=sn value="<?=$sn?>">
<input type=hidden name=ss value="<?=$ss?>">
<input type=hidden name=sc value="<?=$sc?>">
<table class="tc-list" width="<?=$width?>" cellspacing=1 cellpadding=0>
<col width=54><?=$hide_category_start?><col width=80><?=$hide_category_end?><col><col width=110><col width=82><col width=44><col width=44>
<tr>
  <th><?=$a_no?>번호</a></th>
  <?=$hide_category_start?><th>분류</th><?=$hide_category_end?>
  <th><?=$a_subject?>제목</a></th>
  <th><?=$a_name?>글쓴이</a></th>
  <th><?=$a_date?>날짜</a></th>
  <th><?=$a_vote?>추천</a></th>
  <th><?=$a_hit?>조회</a></th>
</tr>
