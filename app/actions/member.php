<?php
declare(strict_types=1);

/*
 * 회원 기능 (login*.php, logout.php, member_join*.php, member_modify*.php,
 * member_out.php, view_info.php, member_memo*.php 대체)
 *
 * 주민등록번호 수집 기능은 개인정보보호법상 수집이 금지되어 제거했습니다.
 */

function act_login(): void
{
    $sUrl = safe_redirect_target(is_post() ? p_str('s_url', '', 1000) : g_str('s_url', '', 1000), url('home'));
    if (Auth::member()) {
        redirect($sUrl);
    }
    if (is_post()) {
        require_post();
        throttle_check('login');
        $uid = trim(p_str('user_id', '', 20));
        $pw = p_str('password', '', 200);
        if ($uid === '' || $pw === '') {
            abort(400, '아이디와 비밀번호를 입력하여 주십시요.');
        }
        $m = Auth::attempt($uid, $pw);
        if (!$m) {
            throttle_fail('login');
            zb_log('auth', 'login fail ' . client_ip() . ' ' . $uid);
            View::page('member/login', ['title' => '로그인', 'error' => '아이디 또는 비밀번호가 올바르지 않습니다.', 'sUrl' => $sUrl, 'userId' => $uid]);
            return;
        }
        Auth::login($m, p_bool('auto_login'));
        redirect($sUrl);
    }
    View::page('member/login', ['title' => '로그인', 'error' => '', 'sUrl' => $sUrl, 'userId' => '']);
}

function act_logout(): void
{
    require_post_or_token();
    Auth::logout();
    flash('로그아웃 되었습니다.');
    redirect(safe_redirect_target(is_post() ? p_str('s_url', '', 1000) : g_str('s_url', '', 1000), url('home')));
}

function member_join_group(): array
{
    $gno = is_post() ? p_int('group_no') : g_int('group_no');
    $g = $gno ? Db::row('SELECT * FROM ' . Db::t('group_table') . ' WHERE no=?', [$gno]) : null;
    if (!$g) {
        $g = Db::row('SELECT * FROM ' . Db::t('group_table') . " WHERE use_join='1' ORDER BY no LIMIT 1");
    }
    if (!$g || (string) $g['use_join'] !== '1') {
        abort(403, '회원 가입을 받지 않습니다.');
    }
    return $g;
}

/** 회원 정보 폼 입력값 검사 (가입/수정 공통) */
function member_form_input(array $g, bool $isJoin): array
{
    $v = [
        'name' => trim(p_str('name', '', 20)),
        'email' => clean_email(p_str('email', '', 255)),
        'homepage' => clean_homepage(p_str('homepage', '', 255)),
        'comment' => (string) $g['use_comment'] === '1' ? trim(p_str('comment', '', 2000)) : '',
        'job' => (string) $g['use_job'] === '1' ? trim(p_str('job', '', 50)) : '',
        'hobby' => (string) $g['use_hobby'] === '1' ? trim(p_str('hobby', '', 50)) : '',
        'handphone' => (string) $g['use_handphone'] === '1' ? trim(p_str('handphone', '', 20)) : '',
        'mailing' => p_bool('mailing') ? '1' : '0',
        'openinfo' => p_bool('openinfo') ? '1' : '0',
        'open_email' => p_bool('open_email') ? '1' : '0',
        'open_homepage' => p_bool('open_homepage') ? '1' : '0',
        'open_comment' => p_bool('open_comment') ? '1' : '0',
    ];
    if (is_blank($v['name'])) abort(400, '이름을 입력하여 주십시요.');
    if ($v['email'] === '' && p_str('email') !== '') abort(400, '이메일 주소가 올바르지 않습니다.');
    $pw = p_str('password', '', 200);
    $pw2 = p_str('password2', '', 200);
    if ($isJoin || $pw !== '') {
        if (mb_strlen($pw) < (int) cfg('password_min', 8)) abort(400, '비밀번호는 ' . (int) cfg('password_min', 8) . '자 이상이어야 합니다.');
        if ($pw !== $pw2) abort(400, '비밀번호 확인이 일치하지 않습니다.');
        $v['password'] = Password::hash($pw);
    }
    return $v;
}

