<?php
/* 목록/보기 위쪽: 게시판 이름, 회원 메뉴, 분류 */
$tc_menu = '';
foreach (['a_login' => '로그인', 'a_member_join' => '회원가입', 'a_member_modify' => '정보수정',
             'a_member_memo' => '쪽지', 'a_logout' => '로그아웃', 'a_setup' => '설정'] as $tc_k => $tc_t) {
    if (!eregi("Zeroboard", $$tc_k)) $tc_menu .= $$tc_k . $tc_t . '</a>';
}
?>
<table class="tc-head" width="<?=$width?>" cellspacing=0 cellpadding=0>
<tr>
  <td class="tc-brand"><b><?=$setup['title'] ? $setup['title'] : $id?></b><?php if (isset($total)) { ?><span class="slogan">글 <?=number_format($total)?>개</span><?php } ?></td>
  <td class="tc-member" align=right nowrap><?=$tc_menu?></td>
</tr>
<?=$hide_category_start?>
<tr>
  <td colspan=2 class="small"><form method=get action="<?=$PHP_SELF?>" name=tc_cat style="margin:0">
    <input type=hidden name=id value="<?=$id?>">
    분류 <?=str_replace(['<select ', 'onchange="category_change(this)"'], ['<select class=in ', 'onchange="this.form.submit()"'], $a_category)?>
  </form></td>
</tr>
<?=$hide_category_end?>
</table>
