<?php
declare(strict_types=1);

/*
 * 포함된 스킨 전체 렌더링 테스트 (classic_board, classic_gallery, modern_dark_board, default_gallery, modern_dark_gallery, nzeo_ver4_bbs)
 *
 *   php tests/skins_render_test.php http://127.0.0.1:8088 admin '<관리자 비밀번호>'
 *
 * 스킨마다 게시판을 만들어 목록/보기/글쓰기/코멘트/답글/검색 화면이 오류 없이 나오는지,
 * 사용자 입력이 이스케이프되는지 확인하고 마지막에 게시판을 지웁니다. 테스트 DB 에서만 실행하세요.
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8088', '/');
$adminId = $argv[2] ?? 'admin';
$adminPw = $argv[3] ?? '';

require __DIR__ . '/client.php';

$P = '/index.php?act=';
$skins = ['classic_board', 'classic_gallery', 'modern_dark_board', 'default_gallery', 'modern_dark_gallery', 'nzeo_ver4_bbs'];
$withHead = ['modern_dark_board', 'default_gallery', 'modern_dark_gallery'];   // head.html 이 있는 스킨
$bad = ['Fatal error', 'Warning:', 'Parse error', 'Uncaught', 'Notice:', 'Deprecated:'];
$clean = static fn(string $b): bool => !array_filter($bad, static fn($x) => str_contains($b, $x));
$xss = '<script>alert(1)</script>';

$a = new Client($base);
$a->get($P . 'login');
$a->post($P . 'login', ['_csrf' => $a->csrf(), 'user_id' => $adminId, 'password' => $adminPw]);
check($a->status === 303, '관리자 로그인');

$made = [];
foreach ($skins as $skin) {
    echo "[$skin]\n";
    $bid = 'sk' . substr(md5($skin), 0, 6) . random_int(10, 99);
    $a->get($P . 'admin_board&group_no=1');
    $a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => $bid, 'title' => "스킨 $skin", 'skinname' => $skin, 'group_no' => 1,
        'memo_num' => 10, 'page_num' => 8, 'use_comment' => 1, 'use_pds' => 1, 'use_secret' => 1, 'use_category' => 1, 'use_showreply' => 1,
        'max_upload_size' => 1048576, 'max_files' => 2, 'grant_list' => 10, 'grant_view' => 10, 'grant_write' => 10, 'grant_reply' => 10,
        'grant_comment' => 10, 'grant_delete' => 1, 'grant_notice' => 1, 'grant_view_secret' => 1, 'grant_html' => 1, 'table_width' => 95]);
    check($a->status === 303, '게시판 만들기');
    $made[(int) (preg_match('/no=(\d+)/', $a->location(), $m) ? $m[1] : 0)] = $bid;

    $g = new Client($base);
    $g->get($P . "list&id=$bid");
    check($g->status === 200 && $clean($g->body) && str_contains($g->body, "skin.php/$skin/style.css"), '빈 목록');
    $g->get($P . "write&id=$bid&mode=write");
    check($g->status === 200 && $clean($g->body) && str_contains($g->body, 'name=file2'), '글쓰기 화면');
    $g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => "이름$xss", 'password' => 'skpw1', 'subject' => "제목$xss", 'memo' => "본문$xss"]);
    check($g->status === 303, '글 등록');
    $no = postno($g->location());
    $g->get($P . "view&id=$bid&no=$no");
    check($g->status === 200 && $clean($g->body), '보기');
    check(!str_contains($g->body, $xss) && str_contains($g->body, '&lt;script&gt;'), '보기 이스케이프');
    $g->post($P . "comment&id=$bid&no=$no", ['_csrf' => $g->csrf(), 'id' => $bid, 'no' => $no, 'name' => '댓글러', 'password' => 'skpw2', 'memo' => "댓글$xss"]);
    check($g->status === 303, '코멘트 등록');
    $g->get($P . "view&id=$bid&no=$no");
    check($clean($g->body) && str_contains($g->body, '댓글&lt;script') && !str_contains($g->body, $xss), '코멘트 표시');
    $g->get($P . "write&id=$bid&mode=reply&no=$no");
    check($g->status === 200 && $clean($g->body), '답글 화면');
    $g->post($P . "write&id=$bid&mode=reply&no=$no", ['_csrf' => $g->csrf(), 'name' => '답글러', 'password' => 'skpw3', 'subject' => '답글 제목', 'memo' => 'r']);
    check($g->status === 303, '답글 등록');
    $rno = postno($g->location());
    $g->get($P . "list&id=$bid");
    check($clean($g->body) && str_contains($g->body, '답글 제목') && !str_contains($g->body, $xss), '목록 (글 2개)');
    $g->get($P . "list&id=$bid&sn=off&ss=on&sc=on&keyword=" . rawurlencode('답글'));
    check($g->status === 200 && $clean($g->body) && str_contains($g->body, "no=$rno") && !str_contains($g->body, "no=$no&amp;"), '검색 (답글만 걸림)');
    $g->get($P . "delete&id=$bid&no=$rno");
    check($g->status === 200 && $clean($g->body) && str_contains($g->body, 'password'), '삭제 확인 화면');
    $g->get($P . "list&id=$bid");
    if (in_array($skin, $withHead, true)) {
        check(str_contains($g->body, 'name="viewport"'), 'head.html 의 viewport');
    } else {
        check(!str_contains($g->body, 'name="viewport"'), 'head.html 없는 스킨은 viewport 없음');
    }
}

echo "[정리]\n";
foreach ($made as $bno => $name) {
    $a->get($P . "admin_board&no=$bno");
    $a->post($P . 'admin_board_delete', ['_csrf' => $a->csrf(), 'no' => $bno, 'confirm_name' => $name]);
    check($a->status === 303, "게시판 삭제 $name");
}

echo "\n결과: 통과 $pass, 실패 $fail\n";
exit($fail ? 1 : 0);
