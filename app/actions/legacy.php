<?php
declare(strict_types=1);

/*
 * 기존 스킨으로 게시판 화면 그리기 (예전 zboard.php / view.php / write.php / list_check.php 의 변수 준비 부분)
 *
 * 스킨에 넘기는 값은 예전과 이름·형식이 같지만, 모두 이스케이프되었거나 Html::sanitize 를 거친 HTML 입니다.
 * 링크는 새 주소(index.php?act=...)를 가리키고, POST 동작은 CSRF 토큰으로 보호됩니다.
 */

/** 예전 스킨에서 "버튼 없음"을 뜻하는 값 (스킨이 eregi("Zeroboard") 로 검사함) */
const ZB_HIDE = '<Zeroboard ';

/** 이 게시판이 기존 스킨을 쓰면 스킨 이름, 아니면 null */
function skin_of(array $b): ?string
{
    $n = (string) ($b['setup']['skinname'] ?? '');
    return ($n !== '' && $n !== 'default' && LegacySkin::exists($n)) ? $n : null;
}

function lk(string $url, string $extra = ''): string
{
    return '<a href="' . e($url) . '"' . $extra . '>';
}

/** 문자열 값을 모두 이스케이프한 복사본 */
function legacy_esc(array $r): array
{
    $o = [];
    foreach ($r as $k => $v) {
        $o[$k] = is_string($v) ? e($v) : $v;
    }
    return $o;
}

function legacy_width(array $setup): string
{
    $w = (int) $setup['table_width'];
    if ($w <= 0) $w = 95;
    return $w <= 100 ? $w . '%' : (string) $w;
}

function legacy_hide(array &$v, string $name, bool $hide): void
{
    $v["hide_{$name}_start"] = $hide ? '<!--' : '';
    $v["hide_{$name}_end"] = $hide ? '-->' : '';
}

function legacy_date_span(int $t): string
{
    return '<span title="' . date('Y년 m월 d일 H시 i분 s초', $t) . '">' . date('Y/m/d', $t) . '</span>';
}

