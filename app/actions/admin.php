<?php
declare(strict_types=1);

/*
 * 관리자 (admin.php, admin_setup.php, admin/*.php 대체)
 *  최고관리자(is_admin=1) : 전체
 *  그룹관리자(is_admin=2) : 자기 그룹의 설정/게시판/회원
 *  게시판관리자(board_name): 지정된 게시판의 설정
 *
 * 제거된 기능: DB 백업 다운로드(dbDump), 제로보드 제거(uninstall), 단체 메일, 세션 정리, 게시물 추적
 * → mysqldump 등 서버 도구를 쓰세요.
 */

/** 게시판 설정 폼에서 다루는 컬럼과 타입 */
const ZB_BOARD_FIELDS = [
    'title' => 's', 'header' => 'h', 'footer' => 'h',
    'memo_num' => 'i', 'page_num' => 'i', 'cut_length' => 'i', 'max_upload_size' => 'i',
    'use_category' => 'b', 'use_html' => 'i', 'use_filter' => 'b', 'use_status' => 'b', 'use_pds' => 'b',
    'pds_ext1' => 's', 'pds_ext2' => 's', 'max_files' => 'i', 'use_homelink' => 'b', 'use_autolink' => 'b', 'use_comment' => 'b',
    'use_showreply' => 'b', 'use_secret' => 'b',
    'grant_html' => 'g', 'grant_list' => 'g', 'grant_view' => 'g', 'grant_comment' => 'g', 'grant_write' => 'g',
    'grant_reply' => 'g', 'grant_delete' => 'g', 'grant_notice' => 'g', 'grant_view_secret' => 'g',
    'filter' => 's', 'avoid_tag' => 's', 'avoid_ip' => 's',
];

function admin_guard(): array
{
    $m = Auth::member();
    if (!$m) {
        redirect(url('login', ['s_url' => current_url()]));
    }
    if (!Auth::canUseAdmin()) {
        abort(403, '관리자 페이지를 사용할 수 있는 권한이 없습니다.');
    }
    return $m;
}

function admin_board(int $no): array
{
    $bd = Db::row('SELECT * FROM ' . Db::t('admin_table') . ' WHERE no=?', [$no]);
    if (!$bd) abort(404, '게시판이 없습니다.');
    if (!Auth::isBoardAdmin($bd)) abort(403, '이 게시판을 관리할 권한이 없습니다.');
    return $bd;
}

function admin_group(int $no): array
{
    $g = Db::row('SELECT * FROM ' . Db::t('group_table') . ' WHERE no=?', [$no]);
    if (!$g) abort(404, '그룹이 없습니다.');
    if (!Auth::isGroupAdmin($no)) abort(403, '이 그룹을 관리할 권한이 없습니다.');
    return $g;
}

function act_admin(): void
{
    $m = admin_guard();
    $groups = Db::all('SELECT * FROM ' . Db::t('group_table') . ' ORDER BY no');
    $groups = array_values(array_filter($groups, static fn($g) => Auth::isGroupAdmin((int) $g['no'])));
    $boards = array_values(array_filter(
        Db::all('SELECT * FROM ' . Db::t('admin_table') . ' ORDER BY group_no, no'),
        static fn($bd) => Auth::isBoardAdmin($bd)
    ));
    View::page('admin/index', ['title' => '관리자', 'm' => $m, 'groups' => $groups, 'boards' => $boards]);
}

/* ---------------- 그룹 ---------------- */

function act_admin_group(): void
{
    admin_guard();
    $no = g_int('no');
    $g = $no ? admin_group($no) : null;
    if (!$g && !Auth::isSuper()) abort(403, '그룹 생성 권한이 없습니다.');
    if (!is_post()) {
        View::page('admin/group', ['title' => $g ? '그룹 설정' : '그룹 추가', 'g' => $g]);
        return;
    }
    require_post();
    $name = trim(p_str('name', '', 20));
    if (is_blank($name)) abort(400, '그룹 이름을 입력하세요.');
    $vals = [
        'name' => $name,
        'is_open' => p_bool('is_open') ? '1' : '0',
        'use_join' => p_bool('use_join') ? '1' : '0',
        'join_level' => (string) max(2, min(10, p_int('join_level', 9))),
        'join_return_url' => safe_redirect_target(p_str('join_return_url', '', 255), ''),
        'use_comment' => p_bool('use_comment') ? '1' : '0',
        'use_job' => p_bool('use_job') ? '1' : '0',
        'use_hobby' => p_bool('use_hobby') ? '1' : '0',
        'use_handphone' => p_bool('use_handphone') ? '1' : '0',
        'use_mailing' => p_bool('use_mailing') ? '1' : '0',
        'header' => Html::sanitize(p_str('header', '', 20000)),
        'footer' => Html::sanitize(p_str('footer', '', 20000)),
    ];
    if ($g) {
        $sets = implode(',', array_map(static fn($k) => "$k=?", array_keys($vals)));
        Db::exec('UPDATE ' . Db::t('group_table') . " SET $sets WHERE no=?", [...array_values($vals), $g['no']]);
        $no = (int) $g['no'];
    } else {
        $cols = implode(',', array_keys($vals));
        $qs = implode(',', array_fill(0, count($vals), '?'));
        Db::exec('INSERT INTO ' . Db::t('group_table') . " ($cols) VALUES ($qs)", array_values($vals));
        $no = Db::lastId();
    }
    flash('저장되었습니다.');
    redirect(url('admin_group', ['no' => $no]));
}