function act_join(): void
{
    if (Auth::member()) {
        abort(400, '이미 로그인되어 있습니다.');
    }
    $g = member_join_group();
    if (!is_post()) {
        View::page('member/join', ['title' => '회원 가입', 'g' => $g, 'm' => null]);
        return;
    }
    require_post();
    throttle_check('join');
    $uid = trim(p_str('user_id', '', 20));
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $uid)) {
        abort(400, '아이디는 영문, 숫자, _ 로 3~20자입니다.');
    }
    $v = member_form_input($g, true);
    if (Db::val('SELECT COUNT(*) FROM ' . Db::t('member_table') . ' WHERE user_id=?', [$uid])) {
        abort(400, '이미 사용 중인 아이디입니다.');
    }
    $level = max(2, min(10, (int) $g['join_level']));
    Db::exec('INSERT INTO ' . Db::t('member_table') . ' (group_no, user_id, password, name, level, email, homepage, comment, job, hobby,
            handphone, mailing, openinfo, open_email, open_homepage, open_comment, reg_date, is_admin)
        VALUES (?,?,?,?,?,?,?,?,?,?, ?,?,?,?,?,?,?,\'3\')', [
        $g['no'], $uid, $v['password'], $v['name'], $level, $v['email'], $v['homepage'], $v['comment'], $v['job'], $v['hobby'],
        $v['handphone'], $v['mailing'], $v['openinfo'], $v['open_email'], $v['open_homepage'], $v['open_comment'], time(),
    ]);
    $no = Db::lastId();
    throttle_fail('join'); // 가입도 IP 당 횟수 제한
    Db::exec('UPDATE ' . Db::t('group_table') . ' SET member_num=member_num+1 WHERE no=?', [$g['no']]);
    $m = Db::row('SELECT * FROM ' . Db::t('member_table') . ' WHERE no=?', [$no]);
    Auth::login($m, false);
    flash('회원 가입이 완료되었습니다.');
    redirect(safe_redirect_target((string) $g['join_return_url'], url('home')));
}

function require_login(): array
{
    $m = Auth::member();
    if (!$m) {
        redirect(url('login', ['s_url' => current_url()]));
    }
    return $m;
}

function act_modify(): void
{
    $m = require_login();
    $g = Db::row('SELECT * FROM ' . Db::t('group_table') . ' WHERE no=?', [$m['group_no']]) ?? [];
    if (!is_post()) {
        View::page('member/join', ['title' => '회원 정보 수정', 'g' => $g, 'm' => $m]);
        return;
    }
    require_post();
    throttle_check('pw');
    if (!Password::verify(p_str('old_password', '', 200), $m['password'])) {
        throttle_fail('pw');
        abort(403, '현재 비밀번호가 올바르지 않습니다.');
    }
    $v = member_form_input($g ?: ['use_comment' => '1', 'use_job' => '0', 'use_hobby' => '0', 'use_handphone' => '0'], false);
    $sets = [];
    $vals = [];
    foreach ($v as $k => $val) {
        $sets[] = "$k=?";
        $vals[] = $val;
    }
    $vals[] = $m['no'];
    Db::exec('UPDATE ' . Db::t('member_table') . ' SET ' . implode(',', $sets) . ' WHERE no=?', $vals);
    if (isset($v['password'])) {
        Auth::revokeAll((int) $m['no']);
        session_regenerate_id(true);
    }
    flash('회원 정보가 수정되었습니다.');
    redirect(url('modify'));
}