/** 공통 변수 (_head.php 에서 만들던 것) */
function legacy_common(array $b, array $s): array
{
    $setup = $b['setup'];
    $m = $b['member'];
    $skin = (string) skin_of($b);
    $dir = LegacySkin::dirUrl($skin);

    $esSetup = legacy_esc($setup);
    if ($b['admin']) $esSetup['use_cart'] = '1';

    $member = $m
        ? legacy_esc(array_diff_key($m, ['password' => 1, 'jumin' => 1])) + []
        : ['no' => 0, 'level' => 10, 'is_admin' => '', 'name' => '', 'group_no' => 0, 'new_memo' => 0];
    $member['level'] = $b['level'];

    $state = ['id' => $b['id']] + state_params($s);
    $v = [
        '__zb' => ['b' => $b, 's' => $s],
        'id' => $b['id'],
        'page' => $s['page'],
        'category' => $s['category'] ?: '',
        'keyword' => e($s['keyword']),
        'sn' => $s['sn'], 'ss' => $s['ss'], 'sc' => $s['sc'],
        'sn1' => '', 'divpage' => '',
        'select_arrange' => $s['select_arrange'],
        'desc' => $s['desc'],
        'page_num' => (int) $setup['memo_num'],
        'width' => legacy_width($setup),
        'dir' => $dir,
        'setup' => $esSetup,
        'group' => legacy_esc($b['group']),
        'member' => $member,
        'is_admin' => $b['admin'] ? 1 : '',
        'PHP_SELF' => 'zboard.php',
        'href' => e(http_build_query($state)),
        'sort' => e('&select_arrange=' . $s['select_arrange'] . '&desc=' . $s['desc']),
        'mode' => '',
        'no' => '',
        'c_no' => '',
        'browser' => 1,
        'total_connect' => '', 'group_connect' => '',
        'memo_on_sound' => '',
        'a_status' => ZB_HIDE,
    ];

    // 로그인/회원 버튼
    $here = current_url();
    if (!$m) {
        $v['a_login'] = lk(url('login', ['s_url' => $here]));
        $v['a_logout'] = $v['a_member_modify'] = $v['a_member_memo'] = ZB_HIDE;
        $v['member_memo_icon'] = '';
    } else {
        $v['a_login'] = ZB_HIDE;
        $v['a_logout'] = lk(url('logout', ['_csrf' => csrf_token(), 's_url' => $here]));
        $v['a_member_modify'] = lk(url('modify'));
        $v['a_member_memo'] = lk(url('memo'));
        $v['member_memo_icon'] = '<img name=memozzz src="' . e($dir) . '/member_memo_' . ((int) $m['new_memo'] ? 'on' : 'off') . '.gif" border=0 align=absmiddle>';
    }
    $v['a_member_join'] = (!$m && (string) ($b['group']['use_join'] ?? '1') === '1')
        ? lk(url('join', ['group_no' => $setup['group_no']])) : ZB_HIDE;
    $v['a_setup'] = ($b['admin'] && Auth::canUseAdmin()) ? lk(url('admin_board', ['no' => $setup['no']])) : ZB_HIDE;

    // 카테고리
    $useCat = (string) $setup['use_category'] === '1';
    legacy_hide($v, 'category', !$useCat);
    if ($useCat) {
        $h = '<select name=category onchange="category_change(this)"><option value="">Category</option>';
        foreach ($b['cats'] as $no => $c) {
            $h .= '<option value="' . (int) $no . '"' . ((int) $s['category'] === (int) $no ? ' selected' : '') . '>' . e((string) $c['name']) . '</option>';
        }
        $v['a_category'] = $h . '</select>';
        $v['category_data'] = array_map(static fn($c) => e((string) $c['name']), $b['cats']);
    } else {
        $v['a_category'] = '';
        $v['category_data'] = [];
    }

    // 바구니(선택) / 관리자 기능
    if ($b['admin'] || (string) ($setup['use_cart'] ?? '0') === '1') {
        $v['a_cart'] = '<a href="javascript:reverse()">';
        legacy_hide($v, 'cart', false);
    } else {
        $v['a_cart'] = '';
        legacy_hide($v, 'cart', true);
    }
    $v['a_delete_all'] = $b['admin'] ? '<a href="javascript:delete_all()">' : ZB_HIDE;

    $v['a_write'] = can($b, 'write') ? lk(burl('write', $b, $s, ['mode' => 'write'])) : ZB_HIDE;
    $v['a_list'] = can($b, 'list') ? lk(burl('list', $b, $s)) : ZB_HIDE;
    $v['a_cancel'] = lk(url('list', ['id' => $b['id']]));
    return $v;
}

function legacy_icon(array $d, string $dir): string
{
    $new = (time() - (int) $d['reg_date']) / 3600 <= 12;
    if ((int) $d['headnum'] <= ZB_NOTICE) {
        $f = 'notice_head.gif';
    } elseif ((string) ($d['is_secret'] ?? '0') === '1') {
        $f = 'secret_head.gif';
    } elseif ((int) ($d['depth'] ?? 0) > 0) {
        $f = $new ? 'reply_new_head.gif' : 'reply_head.gif';
    } else {
        $f = $new ? 'new_head.gif' : 'old_head.gif';
    }
    return '<img src="' . e($dir) . '/' . $f . '" border=0 align=absmiddle>&nbsp;';
}

function legacy_face(array $d, array $group): string
{
    $c = LegacySkin::commonUrl();
    $face = '';
    $useIcon = (int) ($group['use_icon'] ?? 0);
    if ($useIcon === 0) {
        if ((int) ($d['ismember'] ?? 0)) {
            $lv = (int) ($d['islevel'] ?? 10);
            $f = $lv === 1 ? 'admin1_face.gif' : ($lv === 2 ? 'admin2_face.gif' : 'member_face.gif');
            $face = '<img src="' . $c . '/' . $f . '" border=0 align=absmiddle>';
        } else {
            $face = '<img src="' . $c . '/blank_face.gif" border=0 align=absmiddle> ';
        }
    }
    if ($useIcon < 2 && (int) ($d['ismember'] ?? 0)) {
        $face .= '<b>';
    }
    return $face;
}

