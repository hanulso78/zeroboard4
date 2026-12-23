<?php
declare(strict_types=1);

/*
 * 갤러리 스킨(classic_gallery, default_gallery, modern_dark_gallery)과 썸네일/EXIF 테스트
 *
 *   php tests/gallery_test.php http://127.0.0.1:8088 admin '<관리자 비밀번호>' [스킨 이름]
 *
 * 테스트용 게시판을 만들고 마지막에 지웁니다. 테스트 DB 에서만 실행하세요.
 * (연속 글쓰기 제한 때문에 app/config.php 에 'post_interval' => 0 을 두고 실행)
 * GD 가 없으면 썸네일 대신 원본을 보내므로 그 경우도 통과로 봅니다.
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8088', '/');
$adminId = $argv[2] ?? 'admin';
$adminPw = $argv[3] ?? '';
$skin = $argv[4] ?? 'classic_gallery';   // 다른 갤러리 스킨은 네 번째 인자로

require __DIR__ . '/client.php';

$P = '/index.php?act=';
$bid = 'gal' . date('His') . random_int(10, 99);
$jpg = (string) file_get_contents(__DIR__ . '/fixtures/exif.jpg');
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

echo "[1] 갤러리 게시판\n";
$a = new Client($base);
$a->get($P . 'login');
$a->post($P . 'login', ['_csrf' => $a->csrf(), 'user_id' => $adminId, 'password' => $adminPw]);
check($a->status === 303, '관리자 로그인');
$a->get($P . 'admin_board&group_no=1');
check(str_contains($a->body, $skin), "스킨 목록에 $skin");
$a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => $bid, 'title' => '사진첩', 'skinname' => $skin, 'group_no' => 1,
    'memo_num' => 12, 'page_num' => 8, 'use_comment' => 1, 'use_pds' => 1, 'use_secret' => 1, 'use_html' => 1, 'max_upload_size' => 1048576,
    'max_files' => 3, 'grant_list' => 10, 'grant_view' => 10, 'grant_write' => 10, 'grant_reply' => 10, 'grant_comment' => 10,
    'grant_delete' => 1, 'grant_notice' => 1, 'grant_view_secret' => 1, 'grant_html' => 1, 'table_width' => 95]);
check($a->status === 303, '게시판 만들기');
$bno = (int) (preg_match('/no=(\d+)/', $a->location(), $m) ? $m[1] : 0);

$g = new Client($base);
$g->get($P . "list&id=$bid");
check($g->status === 200 && str_contains($g->body, '아직 사진이 없습니다') && str_contains($g->body, 'tg-grid'), '빈 갤러리');
$g->get($P . "write&id=$bid&mode=write");
check(str_contains($g->body, '사진 #3') && !str_contains($g->body, 'name=file4'), '글쓰기 폼 사진 칸 3개');
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => '찍는이', 'password' => 'galpw1', 'subject' => '봄 사진', 'memo' => '설명'], [
    'file1' => ['봄&여름.jpg', $jpg, 'image/jpeg'], 'file2' => ['dot.png', $png, 'image/png'], 'file3' => ['note.txt', 'NOTE', 'text/plain'],
]);
check($g->status === 303, '사진 2장 + 문서 1개 등록', (string) $g->status);
$no = postno($g->location());

echo "[2] 목록 / 보기\n";
$g->get($P . "list&id=$bid");
check(str_contains($g->body, "act=thumb&amp;id=$bid&amp;no=$no&amp;f=1&amp;w=240"), '목록 썸네일 주소');
check(str_contains($g->body, 'class="tg-count">2<'), '사진 수 표시');
$g->get($P . "view&id=$bid&no=$no");
check(str_contains($g->body, 'id="tg-main"') && str_contains($g->body, 'w=1024'), '큰 사진');
check(substr_count($g->body, 'class="tg-thumb') === 2, '사진 넘겨 보기 2장');
check(str_contains($g->body, '봄&amp;여름.jpg'), '파일 이름 이스케이프');
check(str_contains($g->body, 'X&lt;b&gt;100') && !str_contains($g->body, 'X<b>100'), 'EXIF 값 이스케이프');
check(str_contains($g->body, '2024-05-01 10:20') && str_contains($g->body, 'f/2.8') && str_contains($g->body, '1/250초')
    && str_contains($g->body, '>ISO</b> 200') && str_contains($g->body, '35mm') && str_contains($g->body, '640 × 480'), 'EXIF 정보');
check(!str_contains($g->body, 'GPS'), '위치 정보는 표시 안 함');
check(str_contains($g->body, 'note.txt') && str_contains($g->body, '첨부 #3'), '사진 아닌 첨부는 목록으로');

echo "[3] 썸네일\n";
$g->get($P . "thumb&id=$bid&no=$no&f=1&w=240");
$ct = $g->header('content-type');
check($g->status === 200 && in_array($ct, ['image/jpeg'], true), '썸네일 응답', $ct);
$info = @getimagesizefromstring($g->body);
check($info && ($info[0] === 240 || $info[0] === 640), '썸네일 크기 240 (GD 없으면 원본 640)', $info ? (string) $info[0] : '-');
$g->get($P . "thumb&id=$bid&no=$no&f=1&w=5000");
$info = @getimagesizefromstring($g->body);
check($g->status === 200 && $info && $info[0] <= 640, '정해진 크기 외에는 240 으로');
$g->get($P . "thumb&id=$bid&no=$no&f=3");
check($g->status === 404, '사진이 아닌 파일은 썸네일 없음');
$g->get($P . "thumb&id=$bid&no=$no&f=2&w=240");
check($g->status === 200 && $g->body === $png, '작은 사진은 원본 그대로');
check(str_contains($g->header('content-security-policy'), 'sandbox'), '썸네일 응답에 sandbox CSP');

echo "[4] 비밀글 사진\n";
$g->get($P . "write&id=$bid&mode=write");
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => '찍는이', 'password' => 'galpw2', 'subject' => '비밀 사진', 'memo' => 'x', 'is_secret' => 1],
    ['file1' => ['s.jpg', $jpg, 'image/jpeg']]);
$sno = postno($g->location());
$h = new Client($base);
$h->get($P . "thumb&id=$bid&no=$sno&f=1");
check($h->status === 403, '다른 사람은 비밀글 썸네일 못 봄');
$h->get($P . "list&id=$bid");
check(!str_contains($h->body, "no=$sno&amp;f=1&amp;w=240") && str_contains($h->body, '비밀글'), '목록에 비밀글 썸네일 없음');

echo "[5] 정리\n";
$a->get($P . "admin_board&no=$bno");
$a->post($P . 'admin_board_delete', ['_csrf' => $a->csrf(), 'no' => $bno, 'confirm_name' => $bid]);
check($a->status === 303, '게시판 삭제');

echo "\n결과: 통과 $pass, 실패 $fail\n";
exit($fail ? 1 : 0);
