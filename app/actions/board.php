<?php
declare(strict_types=1);

/*
 * 게시판 기능 (zboard.php, view.php, write.php, write_ok.php, delete*.php,
 * comment_ok.php, del_comment*.php, download.php, vote.php 대체)
 *
 * 글 순서는 기존 제로보드와 같은 방식(headnum/arrangenum/depth)을 그대로 씁니다.
 *  - 새 글: headnum = (공지가 아닌 글 중 최소 headnum) - 1
 *  - 공지 : headnum <= -2000000000
 *  - 답글 : 부모와 같은 headnum, arrangenum = 부모+1 (뒤쪽 글들은 +1 밀림)
 * 목록은 headnum, arrangenum 오름차순.
 */

const ZB_NOTICE = -2000000000;

/* ------------------------------------------------------------------
 * 공통
 * ------------------------------------------------------------------ */

function board_ctx(string $id): array
{
    if (!valid_board_id($id)) {
        abort(404, '게시판 이름을 지정해 주셔야 합니다.');
    }
    $setup = Db::row('SELECT * FROM ' . Db::t('admin_table') . ' WHERE name=?', [$id]);
    if (!$setup) {
        abort(404, '생성되지 않은 게시판입니다.');
    }
    $group = Db::row('SELECT * FROM ' . Db::t('group_table') . ' WHERE no=?', [$setup['group_no']]) ?? [];
    $m = Auth::member();
    $admin = Auth::isBoardAdmin($setup);
    if ($group && (string) $group['is_open'] === '0' && !$admin
        && (!$m || (int) $m['group_no'] !== (int) $setup['group_no'])) {
        abort(403, '공개되어 있지 않은 게시판입니다.');
    }
    if (!$admin && ip_blocked((string) $setup['avoid_ip'])) {
        abort(403, '차단된 IP 주소입니다.');
    }
    $cats = [];
    if ((string) $setup['use_category'] === '1') {
        foreach (Db::all('SELECT no, num, name FROM ' . Db::bt($id, 'category') . ' ORDER BY no') as $c) {
            $cats[(int) $c['no']] = $c;
        }
    }
    return [
        'id' => $id, 'setup' => $setup, 'group' => $group, 'member' => $m,
        'level' => Auth::level(), 'admin' => $admin, 'cats' => $cats,
        't' => Db::bt($id), 'tc' => Db::bt($id, 'comment'), 'tk' => Db::bt($id, 'category'),
    ];
}

function can(array $b, string $grant): bool
{
    return $b['admin'] || $b['level'] <= (int) $b['setup']['grant_' . $grant];
}

function need(array $b, string $grant): void
{
    if (!can($b, $grant)) {
        if (!$b['member']) {
            flash('로그인이 필요합니다.');
            redirect(url('login', ['s_url' => current_url()]));
        }
        abort(403, '사용권한이 없습니다.');
    }
}

/** 목록 상태(페이지, 검색 등) 파라미터 */
function list_state(): array
{
    $sorts = ['headnum', 'subject', 'name', 'hit', 'vote', 'reg_date', 'download1', 'download2'];
    $sa = g_str('select_arrange', 'headnum', 20);
    if (!in_array($sa, $sorts, true)) {
        $sa = 'headnum';
    }
    $s = [
        'page' => max(1, g_int('page', 1)),
        'category' => max(0, g_int('category')),
        'keyword' => g_str('keyword', '', 100),
        'sn' => g_str('sn') === 'on' ? 'on' : 'off',
        'ss' => g_str('ss') === 'on' ? 'on' : 'off',
        'sc' => g_str('sc') === 'on' ? 'on' : 'off',
        'select_arrange' => $sa,
        'desc' => g_str('desc') === 'desc' ? 'desc' : 'asc',
    ];
    if ($s['sn'] === 'off' && $s['ss'] === 'off' && $s['sc'] === 'off') {
        $s['ss'] = $s['sc'] = 'on';
    }
    return $s;
}

/** 링크에 붙일 목록 상태 (기본값은 생략) */
function state_params(array $s): array
{
    $p = [];
    if ($s['page'] > 1) $p['page'] = $s['page'];
    if ($s['category']) $p['category'] = $s['category'];
    if ($s['keyword'] !== '') {
        $p['keyword'] = $s['keyword'];
        $p['sn'] = $s['sn']; $p['ss'] = $s['ss']; $p['sc'] = $s['sc'];
    }
    if ($s['select_arrange'] !== 'headnum') $p['select_arrange'] = $s['select_arrange'];
    if ($s['desc'] !== 'asc') $p['desc'] = $s['desc'];
    return $p;
}

function burl(string $act, array $b, array $s, array $extra = []): string
{
    return url($act, ['id' => $b['id']] + $extra + state_params($s));
}

function get_post(array $b, int $no): ?array
{
    return $no > 0 ? Db::row('SELECT * FROM ' . $b['t'] . ' WHERE no=?', [$no]) : null;
}

function is_notice(array $d): bool
{
    return (int) $d['headnum'] <= ZB_NOTICE;
}

/** 비밀글 열람 가능 여부 */
function secret_ok(array $b, array $d): bool
{
    if ((string) $d['is_secret'] !== '1') {
        return true;
    }
    if ($b['admin'] || $b['level'] <= (int) $b['setup']['grant_view_secret']) {
        return true;
    }
    $root = Db::row('SELECT no, ismember FROM ' . $b['t'] . ' WHERE headnum=? AND arrangenum=0 LIMIT 1', [$d['headnum']]);
    $m = $b['member'];
    if ($m) {
        // 본인 글이거나, 이 글타래의 원글 작성자
        if ((int) $d['ismember'] === (int) $m['no'] || ($root && (int) $root['ismember'] === (int) $m['no'])) {
            return true;
        }
    }
    $granted = $_SESSION['zb_secret'] ?? [];
    return is_array($granted) && (in_array($b['id'] . ':' . $d['no'], $granted, true)
        || ($root && in_array($b['id'] . ':' . $root['no'], $granted, true)));
}