/** 글 한 개의 변수 (include/list_check.php 의 list_check() 에 해당) */
function legacy_row(array $b, array $s, array $d, array &$v, bool $view, int $loopNumber, int $prevNo): void
{
    $setup = $b['setup'];
    $dir = (string) $v['dir'];
    $kw = $s['keyword'];
    $no = (int) $d['no'];

    $v['name'] = ($kw !== '' && $s['sn'] === 'on') ? Html::highlight((string) $d['name'], $kw) : e((string) $d['name']);
    if ((int) $d['ismember']) {
        $v['name'] = '<a href="' . e(url('member', ['no' => (int) $d['ismember']])) . '">' . $v['name'] . '</a>';
    }
    $sub = cut_str((string) $d['subject'], (int) $setup['cut_length']);
    $v['subject'] = ($kw !== '' && $s['ss'] === 'on') ? Html::highlight($sub, $kw) : e($sub);
    $v['hit'] = (int) $d['hit'];
    $v['vote'] = (int) $d['vote'];
    $v['comment_num'] = (int) $d['total_comment'] ? '[' . (int) $d['total_comment'] . ']' : '';

    $v['zb_view_url'] = can($b, 'view') ? e(burl('view', $b, $s, ['no' => $no])) : '';   // 새 스킨용 글 주소
    if (can($b, 'view')) {
        $title = '';
        if ((string) $setup['use_status'] === '1' && (string) $d['is_secret'] !== '1' && isset($d['memo'])) {
            $pv = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $d['memo'])) ?? ''), 0, 200);
            $title = ' title="' . e($pv) . '"';
        }
        $v['subject'] = '<a href="' . e(burl('view', $b, $s, ['no' => $no])) . '"' . $title . '>' . $v['subject'] . '</a>';
    }

    if ($view || (string) $setup['only_board'] !== '1') {
        $hp = (string) ($d['homepage'] ?? '');
        $v['homepage'] = ($hp !== '' && Html::safeUrl($hp, true))
            ? '<a href="' . e($hp) . '" target="_blank" rel="nofollow noopener noreferrer">' . e($hp) . '</a>' : '';
        $memo = isset($d['memo'])
            ? Html::renderMemo((string) $d['memo'], (int) $d['use_html'], (string) $setup['use_autolink'] === '1') : '';
        $v['memo'] = '<table border=0 cellspacing=0 cellpadding=0 width=100% style="table-layout:fixed;"><col width=100%></col><tr><td valign=top>'
            . $memo . '</table>';
        $v['ip'] = $b['admin'] ? 'IP Address : ' . e((string) ($d['ip'] ?? '')) . '&nbsp;' : '';
        foreach ([1, 2] as $i) {
            $sl = (string) ($d['sitelink' . $i] ?? '');
            $v['sitelink' . $i] = ($sl !== '' && Html::safeUrl($sl, true))
                ? '<a href="' . e($sl) . '" target="_blank" rel="nofollow noopener noreferrer">' . e($sl) . '</a>' : '';
            $fn = (string) ($d['s_file_name' . $i] ?? '');
            $v['file_name' . $i] = e($fn);
            $v['file_download' . $i] = (int) ($d['download' . $i] ?? 0);
            $v['upload_image' . $i] = '';
            if ($fn !== '') {
                $abs = Upload::absPath((string) $d['file_name' . $i]);
                $v['file_size' . $i] = fmt_size($abs ? (int) filesize($abs) : 0);
                $v['a_file_link' . $i] = lk(url('download', ['id' => $b['id'], 'no' => $no, 'f' => $i]));
                if ($abs && Upload::imageMime($fn, $abs) !== null) {
                    $v['upload_image' . $i] = '<img src="' . e(url('download', ['id' => $b['id'], 'no' => $no, 'f' => $i, 'inline' => 1]))
                        // 원래 제로보드는 zb_target_resize 스크립트로 게시판 폭보다 큰 그림을 줄였음: CSS 로 같은 효과
                        . '" border=0 name=zb_target_resize style="max-width:100%;height:auto"><br>';
                }
            } else {
                $v['file_size' . $i] = 0;
                $v['a_file_link' . $i] = '<Zeroboard';
            }
        }
    }

    // 새 스킨용: 3번째 이후까지 모든 첨부 [번호 => [link, inline, name, size, count, image]] (값은 모두 이스케이프됨)
    // 예전 스킨은 file_name1/2 등만 쓰므로 3번째 이후는 보이지 않음
    // 갤러리 스킨용: thumb(240px), medium(1024px) 썸네일 주소, exif [항목 => 값]
    // 목록에서는 zb_thumb(첫 이미지 썸네일 주소, 없으면 '')와 zb_image_count
    $v['zb_files'] = [];
    $v['zb_thumb'] = '';
    $v['zb_image_count'] = 0;
    $canSee = can($b, 'view') && ((string) $d['is_secret'] !== '1' || secret_ok($b, $d));
    foreach (($view || $canSee) ? post_files($b, $d) : [] as $i => $pf) {
        $abs = Upload::absPath($pf['path']);
        $isImg = $abs !== null && Upload::imageMime($pf['name'], $abs) !== null;
        $thumb = $isImg ? e(url('thumb', ['id' => $b['id'], 'no' => $no, 'f' => $i, 'w' => 240])) : '';
        if ($isImg) {
            $v['zb_image_count']++;
            if ($v['zb_thumb'] === '') $v['zb_thumb'] = $thumb;
        }
        if (!$view) continue;
        $v['zb_files'][$i] = [
            'link' => e(url('download', ['id' => $b['id'], 'no' => $no, 'f' => $i])),
            'inline' => e(url('download', ['id' => $b['id'], 'no' => $no, 'f' => $i, 'inline' => 1])),
            'name' => e($pf['name']),
            'size' => fmt_size($abs ? (int) filesize($abs) : 0),
            'count' => $pf['download'],
            'image' => $isImg,
            'thumb' => $thumb,
            'medium' => $isImg ? e(url('thumb', ['id' => $b['id'], 'no' => $no, 'f' => $i, 'w' => 1024])) : '',
            'exif' => $isImg ? array_map('e', Upload::exif($abs)) : [],
        ];
    }

    $cat = (int) $d['category'];
    $v['category_name'] = ((string) $setup['use_category'] === '1' && isset($b['cats'][$cat])) ? e((string) $b['cats'][$cat]['name']) : '&nbsp;';
    $v['reg_date'] = legacy_date_span((int) $d['reg_date']);
    $v['date'] = date('Y-m-d H:i:s', (int) $d['reg_date']);
    $v['insert'] = str_repeat('&nbsp; ', min(15, (int) ($d['depth'] ?? 0)));
    $v['icon'] = legacy_icon($d, $dir);
    $v['face_image'] = legacy_face($d, $b['group']);
    $v['loop_number'] = $loopNumber;
    $v['number'] = $prevNo === $no ? '<img src="' . e($dir) . '/arrow.gif" border=0 align=absmiddle>' : $loopNumber;

    $acc = owner_access($b, $d);
    $v['a_reply'] = (can($b, 'reply') && !is_notice($d) && secret_ok($b, $d))
        ? lk(burl('write', $b, $s, ['no' => $no, 'mode' => 'reply'])) : '<Zeroboard';
    $v['a_delete'] = ($acc !== 'deny' && (!(int) ($d['child'] ?? 0) || $b['admin']))
        ? lk(burl('delete', $b, $s, ['no' => $no])) : '<Zeroboard';
    $v['a_modify'] = $acc !== 'deny' ? lk(burl('write', $b, $s, ['no' => $no, 'mode' => 'modify'])) : '<Zeroboard';

    $data = legacy_esc($d);
    $data['email'] = '';
    $data['password'] = '';
    $data['memo'] = $v['memo'] ?? '';
    $v['data'] = $data;
    $v['email'] = '';
}

