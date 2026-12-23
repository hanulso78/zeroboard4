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

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="' . e(asset('style.css')) . '">'
        . zb_latest(g_str('id'), g_int('num', 5));
}
