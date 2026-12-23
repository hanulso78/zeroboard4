<?php
declare(strict_types=1);

/*
 * 최근 글 출력 (예전 outlogin/latest_skin 의 latest() 대체)
 *
 * 다른 PHP 페이지에서:
 *   require '/path/to/src/public/latest.php';
 *   echo zb_latest('free', 5);            // HTML 목록
 *   $rows = zb_latest_rows('free', 5);     // 배열
 *
 * 또는 iframe/링크로: latest.php?id=free&num=5
 *
 * 예전 최근 글 스킨(latest_skin/<이름>/main.html)도 예전 함수 이름 그대로 쓸 수 있습니다 (결과를 echo):
 *   print_bbs('default/default_bbs', '자유게시판', 'free', 5, 30, 'Y/m/d');
 *   print_gallery('default/default_gallery', '사진', 'photo', 10, 80, 80, 5);
 *   print_survey('default/default_survey', '설문', 'vote', 30);
 *   iframe: latest.php?skin=default/default_bbs&id=free&num=5&title=자유게시판
 *   (설치 폴더 밖의 페이지에서 쓸 때는 app/config.php 의 base_url 을 지정하세요)
 */

if (!defined('ZB_APP')) {
    require dirname(__DIR__) . '/app/bootstrap.php';
}

function zb_latest_rows(string $id, int $num = 5): array
{
    if (!valid_board_id($id)) {
        return [];
    }
    $setup = Db::row('SELECT * FROM ' . Db::t('admin_table') . ' WHERE name=?', [$id]);
    if (!$setup || Auth::level() > (int) $setup['grant_list']) {
        return [];
    }
    $g = Db::row('SELECT is_open FROM ' . Db::t('group_table') . ' WHERE no=?', [$setup['group_no']]);
    if ($g && (string) $g['is_open'] === '0' && !Auth::isBoardAdmin($setup)) {
        return [];
    }
    $num = max(1, min(50, $num));
    return Db::all('SELECT no, subject, name, reg_date, total_comment, is_secret FROM ' . Db::bt($id)
        . " WHERE headnum > -2000000000 ORDER BY no DESC LIMIT $num");
}

function zb_latest(string $id, int $num = 5, int $cut = 40): string
{
    $html = '<ul class="zb-latest">';
    foreach (zb_latest_rows($id, $num) as $r) {
        $html .= '<li><a href="' . e(url('view', ['id' => $id, 'no' => $r['no']])) . '">'
            . e(cut_str((string) $r['subject'], $cut)) . '</a>'
            . ((int) $r['total_comment'] ? ' <span class="cmt">[' . (int) $r['total_comment'] . ']</span>' : '')
            . ' <span class="muted">' . e(fmt_date($r['reg_date'], 'm/d')) . '</span></li>';
    }
    return $html . '</ul>';
}

if (!function_exists('print_bbs')) {
    function print_bbs(string $skinname, string $title, string $id, int $num = 5, int $textlen = 30, string $datetype = 'Y/m/d'): void
    {
        echo LatestSkin::bbs($skinname, $title, $id, $num, $textlen, $datetype);
    }
}
if (!function_exists('print_gallery')) {
    function print_gallery(string $skinname, string $title, string $id, int $num = 10, int $xsize = 80, int $ysize = 80, int $xnum = 10): void
    {
        echo LatestSkin::gallery($skinname, $title, $id, $num, $xsize, $ysize, $xnum);
    }
}
if (!function_exists('print_survey')) {
    function print_survey(string $skinname, string $title, string $id, int $textlen = 30): void
    {
        echo LatestSkin::survey($skinname, $title, $id, $textlen);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    header('Content-Type: text/html; charset=utf-8');
    $skin = g_str('skin');
    if ($skin !== '') {
        // 예전 스킨의 인라인 스타일은 허용, 스크립트는 허용하지 않음
        header("Content-Security-Policy: default-src 'self'; img-src 'self' https: http: data:; style-src 'self' 'unsafe-inline'; "
            . "script-src 'none'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'", true);
        // 제목은 운영자가 아닌 방문자가 주소로 넣을 수 있으므로 이스케이프
        $t = e(g_str('title') !== '' ? g_str('title') : g_str('id'));
        echo '<!doctype html><meta charset="utf-8">' . match (g_str('type')) {
            'gallery' => LatestSkin::gallery($skin, $t, g_str('id'), g_int('num', 10), g_int('x', 80), g_int('y', 80), g_int('xnum', 10)),
            'survey' => LatestSkin::survey($skin, $t, g_str('id'), g_int('len', 30)),
            default => LatestSkin::bbs($skin, $t, g_str('id'), g_int('num', 5), g_int('len', 30)),
        };
        exit;
    }
    echo '<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="' . e(asset('style.css')) . '">'
        . zb_latest(g_str('id'), g_int('num', 5));
}