/** 수정/삭제 권한: 'ok' | 'password' (비회원 글, 비밀번호 필요) | 'deny' */
function owner_access(array $b, array $d): string
{
    if ($b['admin'] || $b['level'] <= (int) $b['setup']['grant_delete']) {
        return 'ok';
    }
    if ((int) $d['ismember'] > 0) {
        return ($b['member'] && (int) $d['ismember'] === (int) $b['member']['no']) ? 'ok' : 'deny';
    }
    return 'password';
}

function recount_board(array $b): void
{
    $n = (int) Db::val('SELECT COUNT(*) FROM ' . $b['t']);
    Db::exec('UPDATE ' . Db::t('admin_table') . ' SET total_article=? WHERE no=?', [$n, $b['setup']['no']]);
}

function name_label(array $row): string
{
    return (string) $row['name'];
}

/* ------------------------------------------------------------------
 * 목록
 * ------------------------------------------------------------------ */

function act_list(): void
{
    $b = board_ctx(g_str('id'));
    need($b, 'list');
    $s = list_state();
    $setup = $b['setup'];

    $where = [];
    $params = [];
    if ((string) $setup['use_showreply'] !== '1') {
        $where[] = 'arrangenum=0';
    }
    if ($s['category'] && isset($b['cats'][$s['category']])) {
        $where[] = 'category=?';
        $params[] = $s['category'];
    }
    if ($s['keyword'] !== '') {
        $like = '%' . addcslashes($s['keyword'], '%_\\') . '%';
        $or = [];
        foreach (['sn' => 'name', 'ss' => 'subject', 'sc' => 'memo'] as $k => $col) {
            if ($s[$k] === 'on') {
                $or[] = "$col LIKE ?";
                $params[] = $like;
            }
        }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $total = (int) Db::val('SELECT COUNT(*) FROM ' . $b['t'] . $w, $params);
    $per = max(1, min(200, (int) $setup['memo_num']));
    $pages = max(1, (int) ceil($total / $per));
    $page = min($s['page'], $pages);
    $offset = ($page - 1) * $per;

    $dir = $s['desc'] === 'desc' ? 'DESC' : 'ASC';
    $order = $s['select_arrange'] === 'headnum'
        ? "headnum $dir, arrangenum $dir"
        : $s['select_arrange'] . " $dir, no DESC";

    $cols = skin_of($b) ? '*' : 'no, headnum, arrangenum, depth, ismember, islevel, name, subject, category, is_secret,
            reg_date, hit, vote, total_comment, s_file_name1, s_file_name2, download1, download2, memo';
    $rows = Db::all("SELECT $cols FROM " . $b['t'] . $w . " ORDER BY $order LIMIT $offset, $per", $params);
    if (skin_of($b)) {
        $s['page'] = $page;
        legacy_list($b, $s, $rows, $total, $pages);
        return;
    }

    // 목록에서 내용 미리보기(마우스 올림)용 요약
    foreach ($rows as &$r) {
        $r['preview'] = ((string) $setup['use_status'] === '1' && (string) $r['is_secret'] !== '1')
            ? mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $r['memo'])) ?? ''), 0, 200) : '';
        unset($r['memo']);
    }
    unset($r);

    $s['page'] = $page;
    $extra = posts_with_extra_files($b, array_column($rows, 'no'));
    foreach ($rows as &$r) {
        $r['has_file'] = (string) $r['s_file_name1'] !== '' || (string) $r['s_file_name2'] !== '' || isset($extra[(int) $r['no']]);
    }
    unset($r);
    View::page('board/list', [
        'title' => $setup['title'] ?: $b['id'],
        'b' => $b, 's' => $s, 'rows' => $rows, 'total' => $total,
        'pages' => $pages, 'per' => $per,
        'prevNo' => g_int('prev_no'),
    ]);
}

/* ------------------------------------------------------------------
 * 글 보기
 * ------------------------------------------------------------------ */

function act_view(): void
{
    $b = board_ctx(g_str('id'));
    need($b, 'view');
    $s = list_state();
    $no = g_int('no');
    $d = get_post($b, $no);
    if (!$d) {
        abort(404, '선택하신 게시물이 존재하지 않습니다.');
    }
    if (!secret_ok($b, $d)) {
        if (skin_of($b)) {
            legacy_ask($b, $s, '이 글은 비밀글입니다.<br>비밀번호를 입력하여 주십시요', burl('secret', $b, $s, ['no' => $no]), true, ['no' => $no]);
            return;
        }
        View::page('board/password', [
            'title' => '비밀글', 'b' => $b, 's' => $s,
            'message' => '이 글은 비밀글입니다. 비밀번호를 입력하여 주십시요.',
            'action' => burl('secret', $b, $s, ['no' => $no]),
            'cancel' => burl('list', $b, $s),
        ]);
        return;
    }

    // 조회수 (세션당 1회)
    $key = $b['setup']['no'] . '_' . $no;
    $hits = $_SESSION['zb_hit'] ?? [];
    if (!is_array($hits)) $hits = [];
    if (!in_array($key, $hits, true)) {
        Db::exec('UPDATE ' . $b['t'] . ' SET hit=hit+1 WHERE no=?', [$no]);
        $d['hit']++;
        $hits[] = $key;
        $_SESSION['zb_hit'] = array_slice($hits, -300);
    }

    // 이전/다음 글 (원글 기준)
    $cols = 'no, subject, name, reg_date, total_comment, is_secret, headnum, hit, vote, ismember, islevel, depth';
    $prev = Db::row("SELECT $cols FROM " . $b['t'] . ' WHERE arrangenum=0 AND headnum<? ORDER BY headnum DESC LIMIT 1', [$d['headnum']]);
    $next = Db::row("SELECT $cols FROM " . $b['t'] . ' WHERE arrangenum=0 AND headnum>? ORDER BY headnum ASC LIMIT 1', [$d['headnum']]);

    // 같은 글타래
    $thread = Db::all('SELECT no, depth, subject, name, reg_date, hit, is_secret, total_comment, headnum FROM ' . $b['t']
        . ' WHERE headnum=? ORDER BY arrangenum LIMIT 200', [$d['headnum']]);

    $comments = [];
    if ((string) $b['setup']['use_comment'] === '1') {
        $comments = Db::all('SELECT * FROM ' . $b['tc'] . ' WHERE parent=? ORDER BY no', [$no]);
    }

    $files = [];
    foreach (post_files($b, $d) as $i => $pf) {
        $abs = Upload::absPath($pf['path']);
        $files[$i] = [
            'name' => $pf['name'],
            'size' => $abs ? filesize($abs) : 0,
            'count' => $pf['download'],
            'image' => Upload::imageMime($pf['name'], $abs) !== null,
            'exists' => $abs !== null,
        ];
    }

    $votes = $_SESSION['zb_vote'] ?? [];
    if (skin_of($b)) {
        $thr = count($thread) > 1 ? Db::all('SELECT * FROM ' . $b['t'] . ' WHERE headnum=? ORDER BY arrangenum LIMIT 200', [$d['headnum']]) : [];
        legacy_view($b, $s, $d, $prev, $next, $thr, $comments, !(is_array($votes) && in_array($key, $votes, true)));
        return;
    }
    View::page('board/view', [
        'title' => $d['subject'],
        'b' => $b, 's' => $s, 'd' => $d, 'prev' => $prev, 'next' => $next,
        'thread' => count($thread) > 1 ? $thread : [],
        'comments' => $comments, 'files' => $files,
        'memoHtml' => Html::renderMemo((string) $d['memo'], (int) $d['use_html'], (string) $b['setup']['use_autolink'] === '1'),
        'canVote' => !(is_array($votes) && in_array($key, $votes, true)),
        'access' => owner_access($b, $d),
    ]);
}