/* ------------------------------------------------------------------
 * 목록
 * ------------------------------------------------------------------ */

function legacy_list(array $b, array $s, array $rows, int $total, int $pages): void
{
    $skin = (string) skin_of($b);
    $setup = $b['setup'];
    $v = legacy_common($b, $s);
    $page = $s['page'];
    $per = max(1, (int) $setup['memo_num']);
    $v['total'] = $total;
    $v['total_page'] = $pages;
    $prevNo = g_int('prev_no');
    $v['prev_no'] = $prevNo;

    // 페이지 링크
    $pl = static fn(int $p) => burl('list', $b, $s, ['page' => $p]);
    $show = max(1, (int) $setup['page_num']);
    $start = intdiv($page - 1, $show) * $show;
    $v['a_1_prev_page'] = $page > 1 ? lk($pl($page - 1)) : ZB_HIDE;
    $v['a_1_next_page'] = $page < $pages ? lk($pl($page + 1)) : ZB_HIDE;
    $v['a_prev_page'] = $page > $show ? lk($pl($start)) : ZB_HIDE;
    $v['a_next_page'] = ZB_HIDE;
    $pp = '';
    if ($page > $show) {
        $pp .= lk($pl(1)) . '<font style=font-size:8pt>[1]</a><font style=font-size:8pt>..';
    }
    $last = $start;
    for ($i = 1; $i + $start <= $pages && $i <= $show; $i++) {
        $last = $i + $start;
        $pp .= $page === $last ? " <font style=font-size:8pt><b>$last</b> " : lk($pl($last)) . "<font style=font-size:8pt>[$last]</a>";
    }
    if ($pages > $last) {
        $v['a_next_page'] = lk($pl($last + 1));
        $pp .= '<font style=font-size:8pt>..' . lk($pl($pages)) . "<font style=font-size:8pt>[$pages]</a>";
    }
    $v['print_page'] = $pp;

    // 정렬 링크
    $td = $s['desc'] === 'desc' ? 'asc' : 'desc';
    foreach (['no' => 'headnum', 'subject' => 'subject', 'name' => 'name', 'hit' => 'hit', 'vote' => 'vote',
                 'date' => 'reg_date', 'download1' => 'download1', 'download2' => 'download2'] as $k => $col) {
        $v['a_' . $k] = lk(url('list', ['id' => $b['id'], 'select_arrange' => $col, 'desc' => $td] + array_diff_key(state_params($s), ['page' => 1, 'select_arrange' => 1, 'desc' => 1])));
    }
    $v['a_list'] = can($b, 'list') ? lk(burl('list', $b, $s, ['prev_no' => $prevNo ?: null])) : ZB_HIDE;

    LegacySkin::page($b, $v, 'script_list.php', '', static function (array &$v) use ($b, $s, $rows, $skin, $total, $page, $per, $prevNo): void {
        LegacySkin::run($skin, 'setup.php', $v);
        LegacySkin::run($skin, 'list_head.php', $v);
        $loop = $total - ($page - 1) * $per;
        foreach ($rows as $d) {
            legacy_row($b, $s, $d, $v, false, $loop, $prevNo);
            LegacySkin::run($skin, is_notice($d) ? 'list_notice.php' : 'list_main.php', $v);
            $loop--;
        }
        LegacySkin::run($skin, 'list_foot.php', $v);
    });
}