function act_leave(): void
{
    $m = require_login();
    if (!is_post()) {
        View::page('member/leave', ['title' => '회원 탈퇴']);
        return;
    }
    require_post();
    throttle_check('pw');
    if (!Password::verify(p_str('password', '', 200), $m['password'])) {
        throttle_fail('pw');
        abort(403, '비밀번호가 올바르지 않습니다.');
    }
    if ((int) $m['is_admin'] === 1) {
        abort(400, '최고관리자는 탈퇴할 수 없습니다.');
    }
    delete_member((int) $m['no']);
    Auth::logout();
    flash('정상적으로 탈퇴가 되었습니다.');
    redirect(url('home'));
}

function delete_member(int $no): void
{
    $m = Db::row('SELECT * FROM ' . Db::t('member_table') . ' WHERE no=?', [$no]);
    if (!$m) return;
    Db::exec('DELETE FROM ' . Db::t('member_table') . ' WHERE no=?', [$no]);
    Db::exec('DELETE FROM ' . Db::t('get_memo') . ' WHERE member_no=?', [$no]);
    Db::exec('DELETE FROM ' . Db::t('send_memo') . ' WHERE member_no=?', [$no]);
    Db::exec('UPDATE ' . Db::t('group_table') . ' SET member_num=GREATEST(member_num-1,0) WHERE no=?', [$m['group_no']]);
    Auth::revokeAll($no);
}

/** 회원 정보 보기 (공개 설정된 항목만) */
function act_member(): void
{
    $u = Db::row('SELECT * FROM ' . Db::t('member_table') . ' WHERE no=?', [g_int('member_no')]);
    if (!$u) abort(404, '회원 정보가 없습니다.');
    $me = Auth::member();
    $full = Auth::isSuper() || ($me && (int) $me['no'] === (int) $u['no']);
    View::page('member/info', ['title' => '회원 정보', 'u' => $u, 'full' => $full, 'canMemo' => $me && (int) $me['no'] !== (int) $u['no']]);
}

/* ------------------------------------------------------------------
 * 쪽지
 * ------------------------------------------------------------------ */

function refresh_new_memo(int $no): void
{
    $n = (int) Db::val('SELECT COUNT(*) FROM ' . Db::t('get_memo') . " WHERE member_no=? AND readed='0'", [$no]);
    Db::exec('UPDATE ' . Db::t('member_table') . ' SET new_memo=? WHERE no=?', [$n > 0 ? '1' : '0', $no]);
}

function act_memo(): void
{
    $m = require_login();
    $box = g_str('box') === 'sent' ? 'sent' : 'inbox';
    $page = max(1, g_int('page', 1));
    $per = 20;
    $off = ($page - 1) * $per;
    $mt = Db::t('member_table');
    if ($box === 'inbox') {
        $total = (int) Db::val('SELECT COUNT(*) FROM ' . Db::t('get_memo') . ' WHERE member_no=?', [$m['no']]);
        $rows = Db::all('SELECT g.no, g.subject, g.readed, g.reg_date, u.user_id, u.name FROM ' . Db::t('get_memo')
            . " g LEFT JOIN $mt u ON u.no=g.member_from WHERE g.member_no=? ORDER BY g.no DESC LIMIT $off, $per", [$m['no']]);
    } else {
        $total = (int) Db::val('SELECT COUNT(*) FROM ' . Db::t('send_memo') . ' WHERE member_no=?', [$m['no']]);
        $rows = Db::all('SELECT s.no, s.subject, s.readed, s.reg_date, u.user_id, u.name FROM ' . Db::t('send_memo')
            . " s LEFT JOIN $mt u ON u.no=s.member_to WHERE s.member_no=? ORDER BY s.no DESC LIMIT $off, $per", [$m['no']]);
    }
    View::page('memo/list', ['title' => '쪽지함', 'box' => $box, 'rows' => $rows, 'page' => $page,
        'pages' => max(1, (int) ceil($total / $per))]);
}

