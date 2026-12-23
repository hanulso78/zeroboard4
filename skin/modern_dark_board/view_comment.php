<table class="tc-box" width="<?=$width?>" cellspacing=0 cellpadding=0><tr><td>
<div class="tc-cmt">
  <?php if (!eregi("Zeroboard", $a_del)) echo '<span class="del">' . $a_del . '삭제</a></span>'; ?>
  <span class="who"><b><?=$comment_name?></b></span>
  <span class="when"><?=date("Y-m-d H:i", $c_data['reg_date'])?></span>
  <?php if ($is_admin && $c_data['ip']) echo '<span class="when">' . $c_data['ip'] . '</span>'; ?>
  <div class="text"><?=str_replace("\n", "<br>", $c_memo)?></div>
</div>
</td></tr></table>