/* ------------------------------------------------------------------
 * 글 보기
 * ------------------------------------------------------------------ */

function legacy_view(array $b, array $s, array $d, ?array $prev, ?array $next, array $thread, array $comments, bool $canVote): void
{
    $skin = (string) skin_of($b);
    $setup = $b['setup'];
    $no = (int) $d['no'];
    $v = legacy_common($b, $s);
    $dir = (string) $v['dir'];

    legacy_row($b, $s, $d, $v, true, 0, 0);
    $v['no'] = $no;
    $v['subject'] = e((string) $d['subject']);

    // 이전/다음 글
    foreach (['prev' => $prev, 'next' => $next] as $k => $r) {
        legacy_hide($v, $k, !$r);
        if (!$r) continue;
        $v['a_' . $k] = lk(burl('view', $b, $s, ['no' => (int) $r['no']]));
        $v[$k . '_subject'] = e((string) $r['subject']) . ((int) $r['total_comment'] ? ' [' . (int) $r['total_comment'] . ']' : '');
        $v[$k . '_name'] = e((string) $r['name']);
        $v[$k . '_hit'] = (int) $r['hit'];
        $v[$k . '_vote'] = (int) $r['vote'];
        $v[$k . '_reg_date'] = '<span title="' . date('Y/m/d H:i:s', (int) $r['reg_date']) . '">' . date('Y/m/d', (int) $r['reg_date']) . '</span>';
        $v[$k . '_icon'] = legacy_icon($r, $dir);
        $v[$k . '_face_image'] = legacy_face($r, $b['group']);
        $v['a_' . $k . '_email'] = ZB_HIDE;
    }

    $hp = (string) $d['homepage'];
    $v['a_homepage'] = ($hp !== '' && Html::safeUrl($hp, true)) ? lk($hp, ' target="_blank" rel="nofollow noopener noreferrer"') : '<Zetx';
    $v['a_email'] = ZB_HIDE;
    $v['a_reply'] = (can($b, 'reply') && !is_notice($d)) ? lk(burl('write', $b, $s, ['no' => $no, 'mode' => 'reply'])) : ZB_HIDE;
    $v['a_list'] = can($b, 'list') ? lk(burl('list', $b, $s, ['prev_no' => $no])) : ZB_HIDE;
    $acc = owner_access($b, $d);
    $v['a_delete'] = ($acc !== 'deny' && (!(int) $d['child'] || $b['admin'])) ? lk(burl('delete', $b, $s, ['no' => $no])) : ZB_HIDE;
    $v['a_modify'] = $acc !== 'deny' ? lk(burl('write', $b, $s, ['no' => $no, 'mode' => 'modify'])) : ZB_HIDE;
    foreach ([1, 2] as $i) {
        $has = (string) $d['s_file_name' . $i] !== '';
        $v['a_download' . $i] = $has ? lk(url('download', ['id' => $b['id'], 'no' => $no, 'f' => $i])) : ZB_HIDE;
        legacy_hide($v, 'download' . $i, !$has);
        legacy_hide($v, 'sitelink' . $i, ($v['sitelink' . $i] ?? '') === '');
    }
    $v['a_vote'] = $canVote ? lk(burl('vote', $b, $s, ['no' => $no, '_csrf' => csrf_token()])) : ZB_HIDE;
    legacy_hide($v, 'homepage', $v['homepage'] === '');
    legacy_hide($v, 'email', true);
    legacy_hide($v, 'comment', (string) $setup['use_comment'] !== '1');

    $m = $b['member'];
    if ($m) {
        $v['c_name'] = e((string) $m['name']);
        legacy_hide($v, 'c_password', true);
    } else {
        $v['c_name'] = '<input type=text name=name size=8 maxlength=10 class=input value="' . e((string) ($_SESSION['zb_writer_name'] ?? '')) . '">';
        legacy_hide($v, 'c_password', false);
    }

    LegacySkin::page($b, $v, '', '', static function (array &$v) use ($b, $s, $d, $skin, $comments, $thread, $no, $dir): void {
        LegacySkin::run($skin, 'setup.php', $v);
        LegacySkin::run($skin, 'view.php', $v);

        if ((string) $b['setup']['use_comment'] === '1') {
            foreach ($comments as $c) {
                $name = e((string) $c['name']);
                $v['comment_name'] = (int) $c['ismember']
                    ? '<a href="' . e(url('member', ['no' => (int) $c['ismember']])) . '">' . $name . '</a>'
                    : '<div>' . $name . '</div>';
                $v['c_memo'] = Html::autolink(e(trim((string) $c['memo'])));
                $v['c_reg_date'] = legacy_date_span((int) $c['reg_date']);
                $acc = owner_access($b, $c);
                $v['a_del'] = $acc !== 'deny'
                    ? lk(burl('comment_delete', $b, $s, ['no' => $no, 'c_no' => (int) $c['no']])) : '&nbsp;' . ZB_HIDE;
                $v['c_face_image'] = legacy_face($c, $b['group']);
                $v['show_ip'] = $b['admin'] ? ' title="' . e((string) $c['ip']) . '" ' : '';
                $cd = legacy_esc($c);
                $cd['password'] = '';
                if (!$b['admin']) $cd['ip'] = '';
                $v['c_data'] = $cd;
                LegacySkin::run($skin, 'view_comment.php', $v);
            }
            if (can($b, 'comment')) {
                LegacySkin::run($skin, 'view_write_comment.php', $v);
            }
        }
        LegacySkin::run($skin, 'view_foot.php', $v);

        if (count($thread) > 1) {
            LegacySkin::run($skin, 'view_list_head.php', $v);
            foreach ($thread as $r) {
                legacy_row($b, $s, $r, $v, false, 0, 0);
                $v['number'] = (int) $r['no'] === $no ? '<img src="' . e($dir) . '/arrow.gif" border=0>' : '&nbsp;';
                LegacySkin::run($skin, 'view_list_main.php', $v);
            }
            LegacySkin::run($skin, 'view_list_foot.php', $v);
        }
    });
}