function act_memo_view(): void
{
    $m = require_login();
    $box = g_str('box') === 'sent' ? 'sent' : 'inbox';
    $mt = Db::t('member_table');
    if ($box === 'inbox') {
        $r = Db::row('SELECT g.*, u.user_id, u.name, u.no AS other_no FROM ' . Db::t('get_memo')
            . " g LEFT JOIN $mt u ON u.no=g.member_from WHERE g.no=? AND g.member_no=?", [g_int('no'), $m['no']]);
        if ($r && (string) $r['readed'] === '0') {
            Db::exec('UPDATE ' . Db::t('get_memo') . " SET readed='1' WHERE no=?", [$r['no']]);
            // 보낸 쪽지함의 읽음 표시 (같은 시각/제목으로 매칭 - 기존 구조 유지)
            Db::exec('UPDATE ' . Db::t('send_memo') . " SET readed='1' WHERE member_no=? AND member_to=? AND reg_date=? AND subject=?",
                [$r['member_from'], $m['no'], $r['reg_date'], $r['subject']]);
            refresh_new_memo((int) $m['no']);
        }
    } else {
        $r = Db::row('SELECT s.*, u.user_id, u.name, u.no AS other_no FROM ' . Db::t('send_memo')
            . " s LEFT JOIN $mt u ON u.no=s.member_to WHERE s.no=? AND s.member_no=?", [g_int('no'), $m['no']]);
    }
    if (!$r) abort(404, '쪽지가 없습니다.');
    View::page('memo/view', ['title' => '쪽지', 'box' => $box, 'r' => $r]);
}

function act_memo_send(): void
{
    $m = require_login();
    if (!is_post()) {
        $to = '';
        if (g_int('to')) {
            $to = (string) Db::val('SELECT user_id FROM ' . Db::t('member_table') . ' WHERE no=?', [g_int('to')]);
        }
        View::page('memo/send', ['title' => '쪽지 보내기', 'to' => $to, 'subject' => g_str('subject', '', 200)]);
        return;
    }
    require_post();
    $to = Db::row('SELECT no FROM ' . Db::t('member_table') . ' WHERE user_id=?', [trim(p_str('to', '', 20))]);
    if (!$to) abort(400, '받는 회원을 찾을 수 없습니다.');
    $subject = trim(p_str('subject', '', 200));
    $memo = trim(p_str('memo', '', 20000));
    if (is_blank($subject) || is_blank($memo)) abort(400, '제목과 내용을 입력하세요.');
    $recent = (int) Db::val('SELECT COUNT(*) FROM ' . Db::t('send_memo') . ' WHERE member_no=? AND reg_date>?', [$m['no'], time() - 60]);
    if ($recent >= 10 && !Auth::isSuper()) abort(429, '잠시 후 다시 보내세요.');
    $now = time();
    Db::exec('INSERT INTO ' . Db::t('get_memo') . ' (member_no, member_from, subject, memo, readed, reg_date) VALUES (?,?,?,?,\'0\',?)',
        [$to['no'], $m['no'], $subject, $memo, $now]);
    Db::exec('INSERT INTO ' . Db::t('send_memo') . ' (member_no, member_to, subject, memo, readed, reg_date) VALUES (?,?,?,?,\'0\',?)',
        [$m['no'], $to['no'], $subject, $memo, $now]);
    Db::exec('UPDATE ' . Db::t('member_table') . " SET new_memo='1' WHERE no=?", [$to['no']]);
    flash('쪽지를 보냈습니다.');
    redirect(url('memo', ['box' => 'sent']));
}

function act_memo_delete(): void
{
    require_post();
    $m = require_login();
    $box = p_str('box') === 'sent' ? 'sent' : 'inbox';
    $t = $box === 'sent' ? Db::t('send_memo') : Db::t('get_memo');
    $nos = array_slice(array_filter(array_map('intval', (array) ($_POST['nos'] ?? []))), 0, 200);
    foreach ($nos as $no) {
        Db::exec("DELETE FROM $t WHERE no=? AND member_no=?", [$no, $m['no']]);
    }
    refresh_new_memo((int) $m['no']);
    redirect(url('memo', ['box' => $box]));
}