/** 비밀글 비밀번호 확인 */
function act_secret(): void
{
    require_post();
    $b = board_ctx(g_str('id'));
    need($b, 'view');
    $s = list_state();
    $d = get_post($b, g_int('no'));
    if (!$d) abort(404, '게시물이 존재하지 않습니다.');
    throttle_check('pw');
    $pw = p_str('password', '', 200);
    $root = Db::row('SELECT * FROM ' . $b['t'] . ' WHERE headnum=? AND arrangenum=0 LIMIT 1', [$d['headnum']]);
    $ok = null;
    foreach ([$d, $root] as $cand) {
        if ($cand && (int) $cand['ismember'] === 0 && Password::verify($pw, $cand['password'])) {
            $ok = $cand;
            break;
        }
    }
    if (!$ok) {
        throttle_fail('pw');
        abort(403, '비밀번호가 올바르지 않습니다.');
    }
    $g = $_SESSION['zb_secret'] ?? [];
    $g = is_array($g) ? $g : [];
    $g[] = $b['id'] . ':' . $ok['no'];
    $_SESSION['zb_secret'] = array_slice(array_unique($g), -100);
    redirect(burl('view', $b, $s, ['no' => $d['no']]));
}

/* ------------------------------------------------------------------
 * 글쓰기 / 답글 / 수정
 * ------------------------------------------------------------------ */

function act_write(): void
{
    $b = board_ctx(g_str('id'));
    $s = list_state();
    $mode = g_str('mode', 'write');
    if (!in_array($mode, ['write', 'reply', 'modify'], true)) $mode = 'write';
    $no = g_int('no');

    $src = null;
    if ($mode !== 'write') {
        $src = get_post($b, $no);
        if (!$src) abort(404, '원본글이 존재하지 않습니다.');
    }
    if ($mode === 'reply') {
        need($b, 'reply');
        if (is_notice($src)) abort(400, '공지글에는 답글을 달 수 없습니다.');
        if (!secret_ok($b, $src)) abort(403, '비밀글에는 답글을 달 수 없습니다.');
    } elseif ($mode === 'write') {
        need($b, 'write');
    } else {
        $acc = owner_access($b, $src);
        if ($acc === 'deny') abort(403, '수정 권한이 없습니다.');
    }

    if (is_post()) {
        save_post($b, $s, $mode, $src);
        return;
    }

    // 기본값
    $m = $b['member'];
    $f = [
        'name' => $m['name'] ?? ($_SESSION['zb_writer_name'] ?? ''),
        'email' => $m['email'] ?? ($_SESSION['zb_writer_email'] ?? ''),
        'homepage' => $m['homepage'] ?? ($_SESSION['zb_writer_homepage'] ?? ''),
        'subject' => '', 'memo' => '', 'use_html' => 0, 'is_secret' => 0, 'notice' => 0, 'reply_mail' => 0,
        'category' => $s['category'], 'sitelink1' => '', 'sitelink2' => '',
    ];
    if ($mode === 'modify') {
        foreach (['name', 'email', 'homepage', 'subject', 'memo', 'sitelink1', 'sitelink2'] as $k) {
            $f[$k] = (string) $src[$k];
        }
        $f['use_html'] = (int) $src['use_html'];
        $f['is_secret'] = (int) $src['is_secret'];
        $f['reply_mail'] = (int) $src['reply_mail'];
        $f['category'] = (int) $src['category'];
        $f['notice'] = is_notice($src) ? 1 : 0;
    } elseif ($mode === 'reply') {
        $sub = (string) $src['subject'];
        $f['subject'] = str_starts_with($sub, '[re]') ? $sub : '[re] ' . $sub;
        $f['category'] = (int) $src['category'];
        $f['is_secret'] = (int) $src['is_secret'];
        if ((int) $src['use_html'] === 0) {
            $f['memo'] = "\n\n" . preg_replace('/^/m', '> ', (string) $src['memo']);
        }
    }

    $guestFields = !$b['member'] || ($mode === 'modify' && (int) $src['ismember'] === 0 && !$b['admin']);
    $canNotice = can($b, 'notice') && ($mode === 'write' || ($mode === 'modify' && (int) $src['arrangenum'] === 0));
    if (skin_of($b)) {
        legacy_write($b, $s, $mode, $no, $f, $src, $guestFields, $canNotice);
        return;
    }
    View::page('board/write', [
        'title' => ['write' => '글쓰기', 'reply' => '답글쓰기', 'modify' => '글수정'][$mode],
        'b' => $b, 's' => $s, 'mode' => $mode, 'no' => $no, 'f' => $f, 'src' => $src,
        'maxFiles' => max_files($b), 'curFiles' => ($mode === 'modify' && $src) ? post_files($b, $src) : [],
        'htmlMode' => html_mode($b),
        'needPassword' => !$b['member'] || ($mode === 'modify' && owner_access($b, $src) === 'password'),
        'guest' => !$b['member'] || ($mode === 'modify' && (int) $src['ismember'] === 0 && !$b['admin']),
        'canNotice' => can($b, 'notice') && ($mode === 'write' || ($mode === 'modify' && (int) $src['arrangenum'] === 0)),
    ]);
}

