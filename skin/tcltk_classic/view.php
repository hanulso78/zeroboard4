<?php
$tc_btn = function ($a, $label) {
    return eregi("Zeroboard", $a) ? '' : str_replace('<a ', '<a class="btn" ', $a) . $label . '</a>';
};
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
    <?php if ($homepage) echo '&nbsp;·&nbsp; ' . $homepage; ?>
  </td>
</tr>
<?=$hide_sitelink1_start?><tr><td class="att">링크 #1 : <?=$sitelink1?></td></tr><?=$hide_sitelink1_end?>
<?=$hide_sitelink2_start?><tr><td class="att">링크 #2 : <?=$sitelink2?></td></tr><?=$hide_sitelink2_end?>
<?=$hide_download1_start?><tr><td class="att">첨부 #1 : <?=$a_file_link1?><?=$file_name1?></a> (<?=$file_size1?>, 받은 수 <?=$file_download1?>)</td></tr><?=$hide_download1_end?>
<?=$hide_download2_start?><tr><td class="att">첨부 #2 : <?=$a_file_link2?><?=$file_name2?></a> (<?=$file_size2?>, 받은 수 <?=$file_download2?>)</td></tr><?=$hide_download2_end?>
<tr>
  <td class="body">
    <?=$upload_image1?><?=$upload_image2?>
    <?=$memo?>
    <?php if ($ip) echo '<div class="ip">' . $ip . '</div>'; ?>
  </td>
</tr>
</table>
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
    <?=$tc_btn($a_write, '글쓰기')?>
  </td>
</tr>
</table>
<?=$hide_comment_start?>
<table width="<?=$width?>" cellspacing=0 cellpadding=0 class="tc-box"><tr><td class="small muted" style="padding-top:8px">코멘트 <?=$comment_num ? $comment_num : '[0]'?></td></tr></table>
<?=$hide_comment_end?>
