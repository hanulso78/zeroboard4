<?php if (!$tc_rows) { ?>
<tr class="r1"><td class="empty" colspan="<?=$setup['use_category'] ? 7 : 6?>">아직 글이 없습니다.</td></tr>
<?php } ?>
</table>
<?php
// 버튼: 숨김 표시(<Zeroboard)가 아니면 .btn 으로
$tc_btn = function ($a, $label) {
    return eregi("Zeroboard", $a) ? '' : str_replace('<a ', '<a class="btn" ', $a) . $label . '</a>';
};
?>
<table class="tc-tools" width="<?=$width?>" cellspacing=0 cellpadding=0>
<tr>
  <td>
    <?=$tc_btn($a_list, '목록')?>
    <?=$tc_btn($a_write, '글쓰기')?>
    <?=$tc_btn($a_delete_all, '선택 정리')?>
    <?php if (!eregi("Zeroboard", $a_delete_all)) { ?><a class="btn" href="javascript:reverse()">선택 반전</a><?php } ?>
  </td>
  <td align=right class="pager">
    <?php if (!eregi("Zeroboard", $a_prev_page)) echo $a_prev_page . '&laquo;</a>'; ?>
    <?=$print_page?>
    <?php if (!eregi("Zeroboard", $a_next_page)) echo $a_next_page . '&raquo;</a>'; ?>
  </td>
</tr>
</table>
</form>

<table class="tc-tools tc-search" width="<?=$width?>" cellspacing=0 cellpadding=0>
<tr>
  <td>
    <form method=get name=search action="<?=$PHP_SELF?>" style="margin:0">
      <input type=hidden name=id value="<?=$id?>">
      <input type=hidden name=select_arrange value="<?=$select_arrange?>">
      <input type=hidden name=desc value="<?=$desc?>">
      <input type=hidden name=category value="<?=$category?>">
      <label><input type=checkbox name=sn value=on <?=$sn == 'on' ? 'checked' : ''?>> 이름</label>
      <label><input type=checkbox name=ss value=on <?=$ss == 'on' ? 'checked' : ''?>> 제목</label>
      <label><input type=checkbox name=sc value=on <?=$sc == 'on' ? 'checked' : ''?>> 내용</label>
      <input type=text name=keyword value="<?=$keyword?>" class="in" size=18>
      <input type=submit value="검색" class="btn">
      <?php if ($keyword !== '') { ?><a class="btn" href="<?=$PHP_SELF?>?id=<?=$id?>">취소</a><?php } ?>
    </form>
  </td>
  <td align=right class="small muted">
    전체 <?=number_format($total)?>개 · <?=$page?>/<?=$total_page?>쪽
    &nbsp;
    <select onchange="tcColor(this.value)" title="색">
      <?php foreach ($tc_colors as $tc_k => $tc_t) { ?><option value="<?=$tc_k?>" <?=$tc_k === $tc_color ? 'selected' : ''?>><?=$tc_t?></option><?php } ?>
    </select>
  </td>
</tr>
</table>