/** 이 사용자가 쓸 수 있는 HTML: 'none' | 'partial' | 'full' */
function html_mode(array $b): string
{
    // 기존 제로보드 의미: use_html 0 = 사용 안함, 1 = 부분 허용(avoid_tag 목록의 태그만), 2 = 모두 허용
    // grant_html 이하 레벨과 관리자는 항상 전체 허용. 어떤 경우든 출력 시 Html::sanitize 를 거칩니다.
    $u = (int) $b['setup']['use_html'];
    if ($b['admin']) {
        return 'full';
    }
    if ($u === 0) {
        return 'none';
    }
    if ($b['level'] <= (int) $b['setup']['grant_html'] || $u === 2) {
        return 'full';
    }
    return 'partial';
}

/** 부분 허용 HTML 의 태그 목록 */
function partial_tags(array $setup): array
{
    $tags = array_values(array_filter(array_map('trim', explode(',', strtolower((string) $setup['avoid_tag'])))));
    return $tags ?: ['b', 'i', 'u', 'strong', 'em', 'font', 'br', 'p', 'span', 'a', 'img'];
}

function save_post(array $b, array $s, string $mode, ?array $src): void
{
    require_post();
    $setup = $b['setup'];
    $m = $b['member'];
    $admin = $b['admin'];

    $subject = trim(str_replace("\u{3164}", '', p_str('subject', '', 250)));
    $memo = str_replace(["\r\n", "\r", "\u{3164}"], ["\n", "\n", ''], p_str('memo', '', 1000000));
    if (is_blank($subject)) abort(400, '제목을 입력하셔야 합니다.');
    if (is_blank($memo)) abort(400, '내용을 입력하셔야 합니다.');

    // 작성자 정보
    $password = p_str('password', '', 200);
    $isGuestPost = $mode === 'modify' ? (int) $src['ismember'] === 0 : !$m;
    if ($mode === 'modify' && !$isGuestPost) {
        $name = (string) $src['name']; $email = (string) $src['email']; $homepage = (string) $src['homepage'];
        if ($m && (int) $src['ismember'] === (int) $m['no']) {
            $name = (string) $m['name']; $email = (string) $m['email']; $homepage = (string) $m['homepage'];
        }
    } elseif ($m && $mode !== 'modify') {
        $name = (string) $m['name']; $email = (string) $m['email']; $homepage = (string) $m['homepage'];
    } else {
        $name = trim(p_str('name', '', 20));
        $email = clean_email(p_str('email', '', 255));
        $homepage = clean_homepage(p_str('homepage', '', 255));
        // 관리자가 비회원 글을 고칠 때 작성자 칸이 없으면 원래 값 유지
        if ($mode === 'modify' && !isset($_POST['name'])) {
            $name = (string) $src['name']; $email = (string) $src['email']; $homepage = (string) $src['homepage'];
        }
        if (is_blank($name)) abort(400, '이름을 입력하셔야 합니다.');
    }

    if ($mode === 'modify') {
        $acc = owner_access($b, $src);
        if ($acc === 'deny') abort(403, '수정 권한이 없습니다.');
        if ($acc === 'password') {
            throttle_check('pw');
            if (!Password::verify($password, $src['password'])) {
                throttle_fail('pw');
                abort(403, '비밀번호가 틀렸습니다.');
            }
        }
    } elseif (!$m && is_blank($password)) {
        abort(400, '비밀번호를 입력하셔야 합니다.');
    }

    // 금지어
    if (!$admin && (string) $setup['use_filter'] === '1') {
        $hit = filter_hit((string) $setup['filter'], $memo, $name, $subject, $email, $homepage);
        if ($hit !== null) abort(400, "'{$hit}' 은(는) 등록하기에 적합한 단어가 아닙니다.");
    }

    // HTML
    $hm = html_mode($b);
    $useHtml = max(0, min(2, p_int('use_html')));
    if ($hm === 'none') {
        $useHtml = 0;
    }
    if ($useHtml > 0) {
        $memo = Html::sanitize($memo, $hm === 'partial' ? partial_tags($setup) : null);
        if (is_blank($memo) && !str_contains($memo, '<img')) abort(400, '내용을 입력하셔야 합니다.');
    }

    $notice = p_bool('notice') && can($b, 'notice');
    $isSecret = (string) $setup['use_secret'] === '1' && p_bool('is_secret') ? '1' : '0';
    if ($mode === 'reply' && (string) $src['is_secret'] === '1') $isSecret = '1';
    $replyMail = p_bool('reply_mail') && $email !== '' ? '1' : '0';
    $category = p_int('category');
    if (!isset($b['cats'][$category])) {
        $category = $mode === 'modify' ? (int) $src['category'] : (int) (array_key_first($b['cats']) ?? Db::val('SELECT MIN(no) FROM ' . $b['tk']) ?? 1);
    }
    $sitelink1 = (string) $setup['use_homelink'] === '1' ? clean_homepage(p_str('sitelink1', '', 255)) : ($src['sitelink1'] ?? '');
    $sitelink2 = (string) $setup['use_homelink'] === '1' ? clean_homepage(p_str('sitelink2', '', 255)) : ($src['sitelink2'] ?? '');
    $ip = client_ip();
    $now = time();

    // 도배 방지
    if (!$admin && $mode !== 'modify') {
        $last = Db::row('SELECT no, memo, reg_date FROM ' . $b['t'] . ' ORDER BY no DESC LIMIT 1');
        if ($last && (string) $last['memo'] === $memo) abort(400, '같은 내용의 글은 등록할 수 없습니다.');
        $gap = (int) cfg('post_interval', 30);
        if ($gap > 0 && Db::val('SELECT COUNT(*) FROM ' . $b['t'] . ' WHERE ip=? AND reg_date>?', [$ip, $now - $gap])) {
            abort(429, "글 등록은 {$gap}초 이상 지나야 가능합니다.");
        }
    }

    // 첨부 파일
    // 1, 2번은 게시판 테이블 칸, 3번부터는 board_file 테이블. 3번 이후 확장자 제한은 파일 #2 설정을 따름
    $maxFiles = max_files($b);
    $newFiles = array_fill(1, max(2, $maxFiles), null);
    if ((string) $setup['use_pds'] === '1') {
        $seenNames = [];
        for ($i = 1; $i <= $maxFiles; $i++) {
            $newFiles[$i] = Upload::store($_FILES['file' . $i] ?? null, $b['id'], $setup, (string) $setup['pds_ext' . min($i, 2)], $admin);
            if ($newFiles[$i] && isset($seenNames[$newFiles[$i][1]])) {
                foreach ($newFiles as $nf) {
                    if ($nf) Upload::remove($nf[0]);
                }
                abort(400, '같은 파일은 등록할 수 없습니다.');
            }
            if ($newFiles[$i]) $seenNames[$newFiles[$i][1]] = true;
        }
    }

    $pwHash = (!$m && $mode !== 'modify') ? Password::hash($password) : null;
    $t = $b['t'];

    $no = Db::tx(function () use ($b, $s, $mode, $src, $m, $t, $subject, $memo, $name, $email, $homepage, $useHtml,
        $notice, $isSecret, $replyMail, $category, $sitelink1, $sitelink2, $ip, $now, $newFiles, $pwHash) {
        $f = [];
        foreach ([1, 2] as $i) {
            $f['file_name' . $i] = $newFiles[$i][0] ?? '';
            $f['s_file_name' . $i] = $newFiles[$i][1] ?? '';
        }
        if ($mode === 'modify') {
            $sets = ['name=?', 'email=?', 'homepage=?', 'subject=?', 'memo=?', 'sitelink1=?', 'sitelink2=?',
                'use_html=?', 'reply_mail=?', 'is_secret=?', 'category=?'];
            $vals = [$name, $email, $homepage, $subject, $memo, $sitelink1, $sitelink2, (string) $useHtml, $replyMail, $isSecret, $category];
            save_extra_files($b, (int) $src['no'], $newFiles, true);
            foreach ([1, 2] as $i) {
                if ($newFiles[$i] || p_bool('del_file' . $i)) {
                    Upload::remove($src['file_name' . $i]);
                    $sets[] = "file_name$i=?";
                    $sets[] = "s_file_name$i=?";
                    $vals[] = $f['file_name' . $i];
                    $vals[] = $f['s_file_name' . $i];
                }
            }
            // 공지 <-> 일반 전환 (원글만, 글타래 전체를 함께 이동)
            if ((int) $src['arrangenum'] === 0 && can($b, 'notice') && $notice !== is_notice($src)) {
                $h = new_headnum($t, $notice);
                Db::exec("UPDATE $t SET headnum=? WHERE headnum=?", [$h, $src['headnum']]);
            }
            $vals[] = $src['no'];
            Db::exec("UPDATE $t SET " . implode(',', $sets) . ' WHERE no=?', $vals);
            if ((int) $src['category'] !== $category) {
                Db::exec('UPDATE ' . $b['tk'] . ' SET num=GREATEST(num-1,0) WHERE no=?', [$src['category']]);
                Db::exec('UPDATE ' . $b['tk'] . ' SET num=num+1 WHERE no=?', [$category]);
            }
            return (int) $src['no'];
        }

        $division = (int) (Db::val("SELECT MAX(division) FROM $t") ?? 1) ?: 1;
        if ($mode === 'reply') {
            $p = Db::row("SELECT * FROM $t WHERE no=? FOR UPDATE", [$src['no']]);
            $headnum = (int) $p['headnum'];
            $arrange = (int) $p['arrangenum'] + 1;
            $depth = (int) $p['depth'] + 1;
            $father = (int) $p['no'];
            $division = (int) $p['division'];
            Db::exec("UPDATE $t SET arrangenum=arrangenum+1 WHERE headnum=? AND arrangenum>=?", [$headnum, $arrange]);
        } else {
            $headnum = new_headnum($t, $notice);
            $arrange = 0;
            $depth = 0;
            $father = 0;
        }
        Db::exec("INSERT INTO $t (division, headnum, arrangenum, depth, prev_no, next_no, father, child, ismember, islevel,
                memo, ip, password, name, homepage, email, subject, use_html, reply_mail, category, is_secret,
                sitelink1, sitelink2, file_name1, file_name2, s_file_name1, s_file_name2, x, y, reg_date)
            VALUES (?,?,?,?,0,0,?,0,?,?, ?,?,?,?,?,?,?,?,?,?,?, ?,?,?,?,?,?,'','',?)", [
            $division, $headnum, $arrange, $depth, $father, (int) ($m['no'] ?? 0), (int) ($m['is_admin'] ?? 10),
            $memo, $ip, $pwHash, $name, $homepage, $email, $subject, (string) $useHtml, $replyMail, $category, $isSecret,
            $sitelink1, $sitelink2, $f['file_name1'], $f['file_name2'], $f['s_file_name1'], $f['s_file_name2'], $now,
        ]);
        $newNo = Db::lastId();
        save_extra_files($b, (int) $newNo, $newFiles, false);
        if ($father) {
            Db::exec("UPDATE $t SET child=? WHERE no=?", [$newNo, $father]);
        }
        Db::exec('UPDATE ' . $b['tk'] . ' SET num=num+1 WHERE no=?', [$category]);
        if ($m) {
            Db::exec('UPDATE ' . Db::t('member_table') . ' SET point1=point1+1 WHERE no=?', [$m['no']]);
        }
        return $newNo;
    }, 'zb_' . $b['id']);

    recount_board($b);

    if ($mode !== 'modify') {
        if (!$m) {
            $_SESSION['zb_writer_name'] = $name;
            $_SESSION['zb_writer_email'] = $email;
            $_SESSION['zb_writer_homepage'] = $homepage;
        }
        $key = $setup['no'] . '_' . $no;
        $_SESSION['zb_hit'] = array_slice(array_merge((array) ($_SESSION['zb_hit'] ?? []), [$key]), -300);
        $_SESSION['zb_vote'] = array_slice(array_merge((array) ($_SESSION['zb_vote'] ?? []), [$key]), -300);
        if ($isSecret === '1' && !$m) {
            $_SESSION['zb_secret'] = array_slice(array_merge((array) ($_SESSION['zb_secret'] ?? []), [$b['id'] . ':' . $no]), -100);
        }
        // 답글 알림 메일
        if ($mode === 'reply' && (string) $src['reply_mail'] === '1' && $src['email']) {
            zb_mail((string) $src['email'], (string) $src['name'], $subject,
                "{$name} 님이 답글을 남겼습니다.\n\n" . ($useHtml ? strip_tags($memo) : $memo));
        }
    }
    redirect(burl('view', $b, $s, ['no' => $no]));
}

