<?php
declare(strict_types=1);

/*
 * 최근 글 스킨(latest_skin) 테스트
 *
 *   php tests/latest_test.php http://127.0.0.1:8088 admin '<관리자 비밀번호>'
 *
 * 테스트용 게시판을 만들고 마지막에 지웁니다. 테스트 DB 에서만 실행하세요.
 * (연속 글쓰기 제한 때문에 app/config.php 에 'post_interval' => 0 을 두고 실행)
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8088', '/');
$adminId = $argv[2] ?? 'admin';
$adminPw = $argv[3] ?? '';

require __DIR__ . '/client.php';

$P = '/index.php?act=';
$bid = 'lat' . date('His') . random_int(10, 99);
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

echo "[1] 준비\n";
$a = new Client($base);
$a->get($P . 'login');
$a->post($P . 'login', ['_csrf' => $a->csrf(), 'user_id' => $adminId, 'password' => $adminPw]);
check($a->status === 303, '관리자 로그인');
$a->get($P . 'admin_board&group_no=1');
$a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => $bid, 'title' => '최근', 'skinname' => 'default', 'group_no' => 1,
    'memo_num' => 15, 'page_num' => 8, 'use_comment' => 1, 'use_pds' => 1, 'use_secret' => 1, 'use_html' => 1, 'max_upload_size' => 1048576,
    'grant_list' => 10, 'grant_view' => 10, 'grant_write' => 10, 'grant_reply' => 10, 'grant_comment' => 10,
    'grant_delete' => 1, 'grant_notice' => 1, 'grant_view_secret' => 1, 'grant_html' => 1, 'table_width' => 95]);
check($a->status === 303, '게시판 만들기');
$bno = (int) (preg_match('/no=(\d+)/', $a->location(), $m) ? $m[1] : 0);

$g = new Client($base);
$post = function (array $d, array $f = []) use ($g, $P, $bid) {
    $g->get($P . "write&id=$bid&mode=write");
    $g->post($P . "write&id=$bid&mode=write", $d + ['_csrf' => $g->csrf(), 'name' => '손<b>님', 'password' => 'latpw1'], $f);
    return $g->status === 303 ? postno($g->location()) : 0;
};
$n1 = $post(['subject' => '첫 글 <script>x</script>', 'memo' => "본문 <img src=x onerror=alert(1)>\n둘째 줄"]);
$n2 = $post(['subject' => '비밀 글', 'memo' => 'SECRET', 'is_secret' => 1]);
$n3 = $post(['subject' => '사진 글', 'memo' => '사진'], ['file1' => ['p.png', $png, 'image/png']]);
check($n1 && $n2 && $n3, '글 3개 등록');

echo "[2] default_bbs / nzeo\n";
$g->get("/latest.php?skin=default/default_bbs&id=$bid&num=5&title=" . rawurlencode('<b>제목</b>'));
check($g->status === 200 && str_contains($g->body, '사진 글') && str_contains($g->body, '첫 글 &lt;script&gt;'), '목록 출력, 제목 이스케이프');
check(!str_contains($g->body, '비밀 글'), '비밀글 제외');
check(str_contains($g->body, '손&lt;b&gt;님'), '이름 이스케이프');
check(str_contains($g->body, '&lt;b&gt;제목&lt;/b&gt;'), '주소로 넣은 제목 이스케이프');
check(str_contains($g->body, "act=view&amp;id=$bid&amp;no=$n3"), '글 링크');
check(!str_contains($g->body, '[loop]') && !str_contains($g->body, '[subject]'), '약속어 모두 치환');
preg_match('#src="?([^" >]*skin\.php/_latest/default/default_bbs/images/)#', $g->body, $m);
check(isset($m[1]), '[dir] 이미지 경로');
if (isset($m[1])) {
    $g->get(preg_replace('#^https?://[^/]+#', '', $m[1]) . 'bul.gif');
    check($g->status === 200 && $g->header('content-type') === 'image/gif', 'latest 스킨 이미지 제공');
}
$g->get('/skin.php/_latest/default/default_bbs/main.html');
check($g->status === 404, 'main.html 은 직접 제공하지 않음');
$g->get('/skin.php/_latest/../../app/config.php');
check($g->status === 404, '경로 탈출 차단');
$g->get("/latest.php?skin=nzeo/sky_bbs&id=$bid&num=5");
check($g->status === 200 && str_contains($g->body, '사진 글') && mb_check_encoding($g->body, 'UTF-8'), 'nzeo 스킨 (EUC-KR → UTF-8)');
$g->get("/latest.php?skin=../skin/nzeo_ver4_bbs&id=$bid");
check(str_contains($g->body, 'latest skin not found'), '잘못된 스킨 이름 거부');

echo "[3] notice / gallery / survey\n";
$g->get("/latest.php?skin=default/default_notice&id=$bid&num=5");
check(str_contains($g->body, '사진 글') && str_contains($g->body, 'f=1&amp;inline=1') && str_contains($g->body, '첫 글'), '공지형: 첫 글 본문과 이미지, 나머지 목록');
$g->get("/latest.php?skin=default/default_notice&id=$bid&num=1");
$g->get("/latest.php?skin=default/default_gallery&type=gallery&id=$bid&num=5&x=50&y=40");
check(str_contains($g->body, "no=$n3&amp;f=1&amp;inline=1") && str_contains($g->body, 'width=50 height=40'), '사진형: 첨부 이미지');
check(str_contains($g->body, 't.gif'), '사진형: 이미지 없는 글은 빈 그림');
$g->get($P . "write&id=$bid&mode=reply&no=$n3");
$g->post($P . "write&id=$bid&mode=reply&no=$n3", ['_csrf' => $g->csrf(), 'name' => '손님', 'password' => 'latpw1', 'subject' => '항목 <i>A</i>', 'memo' => 'A']);
check($g->status === 303, '설문 항목(답글) 등록');
$g->get("/latest.php?skin=default/default_survey&type=survey&id=$bid");
check(str_contains($g->body, '항목 &lt;i&gt;A&lt;/i&gt;') && str_contains($g->body, 'act=poll_vote') && str_contains($g->body, '_csrf='), '설문형: 항목과 투표 링크');

echo "[4] 권한\n";
$a->get($P . "admin_board&no=$bno");
$a->post($P . "admin_board&no=$bno", ['_csrf' => $a->csrf(), 'no' => $bno, 'title' => '최근', 'skinname' => 'default', 'group_no' => 1,
    'memo_num' => 15, 'page_num' => 8, 'use_pds' => 1, 'max_upload_size' => 1048576, 'grant_list' => 2, 'grant_view' => 2,
    'grant_write' => 10, 'grant_reply' => 10, 'grant_comment' => 10, 'grant_delete' => 1, 'grant_notice' => 1,
    'grant_view_secret' => 1, 'grant_html' => 1, 'table_width' => 95]);
$g->get("/latest.php?skin=default/default_bbs&id=$bid");
check(!str_contains($g->body, '사진 글'), '목록 권한 없으면 출력 안 함');

$a->get($P . "admin_board&no=$bno");
$a->post($P . 'admin_board_delete', ['_csrf' => $a->csrf(), 'no' => $bno, 'confirm_name' => $bid]);
check($a->status === 303, '게시판 삭제');

echo "\n결과: 통과 $pass, 실패 $fail\n";
exit($fail ? 1 : 0);