function act_admin_group_delete(): void
{
    require_post();
    admin_guard();
    if (!Auth::isSuper()) abort(403, '그룹 삭제 권한이 없습니다.');
    $g = admin_group(p_int('no'));
    if (Db::val('SELECT COUNT(*) FROM ' . Db::t('admin_table') . ' WHERE group_no=?', [$g['no']])
        || Db::val('SELECT COUNT(*) FROM ' . Db::t('member_table') . ' WHERE group_no=?', [$g['no']])) {
        abort(400, '게시판이나 회원이 남아 있는 그룹은 삭제할 수 없습니다. 먼저 옮기거나 삭제하세요.');
    }
    Db::exec('DELETE FROM ' . Db::t('group_table') . ' WHERE no=?', [$g['no']]);
    flash('그룹을 삭제했습니다.');
    redirect(url('admin'));
}

/* ---------------- 게시판 ---------------- */

function act_admin_board(): void
{
    admin_guard();
    $no = g_int('no');
    $bd = $no ? admin_board($no) : null;
    if (!$bd) {
        $gno = is_post() ? p_int('group_no') : g_int('group_no');
        admin_group($gno);
    }
    if (!is_post()) {
        $groups = array_values(array_filter(Db::all('SELECT no, name FROM ' . Db::t('group_table') . ' ORDER BY no'),
            static fn($g) => Auth::isGroupAdmin((int) $g['no'])));
        View::page('admin/board', ['title' => $bd ? '게시판 설정' : '게시판 추가', 'bd' => $bd,
            'groupNo' => $bd ? (int) $bd['group_no'] : g_int('group_no'), 'groups' => $groups]);
        return;
    }
    require_post();
    $vals = [];
    foreach (ZB_BOARD_FIELDS as $k => $type) {
        $vals[$k] = match ($type) {
            'i' => (string) max(0, p_int($k)),
            'b' => p_bool($k) ? '1' : '0',
            'g' => (string) max(1, min(10, p_int($k, 10))),
            'h' => Html::sanitize(p_str($k, '', 20000)),
            default => trim(p_str($k, '', 5000)),
        };
    }
    $vals['use_html'] = (string) max(0, min(2, (int) $vals['use_html']));
    $vals['memo_num'] = (string) max(1, min(200, (int) $vals['memo_num']));
    $vals['page_num'] = (string) max(1, min(50, (int) $vals['page_num']));
    // 값이 없으면(예전 폼, 스크립트) 기존 값 / 새 게시판은 2 를 유지
    $vals['max_files'] = (string) (isset($_POST['max_files']) ? max(1, min(20, (int) $vals['max_files'])) : (int) ($bd['max_files'] ?? 2));
    $vals['title'] = mb_substr($vals['title'], 0, 255);
    // 화면: 기본(default) 또는 skin/ 폴더의 기존 스킨
    $skin = p_str('skinname', 'default', 60);
    $vals['skinname'] = in_array($skin, LegacySkin::available(), true) ? $skin : 'default';
    $vals['table_width'] = (string) max(10, min(3000, p_int('table_width', 95)));

    if ($bd) {
        $sets = implode(',', array_map(static fn($k) => "$k=?", array_keys($vals)));
        Db::exec('UPDATE ' . Db::t('admin_table') . " SET $sets WHERE no=?", [...array_values($vals), $bd['no']]);
        $no = (int) $bd['no'];
    } else {
        $id = trim(p_str('name', '', 40));
        if (!valid_board_id($id)) abort(400, '게시판 이름은 영문, 숫자, _ 로 40자 이내입니다.');
        if (Db::val('SELECT COUNT(*) FROM ' . Db::t('admin_table') . ' WHERE name=?', [$id])
            || Db::tableExists(Db::prefix() . 'board_' . $id)) {
            abort(400, '이미 있는 게시판 이름입니다.');
        }
        $gno = p_int('group_no');
        Schema::createBoard($id);
        $vals['name'] = $id;
        $vals['group_no'] = (string) $gno;
        $cols = implode(',', array_keys($vals));
        $qs = implode(',', array_fill(0, count($vals), '?'));
        Db::exec('INSERT INTO ' . Db::t('admin_table') . " ($cols) VALUES ($qs)", array_values($vals));
        $no = Db::lastId();
        Db::exec('UPDATE ' . Db::t('group_table') . ' SET board_num=board_num+1 WHERE no=?', [$gno]);
    }
    flash('저장되었습니다.');
    redirect(url('admin_board', ['no' => $no]));
}