/** 새 글/공지의 headnum */
function new_headnum(string $t, bool $notice): int
{
    if ($notice) {
        $min = Db::val("SELECT MIN(headnum) FROM $t");
        return $min === null ? ZB_NOTICE : min((int) $min - 1, ZB_NOTICE);
    }
    $min = Db::val("SELECT MIN(headnum) FROM $t WHERE headnum > ?", [ZB_NOTICE]);
    return $min === null ? -1 : min((int) $min - 1, -1);
}

/* ------------------------------------------------------------------
 * 삭제
 * ------------------------------------------------------------------ */

function act_delete(): void
{
    $b = board_ctx(g_str('id'));
    $s = list_state();
    $d = get_post($b, g_int('no'));
    if (!$d) abort(404, '게시물이 존재하지 않습니다.');
    $acc = owner_access($b, $d);
    if ($acc === 'deny') abort(403, '삭제 권한이 없습니다.');
    if ((int) $d['child'] && !$b['admin']) abort(400, '답글이 있는 글은 삭제할 수 없습니다.');

    if (!is_post()) {
        if (skin_of($b)) {
            legacy_ask($b, $s, e('"' . $d['subject'] . '" 글을 삭제하시겠습니까?') . ((int) $d['child'] ? '<br>(답글도 함께 삭제됩니다)' : ''),
                burl('delete', $b, $s, ['no' => $d['no']]), $acc === 'password', ['no' => (int) $d['no']]);
            return;
        }
        View::page('board/confirm', [
            'title' => '글 삭제', 'b' => $b, 's' => $s,
            'message' => '"' . $d['subject'] . '" 글을 삭제하시겠습니까?'
                . ((int) $d['child'] ? ' (답글도 함께 삭제됩니다)' : ''),
            'needPassword' => $acc === 'password',
            'action' => burl('delete', $b, $s, ['no' => $d['no']]),
            'cancel' => burl('view', $b, $s, ['no' => $d['no']]),
        ]);
        return;
    }
    require_post();
    if ($acc === 'password') {
        throttle_check('pw');
        if (!Password::verify(p_str('password', '', 200), $d['password'])) {
            throttle_fail('pw');
            abort(403, '비밀번호가 올바르지 않습니다.');
        }
    }
    delete_post($b, $d);
    flash('삭제되었습니다.');
    redirect(burl('list', $b, $s));
}

