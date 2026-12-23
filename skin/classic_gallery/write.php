<?php include "$dir/_color.php"; ?>
<table class="tc-head" width="<?=$width?>" cellspacing=0 cellpadding=0>
<tr><td class="tc-brand"><b><?=$setup['title'] ? $setup['title'] : $id?></b><span class="slogan"><?=trim($title)?></span></td></tr>
</table>
<form method=post name=write action=write_ok.php onsubmit="return check_submit();" enctype=multipart/form-data style="margin:0">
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
<input type=hidden name=mode value="<?=$mode?>">
<table class="tc-box" width="<?=$width?>" cellspacing=0 cellpadding=0><tr><td>
<div class="tc-panel">
<table width="100%" cellspacing=0 cellpadding=0>
<?=$hide_start?>
<tr><td class="lbl">이름</td><td><input type=text name=name value="<?=$name?>" size=20 maxlength=20 class="in"></td></tr>
<tr><td class="lbl">비밀번호</td><td><input type=password name=password size=20 maxlength=20 class="in"> <span class="small muted">수정/삭제할 때 필요합니다</span></td></tr>
<tr><td class="lbl">이메일</td><td><input type=text name=email value="<?=$email?>" size=40 maxlength=200 class="in"></td></tr>
<tr><td class="lbl">홈페이지</td><td><input type=text name=homepage value="<?=$homepage?>" size=40 maxlength=200 class="in"></td></tr>
<?=$hide_end?>
<tr>
  <td class="lbl">옵션</td>
  <td class="small">
    <?=str_replace('<select ', '<select class=in ', $category_kind)?>
    <?=$hide_notice_start?><label><input type=checkbox name=notice <?=$notice?> value=1> 공지</label><?=$hide_notice_end?>
    <?=$hide_html_start?><label><input type=checkbox name=use_html <?=$use_html?> value=1> HTML</label><?=$hide_html_end?>
    <label><input type=checkbox name=reply_mail <?=$reply_mail?> value=1> 답글 메일</label>
    <?=$hide_secret_start?><label><input type=checkbox name=is_secret <?=$secret?> value=1> 비밀글</label><?=$hide_secret_end?>
  </td>
</tr>
<tr><td class="lbl">제목</td><td><input type=text name=subject value="<?=$subject?>" maxlength=200 class="in" style="width:98%"></td></tr>
<tr><td class="lbl">내용</td><td><textarea name=memo rows=18 class="in" style="width:98%"><?=$memo?></textarea></td></tr>
<?=$hide_sitelink1_start?>
<tr><td class="lbl">링크 #1</td><td><input type=text name=sitelink1 value="<?=$sitelink1?>" maxlength=200 class="in" style="width:98%"></td></tr>
<?=$hide_sitelink1_end?>
<?=$hide_sitelink2_start?>
<tr><td class="lbl">링크 #2</td><td><input type=text name=sitelink2 value="<?=$sitelink2?>" maxlength=200 class="in" style="width:98%"></td></tr>
<?=$hide_sitelink2_end?>
<?=$hide_pds_start?>
<?php for ($tc_i = 1; $tc_i <= $zb_max_files; $tc_i++) { ?>
<tr><td class="lbl">사진 #<?=$tc_i?></td><td class="small"><input type=file name=file<?=$tc_i?> class="in">
  <?php if (isset($zb_cur_files[$tc_i])) { ?><span class="muted"><?=$zb_cur_files[$tc_i]?></span> <label><input type=checkbox name=del_file<?=$tc_i?> value=1> 삭제</label><?php } ?>
  <?php if ($tc_i == 1) { ?><span class="muted">(파일당 최대 <?=$upload_limit?>)</span><?php } ?></td></tr>
<?php } ?>
<?=$hide_pds_end?>
</table>
</div>
</td></tr></table>
<table class="tc-tools" width="<?=$width?>" cellspacing=0 cellpadding=0>
<tr><td align=right>
  <input type=submit value="저장" class="btn" accesskey="s">
  <input type=button value="취소" class="btn" onclick="history.back()">
</td></tr>
</table>
</form>
