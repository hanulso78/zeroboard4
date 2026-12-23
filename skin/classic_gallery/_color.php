<?php
/*
 * 색 변형: tcltk.co.kr 과 같은 쿠키(tcltk_color)를 읽어 body 에 color-<이름> 클래스를 붙입니다.
 * 다른 스킨 파일에서 include "$dir/_color.php" 로 부릅니다.
 */
$tc_colors = ['navy' => 'Navy', 'gray' => 'Gray', 'green' => 'Green', 'brown' => 'Brown', 'wine' => 'Wine',
    'teal' => 'Teal', 'purple' => 'Purple', 'blue' => 'Blue', 'olive' => 'Olive', 'black' => 'Black',
    'midnight' => 'Midnight', 'light' => 'Light', 'sepia' => 'Sepia', 'sky' => 'Sky'];
$tc_color = (isset($_COOKIE['tcltk_color']) && is_string($_COOKIE['tcltk_color']) && isset($tc_colors[$_COOKIE['tcltk_color']]))
    ? $_COOKIE['tcltk_color'] : 'navy';
?>
<script>
document.body.className = 'theme-classic color-<?=$tc_color?>';
function tcColor(c) {
  document.cookie = 'tcltk_color=' + encodeURIComponent(c) + '; path=/; max-age=31536000; samesite=lax';
  document.body.className = 'theme-classic color-' + c;
}
</script>
