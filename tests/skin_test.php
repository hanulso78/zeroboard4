<?php
declare(strict_types=1);

/*
 * 기존 스킨 호환 테스트 (nzeo_ver4_bbs, zero_vote)
 *
 *   php tests/skin_test.php http://127.0.0.1:8088 admin '<관리자 비밀번호>'
 *
 * 테스트용 게시판을 만들고 지우지 않으므로 테스트 DB 에서만 실행하세요.
 * (연속 글쓰기 제한 때문에 app/config.php 에 'post_interval' => 0 을 두고 실행)
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8088', '/');
$adminId = $argv[2] ?? 'admin';
$adminPw = $argv[3] ?? '';

require __DIR__ . '/client.php';

$P = '/index.php?act=';
$tag = date('His') . random_int(10, 99);
$bs = 'skn' . $tag;
$bv = 'vot' . $tag;
$basePath = rtrim((string) parse_url($base, PHP_URL_PATH), '/');

function view_no(Client $c): int
{
    return postno($c->location());
}

// ---------------------------------------------------------------
echo "[1] 관리자: 스킨 게시판 만들기\n";
$a = new Client($base);
$a->get($P . 'login');
$a->post($P . 'login', ['_csrf' => $a->csrf(), 'user_id' => $adminId, 'password' => $adminPw]);
check($a->status === 303, '관리자 로그인');
$a->get($P . 'admin_board&group_no=1');
check(str_contains($a->body, 'nzeo_ver4_bbs') && str_contains($a->body, 'zero_vote'), '설정 화면에 기존 스킨 목록 표시');
$common = ['group_no' => 1, 'memo_num' => 15, 'page_num' => 8, 'use_comment' => 1, 'use_secret' => 1, 'use_category' => 1,
    'use_pds' => 1, 'use_homelink' => 1, 'use_autolink' => 1, 'use_status' => 1, 'use_html' => 1, 'max_upload_size' => 1048576,
    'grant_list' => 10, 'grant_view' => 10, 'grant_write' => 10, 'grant_reply' => 10, 'grant_comment' => 10,
    'grant_delete' => 1, 'grant_notice' => 1, 'grant_view_secret' => 1, 'grant_html' => 1, 'table_width' => 600];
$a->get($P . 'admin_board&group_no=1');
$a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => $bs, 'title' => '스킨<테스트>', 'skinname' => 'nzeo_ver4_bbs', 'use_showreply' => 1] + $common);
check($a->status === 303, "게시판 $bs (nzeo_ver4_bbs)");
$a->get($P . 'admin_board&group_no=1');
$a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => $bv, 'title' => '설문', 'skinname' => 'zero_vote'] + array_merge($common, ['use_category' => 0]));
check($a->status === 303, "게시판 $bv (zero_vote)");
$a->get($P . 'admin_board&group_no=1');
$a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => 'bad' . $tag, 'skinname' => '../../etc'] + $common);
$a->get($P . 'list&id=bad' . $tag);
check(!str_contains($a->body, 'skin.php/'), '없는 스킨 이름은 기본 화면으로 저장');

// ---------------------------------------------------------------
echo "[2] 목록 화면 (스킨)\n";
$g = new Client($base);
$g->get($P . "list&id=$bs");
check($g->status === 200, '목록 200', (string) $g->status);
check(str_contains($g->header('content-security-policy'), "'unsafe-inline'"), '스킨 화면만 CSP 완화');
check(str_contains($g->body, 'skin.php/nzeo_ver4_bbs/style.css'), '스킨 CSS 연결');
check(str_contains($g->body, 'Zeroboard</font></a>') && str_contains($g->body, 'Copyright 1999-'), '저작권 표시 유지');
check(str_contains($g->body, '라이센스'), '라이선스 주석 유지');
check(str_contains($g->body, 'width="600"'), '게시판 폭 적용');
check(str_contains($g->body, '스킨&lt;테스트&gt;'), '게시판 제목 이스케이프');
check(preg_match('/<form method=post name=list action=list_all\.php><input type="hidden" name="_csrf"/', $g->body) === 1, 'POST 폼에 CSRF 토큰 삽입');
check(!preg_match('/<form method=get[^>]*><input type="hidden" name="_csrf"/i', $g->body), 'GET 폼에는 토큰 없음');
$g->get('/skin.php/nzeo_ver4_bbs/list_main.php');
check($g->status === 404, '스킨 PHP 파일은 내려받기 불가');
$g->get('/skin.php/nzeo_ver4_bbs/t.gif');
check($g->status === 200 && str_starts_with($g->header('content-type'), 'image/gif'), '스킨 이미지 제공');
$g->get('/skin.php/_common/member_face.gif');
check($g->status === 200, '공용 이미지 제공');

// ---------------------------------------------------------------
echo "[3] 글쓰기 (스킨 폼 → write_ok.php)\n";
$g->get($P . "write&id=$bs&mode=write");
check($g->status === 200 && str_contains($g->body, 'action=write_ok.php'), '스킨 글쓰기 폼');
check(str_contains($g->body, 'function check_submit'), '예전 글쓰기 스크립트 포함');
$tok = $g->csrf();
$xss = '<img src=x onerror=alert(1)>';
$post = ['id' => $bs, 'mode' => 'write', 'no' => '', 'name' => "<script>n</script>손님", 'password' => 'gpw1',
    'subject' => "제목 $xss", 'memo' => "본문 <script>alert(2)</script>\nhttp://example.com/a?b=1&c=2", 'category' => '1',
    'sitelink1' => 'javascript:alert(3)'];
$g->post('/write_ok.php', $post);
check($g->status === 400, 'CSRF 토큰 없으면 거부', (string) $g->status);
$g->post('/write_ok.php', $post + ['_csrf' => $tok]);
check($g->status === 303, '글 등록', (string) $g->status . ' ' . substr(strip_tags($g->body), 0, 200));
$no1 = view_no($g);
$g->get($g->location());
check($g->status === 200, '글 보기 (스킨)');
check(!str_contains($g->body, '<img src=x onerror') && str_contains($g->body, '&lt;img src=x onerror'), '제목 XSS 이스케이프');
check(!str_contains($g->body, '<script>alert(2)') && !str_contains($g->body, '<script>n</script>'), '본문/이름 XSS 이스케이프');
check(str_contains($g->body, 'href="http://example.com/a?b=1&amp;c=2"'), '자동 링크');
check(!str_contains($g->body, 'javascript:alert(3)'), 'javascript: 링크 제거');
check(str_contains($g->body, 'action=comment_ok.php') && preg_match('/action=comment_ok\.php[^>]*><input type="hidden" name="_csrf"/', $g->body) === 1, '코멘트 폼 + CSRF');
check(preg_match('/act=vote/', $g->body) === 0, '글쓴이는 추천 링크 없음');

// ---------------------------------------------------------------
echo "[4] 코멘트 / 추천\n";
$tok = $g->csrf();
$g->post('/comment_ok.php', ['_csrf' => $tok, 'id' => $bs, 'no' => $no1, 'name' => '댓글<b>러', 'password' => 'cpw1', 'memo' => "코멘트 <script>alert(4)</script>\n둘째 줄"]);
check($g->status === 303, '코멘트 등록', (string) $g->status);
$g->get($P . "view&id=$bs&no=$no1");
check(str_contains($g->body, '코멘트 &lt;script&gt;') && str_contains($g->body, '댓글&lt;b&gt;러'), '코멘트 이스케이프');
check(str_contains($g->body, '둘째 줄'), '코멘트 줄바꿈');
$gv = new Client($base);
$gv->get($P . "view&id=$bs&no=$no1");
preg_match('/href="([^"]*act=vote[^"]*)"/', $gv->body, $m);
$voteUrl = html_entity_decode($m[1] ?? '');
check(preg_match('/_csrf=[0-9a-f]{64}/', $voteUrl) === 1, '추천 링크에 토큰');
$gv->get(preg_replace('/&_csrf=[0-9a-f]+/', '', $voteUrl));
check(in_array($gv->status, [400, 405], true), '토큰 없는 추천 링크 거부', (string) $gv->status);
$gv->get($voteUrl);
check($gv->status === 303, '추천 (링크)');
$gv->get($P . "view&id=$bs&no=$no1");
check(str_contains($gv->body, '추천 : <b>1</b>') && !str_contains($gv->body, 'act=vote'), '추천 수 반영, 다시 추천 불가');

// ---------------------------------------------------------------
echo "[5] 비밀글 (스킨 비밀번호 화면)\n";
$g2 = new Client($base);
$g2->get($P . "write&id=$bs&mode=write");
$g2->post('/write_ok.php', ['_csrf' => $g2->csrf(), 'id' => $bs, 'mode' => 'write', 'name' => '비밀', 'password' => 'spw1',
    'subject' => '비밀글', 'memo' => '비밀 내용 XYZ', 'is_secret' => '1', 'category' => '1']);
$noS = view_no($g2);
check($noS > 0, '비밀글 등록');
$g3 = new Client($base);
$g3->get($P . "view&id=$bs&no=$noS");
check(!str_contains($g3->body, '비밀 내용 XYZ') && str_contains($g3->body, 'name=password'), '비밀번호 입력 화면(스킨)');
check(preg_match('/<form method=post name=delete action=[^>]*act=secret[^>]*><input type="hidden" name="_csrf"/', $g3->body) === 1, '비밀번호 폼이 새 동작으로 연결');
$t3 = $g3->csrf();
$g3->post($P . "secret&id=$bs&no=$noS", ['_csrf' => $t3, 'password' => 'wrong']);
check($g3->status === 403, '틀린 비밀번호 거부');
$g3->post($P . "secret&id=$bs&no=$noS", ['_csrf' => $t3, 'password' => 'spw1']);
$g3->get($P . "view&id=$bs&no=$noS");
check(str_contains($g3->body, '비밀 내용 XYZ'), '맞는 비밀번호로 열람');

// ---------------------------------------------------------------
echo "[6] 수정 / 삭제 (스킨 화면)\n";
$a->get($P . "write&id=$bs&mode=modify&no=$no1");
check(str_contains($a->body, '<!--') && str_contains($a->body, 'name=subject'), '관리자 수정 폼 (작성자 칸 숨김)');
$a->post('/write_ok.php', ['_csrf' => $a->csrf(), 'id' => $bs, 'mode' => 'modify', 'no' => $no1, 'subject' => '관리자가 고친 제목',
    'memo' => '고친 본문', 'category' => '1']);
check($a->status === 303, '관리자가 비회원 글 수정', (string) $a->status . ' ' . substr(strip_tags($a->body), 0, 200));
$a->get($P . "view&id=$bs&no=$no1");
check(str_contains($a->body, '관리자가 고친 제목') && str_contains($a->body, '&lt;script&gt;n&lt;/script&gt;손님'), '작성자 이름 유지');

$g3->get($P . "comment_delete&id=$bs&no=$no1&c_no=1");
$cno = 0;
$g->get($P . "view&id=$bs&no=$no1");
if (preg_match('/act=comment_delete[^"]*c_no=(\d+)/', html_entity_decode($g->body), $m)) $cno = (int) $m[1];
$g3->get($P . "comment_delete&id=$bs&no=$no1&c_no=$cno");
check($g3->status === 200 && str_contains($g3->body, 'name=password'), '코멘트 삭제 확인(스킨)');
$t3 = $g3->csrf();
$g3->post($P . "comment_delete&id=$bs&no=$no1&c_no=$cno", ['_csrf' => $t3, 'password' => 'nope']);
check($g3->status === 403, '틀린 비밀번호로 코멘트 삭제 거부');
$g3->post($P . "comment_delete&id=$bs&no=$no1&c_no=$cno", ['_csrf' => $t3, 'password' => 'cpw1']);
check($g3->status === 303, '코멘트 삭제');

$g3->get($P . "delete&id=$bs&no=$no1");
check($g3->status === 200 && str_contains($g3->body, '글을 삭제하시겠습니까') && str_contains($g3->body, 'name=password'), '글 삭제 확인(스킨)');
check(!str_contains($g3->body, '"관리자가 고친 제목" 글을'), '삭제 확인 제목 이스케이프');
$t3 = $g3->csrf();
$g3->post($P . "delete&id=$bs&no=$no1", ['_csrf' => $t3, 'password' => 'bad']);
check($g3->status === 403, '틀린 비밀번호로 삭제 거부');
$g3->post($P . "delete&id=$bs&no=$no1", ['_csrf' => $t3, 'password' => 'gpw1']);
check($g3->status === 303, '글 삭제');
$g3->get($P . "view&id=$bs&no=$no1");
check($g3->status === 404, '삭제 확인');

// ---------------------------------------------------------------
echo "[7] 설문 (zero_vote)\n";
$a->get($P . "write&id=$bv&mode=write");
check($a->status === 200 && str_contains($a->body, '새로운 설문조사 작성'), '설문 작성 폼(스킨)');
$a->post('/write_ok.php', ['_csrf' => $a->csrf(), 'id' => $bv, 'mode' => 'write', 'subject' => '좋아하는 색은?', 'memo' => '설문조사' . time(), 'use_html' => '1']);
$root = view_no($a);
check($root > 0, '설문 등록');
foreach (['빨강', '파랑'] as $i => $item) {
    $a->get($P . "write&id=$bv&mode=reply&no=$root");
    $a->post('/write_ok.php', ['_csrf' => $a->csrf(), 'id' => $bv, 'mode' => 'reply', 'no' => $root, 'subject' => $item, 'memo' => '설문조사' . time() . $i, 'use_html' => '1']);
    check($a->status === 303, "항목 추가: $item", (string) $a->status . ' ' . substr(strip_tags($a->body), 0, 200));
}
$g->get($P . "list&id=$bv");
check($g->status === 200 && str_contains($g->body, '빨강') && str_contains($g->body, '파랑'), '목록에 설문 항목 표시 (vote_check 대체)');
$g->get($P . "view&id=$bv&no=$root");
check(str_contains($g->body, '좋아하는 색은?') && str_contains($g->body, '빨강'), '설문 보기');
preg_match_all('/href="([^"]*act=poll_vote[^"]*)"/', $g->body, $mm);
check(count($mm[1]) === 2, '항목별 투표 링크', (string) count($mm[1]));
$g->get(html_entity_decode($mm[1][0] ?? ''));
check($g->status === 303, '투표');
$g->get(html_entity_decode($mm[1][1] ?? ''));
$g->get($P . "view&id=$bv&no=$root");
check(str_contains($g->body, '(1 voted)') && preg_match('/act=poll_vote/', $g->body) === 0, '한 번만 투표, 결과 반영');
check(str_contains($g->body, '100%'), '득표율 막대');

// ---------------------------------------------------------------
echo "[8] 관리자 선택 삭제 (select_list_all.php)\n";
$ids = [];
foreach ([1, 2] as $i) {
    $a->get($P . "write&id=$bs&mode=write");
    $a->post('/write_ok.php', ['_csrf' => $a->csrf(), 'id' => $bs, 'mode' => 'write', 'subject' => "정리 $i", 'memo' => "정리할 글 $i " . microtime(true), 'category' => '1']);
    $ids[] = view_no($a);
}
$a->get($P . "list&id=$bs");
check(str_contains($a->body, 'name=cart') && str_contains($a->body, 'javascript:delete_all()'), '관리자: 선택 상자와 관리자기능');
$g->get('/select_list_all.php?id=' . $bs . '&selected=' . implode(';', $ids) . ';');
check($g->status === 403, '비관리자는 정리 창 사용 불가');
$a->get('/select_list_all.php?id=' . $bs . '&selected=' . implode(';', $ids) . ';');
check($a->status === 200 && str_contains($a->body, '<b>2</b>개'), '정리 창');
$a->post($P . "delete_selected&id=$bs&popup=1", ['_csrf' => $a->csrf(), 'cart' => $ids]);
check($a->status === 200 && str_contains($a->body, 'opener.location.reload'), '선택 삭제 후 창 닫기');
$a->get($P . "view&id=$bs&no={$ids[0]}");
check($a->status === 404, '선택한 글 삭제됨');

// ---------------------------------------------------------------
echo "[9] 로그아웃 링크 / 예전 주소\n";
$a->get($P . "list&id=$bs");
preg_match('/href="([^"]*act=logout[^"]*)"/', $a->body, $m);
$lo = html_entity_decode($m[1] ?? '');
check(str_contains($lo, '_csrf='), '로그아웃 링크에 토큰');
$a->get(preg_replace('/&_csrf=[0-9a-f]+/', '', $lo));
check($a->status === 405 || $a->status === 400, '토큰 없는 로그아웃 거부');
$a->get($lo);
check($a->status === 303, '로그아웃');
$a->get($P . "list&id=$bs");
check(str_contains($a->body, 'act=login'), '로그아웃 상태');
$g->get("/zboard.php?id=$bs");
check($g->status === 301, '예전 주소 zboard.php');
$g->get('/member_memo3.php');
check($g->status === 302, '예전 쪽지함 주소');

echo "\n결과: 통과 $pass, 실패 $fail\n";
exit($fail ? 1 : 0);