/* ------------------------------------------------------------------
 * 글쓰기
 * ------------------------------------------------------------------ */

function legacy_write(array $b, array $s, string $mode, int $no, array $f, ?array $src, bool $showGuestFields, bool $canNotice): void
{
    $skin = (string) skin_of($b);
    $setup = $b['setup'];
    $v = legacy_common($b, $s);
    $v['mode'] = $mode;
    $v['no'] = $mode === 'write' ? '' : $no;
    $v['title'] = ['write' => ' 신규 글쓰기 ', 'reply' => ' 답글 달기 ', 'modify' => ' 글 수정하기 '][$mode];
    foreach (['name', 'email', 'homepage', 'subject', 'memo', 'sitelink1', 'sitelink2'] as $k) {
        $v[$k] = e((string) $f[$k]);
    }
    foreach ([1, 2] as $i) {
        $v['file_name' . $i] = ($mode === 'modify' && $src && (string) $src['s_file_name' . $i] !== '')
            ? '<br>&nbsp;' . e((string) $src['s_file_name' . $i]) . "이 등록되어 있습니다. <input type=checkbox name=del_file$i value=1> 삭제" : '';
    }
    // 새 스킨용: 첨부 개수와 수정 중인 글의 현재 파일 이름(이스케이프됨)
    $v['zb_max_files'] = max_files($b);
    $v['zb_cur_files'] = [];
    if ($mode === 'modify' && $src) {
        foreach (post_files($b, $src) as $i => $pf) {
            $v['zb_cur_files'][$i] = e($pf['name']);
        }
    }
    $uh = (int) $f['use_html'];
    $v['use_html'] = ($uh ? ' checked ' : '') . " value='" . ($mode !== 'reply' && $uh ? $uh : 1) . "' onclick='check_use_html(this)'><ZeroBoard";
    $v['reply_mail'] = (int) $f['reply_mail'] ? ' checked ' : '';
    $v['secret'] = (int) $f['is_secret'] ? ' checked ' : '';
    $v['notice'] = (int) $f['notice'] ? ' checked ' : '';

    if ((string) $setup['use_category'] === '1') {
        $h = '<select name=category><option>Category</option>';
        foreach ($b['cats'] as $cno => $c) {
            $h .= '<option value="' . (int) $cno . '"' . ((int) $f['category'] === (int) $cno ? ' selected' : '') . '>' . e((string) $c['name']) . '</option>';
        }
        $v['category_kind'] = $h . '</select>';
    } else {
        $v['category_kind'] = '';
    }

    // 회원이면 이름/비밀번호 등 입력 칸 숨김
    $v['hide_start'] = $showGuestFields ? '' : '<!--';
    $v['hide_end'] = $showGuestFields ? '' : '-->';
    legacy_hide($v, 'sitelink1', (string) $setup['use_homelink'] !== '1');
    legacy_hide($v, 'sitelink2', (string) $setup['use_homelink'] !== '1');
    legacy_hide($v, 'pds', (string) $setup['use_pds'] !== '1');
    legacy_hide($v, 'html', html_mode($b) === 'none');
    legacy_hide($v, 'secret', (string) $setup['use_secret'] !== '1');
    legacy_hide($v, 'notice', !$canNotice);
    $v['upload_limit'] = fmt_size((int) $setup['max_upload_size']);
    $v['a_imagebox'] = ZB_HIDE;
    $v['a_preview'] = ZB_HIDE;
    $v['data'] = $src ? legacy_esc($src) : [];

    LegacySkin::page($b, $v, 'script_write.php', 'onload="unlock()"', static function (array &$v) use ($skin): void {
        LegacySkin::run($skin, 'write.php', $v);
    });
}