/** 글 삭제 (관리자가 답글 있는 글을 지우면 하위 답글까지 삭제) */
function delete_post(array $b, array $d): void
{
    $t = $b['t'];
    $files = Db::tx(function () use ($b, $d, $t) {
        $rows = [$d];
        if ((int) $d['child']) {
            foreach (Db::all("SELECT * FROM $t WHERE headnum=? AND arrangenum>? ORDER BY arrangenum", [$d['headnum'], $d['arrangenum']]) as $r) {
                if ((int) $r['depth'] <= (int) $d['depth']) break;
                $rows[] = $r;
            }
        }
        $files = [];
        foreach ($rows as $r) {
            $files[] = $r['file_name1'];
            $files[] = $r['file_name2'];
            $ft = Db::t('board_file');
            foreach (Db::all("SELECT file_name FROM $ft WHERE board_no=? AND post_no=?", [$b['setup']['no'], $r['no']]) as $x) {
                $files[] = $x['file_name'];
            }
            Db::exec("DELETE FROM $ft WHERE board_no=? AND post_no=?", [$b['setup']['no'], $r['no']]);
            Db::exec('DELETE FROM ' . $b['tc'] . ' WHERE parent=?', [$r['no']]);
            Db::exec("DELETE FROM $t WHERE no=?", [$r['no']]);
            Db::exec('UPDATE ' . $b['tk'] . ' SET num=GREATEST(num-1,0) WHERE no=?', [$r['category']]);
            if ((int) $r['ismember']) {
                Db::exec('UPDATE ' . Db::t('member_table') . ' SET point1=GREATEST(point1-1,0) WHERE no=?', [$r['ismember']]);
            }
        }
        // 삭제된 글 뒤의 순서를 당김
        Db::exec("UPDATE $t SET arrangenum=arrangenum-? WHERE headnum=? AND arrangenum>?",
            [count($rows), $d['headnum'], $d['arrangenum']]);
        if ((int) $d['father']) {
            $c = Db::val("SELECT MAX(no) FROM $t WHERE father=?", [$d['father']]);
            Db::exec("UPDATE $t SET child=? WHERE no=?", [(int) ($c ?? 0), $d['father']]);
        }
        return $files;
    }, 'zb_' . $b['id']);
    foreach ($files as $f) {
        Upload::remove($f);
    }
    recount_board($b);
}

