<table class="tc-box" width="<?=$width?>" cellspacing=0 cellpadding=0><tr><td>
<form method=post name=write action=comment_ok.php style="margin:0">
<input type=hidden name=page value="<?=$page?>">
<input type=hidden name=id value="<?=$id?>">
<input type=hidden name=no value="<?=$no?>">
<input type=hidden name=select_arrange value="<?=$select_arrange?>">
<input type=hidden name=desc value="<?=$desc?>">
<input type=hidden name=keyword value="<?=$keyword?>">
<input type=hidden name=category value="<?=$category?>">
<input type=hidden name=sn value="<?=$sn?>">
<input type=hidden name=ss value="<?=$ss?>">
<input type=hidden name=sc value="<?=$sc?>">
<div class="tc-panel">
<table width="100%" cellspacing=0 cellpadding=0>
<?php if (!$member['no']) { ?>
<tr>
  <td class="lbl">이름</td>
  <td><?=str_replace('class=input', 'class=in', $c_name)?>
  <?=$hide_c_password_start?>&nbsp; <span class="lbl" style="color:var(--accent);font-weight:bold">비밀번호</span> <input type=password name=password size=10 maxlength=20 class="in"><?=$hide_c_password_end?></td>
</tr>
<?php } ?>
<tr>
  <td class="lbl">코멘트</td>
  <td>
    <table width="100%" cellspacing=0 cellpadding=0><tr>
      <td><textarea name=memo rows=3 class="in" style="width:98%"></textarea></td>
      <td width=70 align=right valign=top><input type=submit value="등록" class="btn primary" style="height:64px;width:72px" accesskey="s"></td>
    </tr></table>
  </td>
</tr>
</table>
</div>
</form>
</td></tr></table>