/* ------------------------------------------------------------------
 * 비밀번호 확인 / 삭제 확인
 * ------------------------------------------------------------------ */

function legacy_ask(array $b, array $s, string $titleHtml, string $action, bool $needPassword, array $extra = []): void
{
    $skin = (string) skin_of($b);
    $v = legacy_common($b, $s);
    $v['target'] = e($action);
    $v['title'] = $titleHtml;
    $v['input_password'] = $needPassword ? '<input type=password name=password size=20 maxlength=20 class=input>' : '';
    $v['a_view'] = ZB_HIDE;
    foreach ($extra as $k => $x) {
        $v[$k] = $x;
    }
    if (!$needPassword) {
        // 비밀번호가 필요 없으면 스킨이 비밀번호 칸을 그리지 않도록
        $v['member']['no'] = $v['member']['no'] ?: -1;
    }
    LegacySkin::page($b, $v, '', '', static function (array &$v) use ($skin): void {
        LegacySkin::run($skin, 'ask_password.php', $v);
    });
}

/* ------------------------------------------------------------------
 * 설문(zero_vote 스킨): include/vote_check.php, include/get_reply.php 대체
 * ------------------------------------------------------------------ */

/** $data(원글)의 답글들을 스킨 변수로 */
function legacy_reply_items(array $zb, array $data, bool $poll): array
{
    $b = $zb['b'];
    $s = $zb['s'];
    $root = get_post($b, (int) ($data['no'] ?? 0));
    if (!$root) return [];
    $total = max(1, (int) $root['vote']);
    $out = [];
    foreach (Db::all('SELECT * FROM ' . $b['t'] . ' WHERE headnum=? AND depth>0 ORDER BY arrangenum', [$root['headnum']]) as $r) {
        $v = [];
        legacy_row($b, $s, $r, $v, true, 0, 0);
        $v['reply_data'] = $v['data'];
        if ($poll) {
            $v['subject'] = e((string) $r['subject']);
            $v['vote'] = (int) $r['vote'];
            $v['bar_size'] = (int) (((int) $r['vote'] / $total) * 100);
            $voted = in_array($b['setup']['no'] . '_' . $root['no'], (array) ($_SESSION['zb_vote'] ?? []), true);
            $v['a_vote'] = (!$voted && can($b, 'view'))
                ? lk(burl('poll_vote', $b, $s, ['no' => (int) $root['no'], 'sub_no' => (int) $r['no'], '_csrf' => csrf_token()]))
                : '<a>';
        }
        $out[] = $v;
    }
    return $out;
}