function act_admin_board_delete(): void
{
    require_post();
    admin_guard();
    $bd = admin_board(p_int('no'));
    if (!Auth::isGroupAdmin((int) $bd['group_no'])) abort(403, '게시판 삭제 권한이 없습니다.');
    if (p_str('confirm_name') !== $bd['name']) abort(400, '확인을 위해 게시판 이름을 정확히 입력하세요.');
    $id = (string) $bd['name'];
    foreach (Db::all('SELECT file_name1, file_name2 FROM ' . Db::bt($id)) as $r) {
        Upload::remove($r['file_name1']);
        Upload::remove($r['file_name2']);
    }
    $ft = Db::t('board_file');
    foreach (Db::all("SELECT file_name FROM $ft WHERE board_no=?", [$bd['no']]) as $r) {
        Upload::remove($r['file_name']);
    }
    Db::exec("DELETE FROM $ft WHERE board_no=?", [$bd['no']]);
    Upload::removeBoardDir($id);
    Schema::dropBoard($id);
    Db::exec('DELETE FROM ' . Db::t('admin_table') . ' WHERE no=?', [$bd['no']]);
    Db::exec('UPDATE ' . Db::t('group_table') . ' SET board_num=GREATEST(board_num-1,0) WHERE no=?', [$bd['group_no']]);
    flash("게시판 '{$id}' 을(를) 삭제했습니다.");
    redirect(url('admin'));
}

/* ---------------- 카테고리 ---------------- */

function act_admin_category(): void
{
    admin_guard();
    $bd = admin_board(is_post() ? p_int('no') : g_int('no'));
    $tk = Db::bt((string) $bd['name'], 'category');
    if (is_post()) {
        require_post();
        $op = p_str('op');
        if ($op === 'add') {
            $name = trim(p_str('name', '', 100));
            if (is_blank($name)) abort(400, '이름을 입력하세요.');
            Db::exec("INSERT INTO $tk (num, name) VALUES (0, ?)", [$name]);
        } elseif ($op === 'rename') {
            $name = trim(p_str('name', '', 100));
            if (is_blank($name)) abort(400, '이름을 입력하세요.');
            Db::exec("UPDATE $tk SET name=? WHERE no=?", [$name, p_int('cno')]);
        } elseif ($op === 'delete') {
            $cno = p_int('cno');
            $to = p_int('move_to');
            if ($cno === $to || !Db::val("SELECT COUNT(*) FROM $tk WHERE no=?", [$to])) {
                abort(400, '글을 옮길 다른 카테고리를 선택하세요.');
            }
            Db::tx(function () use ($bd, $tk, $cno, $to) {
                Db::exec('UPDATE ' . Db::bt((string) $bd['name']) . ' SET category=? WHERE category=?', [$to, $cno]);
                Db::exec("DELETE FROM $tk WHERE no=?", [$cno]);
                Db::exec("UPDATE $tk SET num=(SELECT COUNT(*) FROM " . Db::bt((string) $bd['name']) . ' WHERE category=?) WHERE no=?', [$to, $to]);
            });
        }
        redirect(url('admin_category', ['no' => $bd['no']]));
    }
    View::page('admin/category', ['title' => '카테고리 관리', 'bd' => $bd, 'cats' => Db::all("SELECT * FROM $tk ORDER BY no")]);
}

/* ---------------- 회원 ---------------- */