/** 관리자: 선택한 글 여러 개 삭제 */
function act_delete_selected(): void
{
    require_post();
    $b = board_ctx(g_str('id'));
    $s = list_state();
    if (!$b['admin']) abort(403, '관리자만 사용할 수 있습니다.');
    $nos = array_slice(array_filter(array_map('intval', (array) ($_POST['cart'] ?? []))), 0, 500);
    $n = 0;
    foreach ($nos as $no) {
        $d = get_post($b, $no);
        if ($d) {
            delete_post($b, $d);
            $n++;
        }
    }
    if (g_str('popup') === '1') {
        // 기존 스킨의 게시물 정리 창: 부모 창 새로 고침 후 닫기
        LegacySkin::sendHeaders();
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><script>if(opener){opener.location.reload();}window.close();</script>'
            . e("{$n}개의 글을 삭제했습니다.") . '</body></html>';
        return;
    }
    flash("{$n}개의 글을 삭제했습니다.");
    redirect(burl('list', $b, $s));
}

/* ------------------------------------------------------------------
 * 코멘트
 * ------------------------------------------------------------------ */

function act_comment(): void
{
    require_post();
    $b = board_ctx(g_str('id'));
    $s = list_state();
    if ((string) $b['setup']['use_comment'] !== '1') abort(400, '코멘트를 사용하지 않는 게시판입니다.');
    need($b, 'comment');
    $d = get_post($b, g_int('no'));
    if (!$d) abort(404, '원본 글이 존재하지 않습니다.');
    if (!secret_ok($b, $d)) abort(403, '권한이 없습니다.');
    $m = $b['member'];
    $memo = trim(str_replace(["\r\n", "\r", "\u{3164}"], ["\n", "\n", ''], p_str('memo', '', 10000)));
    if (is_blank($memo)) abort(400, '내용을 입력하셔야 합니다.');
    if ($m) {
        $name = (string) $m['name'];
        $pw = null;
    } else {
        $name = trim(p_str('name', '', 20));
        $pwRaw = p_str('password', '', 200);
        if (is_blank($name)) abort(400, '이름을 입력하셔야 합니다.');
        if (is_blank($pwRaw)) abort(400, '비밀번호를 입력하셔야 합니다.');
        $pw = Password::hash($pwRaw);
        $_SESSION['zb_writer_name'] = $name;
    }
    if (!$b['admin'] && (string) $b['setup']['use_filter'] === '1') {
        $hit = filter_hit((string) $b['setup']['filter'], $memo, $name);
        if ($hit !== null) abort(400, "'{$hit}' 은(는) 등록하기에 적합한 단어가 아닙니다.");
    }
    if (!$b['admin']) {
        $last = Db::val('SELECT memo FROM ' . $b['tc'] . ' WHERE parent=? ORDER BY no DESC LIMIT 1', [$d['no']]);
        if ($last !== null && (string) $last === $memo) abort(400, '같은 내용의 글은 등록할 수 없습니다.');
    }
    Db::exec('INSERT INTO ' . $b['tc'] . ' (parent, ismember, name, password, memo, ip, reg_date) VALUES (?,?,?,?,?,?,?)',
        [$d['no'], (int) ($m['no'] ?? 0), $name, $pw, $memo, client_ip(), time()]);
    $cid = Db::lastId();
    update_comment_count($b, (int) $d['no']);
    if ($m) {
        Db::exec('UPDATE ' . Db::t('member_table') . ' SET point2=point2+1 WHERE no=?', [$m['no']]);
    }
    redirect(burl('view', $b, $s, ['no' => $d['no']]) . '#c' . $cid);
}

function update_comment_count(array $b, int $no): void
{
    $n = (int) Db::val('SELECT COUNT(*) FROM ' . $b['tc'] . ' WHERE parent=?', [$no]);
    Db::exec('UPDATE ' . $b['t'] . ' SET total_comment=? WHERE no=?', [$n, $no]);
}

function act_comment_delete(): void
{
    $b = board_ctx(g_str('id'));
    $s = list_state();
    $no = g_int('no');
    $c = Db::row('SELECT * FROM ' . $b['tc'] . ' WHERE no=? AND parent=?', [g_int('c_no'), $no]);
    if (!$c) abort(404, '코멘트가 존재하지 않습니다.');
    $acc = owner_access($b, $c);
    if ($acc === 'deny') abort(403, '삭제 권한이 없습니다.');
    if (!is_post()) {
        if (skin_of($b)) {
            legacy_ask($b, $s, '코멘트를 삭제하시겠습니까?', burl('comment_delete', $b, $s, ['no' => $no, 'c_no' => $c['no']]),
                $acc === 'password', ['no' => $no, 'c_no' => (int) $c['no']]);
            return;
        }
        View::page('board/confirm', [
            'title' => '코멘트 삭제', 'b' => $b, 's' => $s,
            'message' => '코멘트를 삭제하시겠습니까?',
            'needPassword' => $acc === 'password',
            'action' => burl('comment_delete', $b, $s, ['no' => $no, 'c_no' => $c['no']]),
            'cancel' => burl('view', $b, $s, ['no' => $no]),
        ]);
        return;
    }
    require_post();
    if ($acc === 'password') {
        throttle_check('pw');
        if (!Password::verify(p_str('password', '', 200), $c['password'])) {
            throttle_fail('pw');
            abort(403, '비밀번호가 올바르지 않습니다.');
        }
    }
    Db::exec('DELETE FROM ' . $b['tc'] . ' WHERE no=?', [$c['no']]);
    update_comment_count($b, $no);
    if ((int) $c['ismember']) {
        Db::exec('UPDATE ' . Db::t('member_table') . ' SET point2=GREATEST(point2-1,0) WHERE no=?', [$c['ismember']]);
    }
    redirect(burl('view', $b, $s, ['no' => $no]));
}

/* ------------------------------------------------------------------
 * 다운로드 / 추천
 * ------------------------------------------------------------------ */

/** 게시판 설정의 첨부 파일 개수 (1~20) */
function max_files(array $b): int
{
    return max(1, min(20, (int) ($b['setup']['max_files'] ?? 2)));
}

