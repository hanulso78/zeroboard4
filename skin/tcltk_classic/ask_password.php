<?php include "$dir/_color.php"; ?>
<br><br>
<form method=post name=delete action="<?=$target?>" style="margin:0">
<input type=hidden name=id value="<?=$id?>">
<input type=hidden name=no value="<?=$no?>">
<input type=hidden name=c_no value="<?=$c_no?>">
<table class="tc-view" width=320 cellspacing=1 cellpadding=0 align=center>
<tr><th style="text-align:center;font-size:13px"><?=$title?></th></tr>
<?php if (!$member['no']) { ?>
<tr><td align=center style="padding:14px">비밀번호 <?=str_replace('class=input', 'class=in', $input_password)?></td></tr>
<?php } ?>
<tr><td align=center style="padding:8px">
  <input type=submit class="btn" value="확인" accesskey="s">
  <input type=button class="btn" value="이전 화면" onclick="history.back()">
</td></tr>
</table>
</form>
<br><br>