function act_admin_members(): void
{
    $me = admin_guard();
    $gno = g_int('group_no', (int) $me['group_no']);
    admin_group($gno);
    $kw = g_str('keyword', '', 50);
    $page = max(1, g_int('page', 1));
    $per = 30;
    $where = 'WHERE group_no=?';
    $params = [$gno];
    if ($kw !== '') {
        $like = '%' . addcslashes($kw, '%_\\') . '%';
        $where .= ' AND (user_id LIKE ? OR name LIKE ? OR email LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    $total = (int) Db::val('SELECT COUNT(*) FROM ' . Db::t('member_table') . " $where", $params);
    $off = ($page - 1) * $per;
    $rows = Db::all('SELECT no, user_id, name, email, level, is_admin, board_name, point1, point2, reg_date, last_login FROM '
        . Db::t('member_table') . " $where ORDER BY no DESC LIMIT $off, $per", $params);
    View::page('admin/members', ['title' => '회원 관리', 'rows' => $rows, 'gno' => $gno, 'keyword' => $kw,
        'page' => $page, 'pages' => max(1, (int) ceil($total / $per)), 'total' => $total,
        'groups' => array_values(array_filter(Db::all('SELECT no, name FROM ' . Db::t('group_table') . ' ORDER BY no'),
            static fn($g) => Auth::isGroupAdmin((int) $g['no'])))]);
}

/** 대상 회원을 관리할 수 있는지 (자기보다 높은 권한/레벨은 불가) */
function admin_member(int $no): array
{
    $me = Auth::member();
    $u = Db::row('SELECT * FROM ' . Db::t('member_table') . ' WHERE no=?', [$no]);
    if (!$u) abort(404, '회원이 없습니다.');
    admin_group((int) $u['group_no']);
    if (!Auth::isSuper() && (int) $u['no'] !== (int) $me['no']
        && ((int) $u['is_admin'] <= (int) $me['is_admin'] || (int) $u['level'] <= (int) $me['level'])) {
        abort(403, '선택하신 회원의 정보를 변경할 권한이 없습니다.');
    }
    return $u;
}

function act_admin_member(): void
{
    $me = admin_guard();
    $u = admin_member(is_post() ? p_int('no') : g_int('no'));
    if (!is_post()) {
        $boards = Db::all('SELECT no, name, title FROM ' . Db::t('admin_table') . ' ORDER BY no');
        View::page('admin/member', ['title' => '회원 정보 수정', 'u' => $u, 'boards' => $boards, 'me' => $me,
            'groups' => Auth::isSuper() ? Db::all('SELECT no, name FROM ' . Db::t('group_table') . ' ORDER BY no') : []]);
        return;
    }
    require_post();
    $name = trim(p_str('name', '', 20));
    if (is_blank($name)) abort(400, '이름을 입력하세요.');
    $level = max(1, min(10, p_int('level', 10)));
    if (!Auth::isSuper()) {
        $level = max($level, (int) $me['level'] + 1);
    }
    $sets = ['name=?', 'email=?', 'homepage=?', 'level=?'];
    $vals = [$name, clean_email(p_str('email', '', 255)), clean_homepage(p_str('homepage', '', 255)), $level];
    if (Auth::isSuper() && (int) $u['no'] !== (int) $me['no']) {
        $sets[] = 'is_admin=?';
        $vals[] = (string) max(1, min(3, p_int('is_admin', 3)));
        $gno = p_int('group_no');
        if ($gno && $gno !== (int) $u['group_no'] && Db::val('SELECT COUNT(*) FROM ' . Db::t('group_table') . ' WHERE no=?', [$gno])) {
            $sets[] = 'group_no=?';
            $vals[] = $gno;
            Db::exec('UPDATE ' . Db::t('group_table') . ' SET member_num=GREATEST(member_num-1,0) WHERE no=?', [$u['group_no']]);
            Db::exec('UPDATE ' . Db::t('group_table') . ' SET member_num=member_num+1 WHERE no=?', [$gno]);
        }
    }
    if (Auth::isGroupAdmin((int) $u['group_no'])) {
        $bn = array_unique(array_filter(array_map('intval', (array) ($_POST['board_name'] ?? []))));
        $sets[] = 'board_name=?';
        $vals[] = implode(',', $bn);
    }
    $pw = p_str('new_password', '', 200);
    if ($pw !== '') {
        if (mb_strlen($pw) < (int) cfg('password_min', 8)) abort(400, '비밀번호가 너무 짧습니다.');
        $sets[] = 'password=?';
        $vals[] = Password::hash($pw);
        Auth::revokeAll((int) $u['no']);
    }
    $vals[] = $u['no'];
    Db::exec('UPDATE ' . Db::t('member_table') . ' SET ' . implode(',', $sets) . ' WHERE no=?', $vals);
    flash('저장되었습니다.');
    redirect(url('admin_member', ['no' => $u['no']]));
}

function act_admin_member_delete(): void
{
    require_post();
    $me = admin_guard();
    $u = admin_member(p_int('no'));
    if ((int) $u['no'] === (int) $me['no']) abort(400, '자기 자신은 삭제할 수 없습니다.');
    delete_member((int) $u['no']);
    flash('회원을 삭제했습니다.');
    redirect(url('admin_members', ['group_no' => $u['group_no']]));
}