/** 목록에서 3번째 이후 첨부가 있는 글 번호 (첨부 아이콘용) */
function posts_with_extra_files(array $b, array $nos): array
{
    $nos = array_values(array_unique(array_map('intval', $nos)));
    if (!$nos) return [];
    $in = implode(',', array_fill(0, count($nos), '?'));
    $rows = Db::all('SELECT DISTINCT post_no FROM ' . Db::t('board_file') . " WHERE board_no=? AND post_no IN ($in)",
        array_merge([$b['setup']['no']], $nos));
    return array_fill_keys(array_map(fn($r) => (int) $r['post_no'], $rows), true);
}

/** 3번째 이후 첨부 저장 (글쓰기 트랜잭션 안에서 호출). 수정이면 새 파일/삭제 표시가 있는 칸의 예전 파일을 지움 */
function save_extra_files(array $b, int $postNo, array $newFiles, bool $modify): void
{
    $ft = Db::t('board_file');
    $bno = (int) $b['setup']['no'];
    foreach ($newFiles as $i => $nf) {
        if ($i < 3) continue;
        if ($modify && ($nf || p_bool('del_file' . $i))) {
            $old = Db::val("SELECT file_name FROM $ft WHERE board_no=? AND post_no=? AND idx=?", [$bno, $postNo, $i]);
            if ($old !== null) {
                Upload::remove((string) $old);
                Db::exec("DELETE FROM $ft WHERE board_no=? AND post_no=? AND idx=?", [$bno, $postNo, $i]);
            }
        }
        if ($nf) {
            Db::exec("INSERT INTO $ft (board_no, post_no, idx, file_name, s_file_name) VALUES (?,?,?,?,?)", [$bno, $postNo, $i, $nf[0], $nf[1]]);
        }
    }
}

/** 이미지 첨부 썸네일 (갤러리 스킨용). w 는 Upload::THUMB_SIZES 중 하나. 만들 수 없으면 원본을 보냄 */
function act_thumb(): void
{
    $b = board_ctx(g_str('id'));
    need($b, 'view');
    $d = get_post($b, g_int('no'));
    $pf = $d ? (post_files($b, $d)[g_int('f', 1)] ?? null) : null;
    if (!$pf) abort(404, '파일이 없습니다.');
    if (!secret_ok($b, $d)) abort(403, '권한이 없습니다.');
    $abs = Upload::absPath($pf['path']);
    $mime = $abs ? Upload::imageMime($pf['name'], $abs) : null;
    if ($mime === null) abort(404, '이미지가 아닙니다.');
    $w = g_int('w', 240);
    $w = in_array($w, Upload::THUMB_SIZES, true) ? $w : Upload::THUMB_SIZES[0];
    session_write_close();
    $t = Upload::thumb($b['id'], $pf['path'], $abs, $w);
    if ($t === null) {
        Upload::send($abs, $pf['name'], $mime);
    }
    Upload::send($t, pathinfo($pf['name'], PATHINFO_FILENAME) . '.jpg', 'image/jpeg');
}

function act_download(): void
{
    $b = board_ctx(g_str('id'));
    need($b, 'view');
    $d = get_post($b, g_int('no'));
    $i = g_int('f', g_int('filenum', 1));
    $pf = $d ? (post_files($b, $d)[$i] ?? null) : null;
    if (!$pf) abort(404, '파일이 없습니다.');
    if (!secret_ok($b, $d)) abort(403, '권한이 없습니다.');
    $abs = Upload::absPath($pf['path']);
    if ($abs === null) abort(404, '파일을 찾을 수 없습니다.');
    $name = $pf['name'];
    $inline = g_str('inline') === '1' ? Upload::imageMime($name, $abs) : null;
    if ($inline === null) {
        if ($i <= 2) {
            Db::exec('UPDATE ' . $b['t'] . " SET download$i=download$i+1 WHERE no=?", [$d['no']]);
        } else {
            Db::exec('UPDATE ' . Db::t('board_file') . ' SET download=download+1 WHERE board_no=? AND post_no=? AND idx=?',
                [$b['setup']['no'], $d['no'], $i]);
        }
    }
    session_write_close();
    Upload::send($abs, $name, $inline);
}

function act_vote(): void
{
    require_post_or_token();
    $b = board_ctx(g_str('id'));
    need($b, 'view');
    $s = list_state();
    $d = get_post($b, g_int('no'));
    if (!$d) abort(404, '게시물이 존재하지 않습니다.');
    if (!secret_ok($b, $d)) abort(403, '권한이 없습니다.');
    $key = $b['setup']['no'] . '_' . $d['no'];
    $votes = (array) ($_SESSION['zb_vote'] ?? []);
    if (!in_array($key, $votes, true)) {
        Db::exec('UPDATE ' . $b['t'] . ' SET vote=vote+1 WHERE no=?', [$d['no']]);
        $votes[] = $key;
        $_SESSION['zb_vote'] = array_slice($votes, -300);
    }
    redirect(burl('view', $b, $s, ['no' => $d['no']]));
}

/* ------------------------------------------------------------------
 * 첫 화면 (게시판 목록)
 * ------------------------------------------------------------------ */

function act_home(): void
{
    $groups = Db::all('SELECT * FROM ' . Db::t('group_table') . ' ORDER BY no');
    $boards = Db::all('SELECT no, group_no, name, title, total_article, grant_list FROM ' . Db::t('admin_table') . ' ORDER BY group_no, no');
    $m = Auth::member();
    $vis = [];
    foreach ($groups as $g) {
        if ((string) $g['is_open'] === '0' && !Auth::isGroupAdmin((int) $g['no']) && (!$m || (int) $m['group_no'] !== (int) $g['no'])) {
            continue;
        }
        $vis[(int) $g['no']] = ['group' => $g, 'boards' => []];
    }
    foreach ($boards as $bd) {
        if (isset($vis[(int) $bd['group_no']])) {
            $vis[(int) $bd['group_no']]['boards'][] = $bd;
        }
    }
    View::page('home', ['title' => cfg('site_name'), 'groups' => $vis]);
}