/** 설문 항목 투표 (apply_vote.php 대체) */
function act_poll_vote(): void
{
    require_post_or_token();
    $b = board_ctx(g_str('id'));
    need($b, 'view');
    $s = list_state();
    $d = get_post($b, g_int('no'));
    $sub = get_post($b, g_int('sub_no'));
    if (!$d || !$sub || (int) $sub['headnum'] !== (int) $d['headnum'] || (int) $sub['depth'] < 1) {
        abort(404, '설문 항목이 존재하지 않습니다.');
    }
    if (!secret_ok($b, $d)) abort(403, '권한이 없습니다.');
    $key = $b['setup']['no'] . '_' . $d['no'];
    $votes = (array) ($_SESSION['zb_vote'] ?? []);
    if (!in_array($key, $votes, true)) {
        Db::exec('UPDATE ' . $b['t'] . ' SET vote=vote+1 WHERE no IN (?, ?)', [$sub['no'], $d['no']]);
        $votes[] = $key;
        $_SESSION['zb_vote'] = array_slice($votes, -300);
    }
    redirect(burl('view', $b, $s, ['no' => (int) $d['no']]));
}

/* ------------------------------------------------------------------
 * 관리자 선택 정리 창 (select_list_all.php 대체: 삭제만 지원)
 * ------------------------------------------------------------------ */

function act_legacy_select(): void
{
    $b = board_ctx(g_str('id'));
    if (!$b['admin']) abort(403, '관리자만 사용할 수 있습니다.');
    $nos = array_values(array_unique(array_filter(array_map('intval', explode(';', g_str('selected', '', 5000))))));
    LegacySkin::sendHeaders();
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>게시물 정리</title></head>'
        . '<body style="font-size:9pt;font-family:굴림,sans-serif;text-align:center">'
        . '<form method="post" action="' . e(url('delete_selected', ['id' => $b['id'], 'popup' => 1])) . '">' . csrf_field();
    foreach ($nos as $n) {
        echo '<input type="hidden" name="cart[]" value="' . $n . '">';
    }
    echo '<p>선택한 게시물 <b>' . count($nos) . '</b>개를 삭제합니다.<br>(답글이 있는 글은 답글도 함께 삭제됩니다)</p>'
        . '<input type="submit" value="삭제"> <input type="button" value="닫기" onclick="window.close()"></form></body></html>';
}
