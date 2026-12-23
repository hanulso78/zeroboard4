<?php
declare(strict_types=1);

/*
 * 첨부 파일 개수 설정 테스트 (게시판 설정의 "첨부 파일 개수")
 *
 *   php tests/files_test.php http://127.0.0.1:8088 admin '<관리자 비밀번호>'
 *
 * 테스트용 게시판을 만들고 마지막에 지웁니다. 테스트 DB 에서만 실행하세요.
 * (연속 글쓰기 제한 때문에 app/config.php 에 'post_interval' => 0 을 두고 실행)
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8088', '/');
$adminId = $argv[2] ?? 'admin';
$adminPw = $argv[3] ?? '';

require __DIR__ . '/client.php';

$P = '/index.php?act=';
$bid = 'fil' . date('His') . random_int(10, 99);
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$txt = fn(string $n, string $body) => [$n, $body, 'text/plain'];

echo "[1] 게시판 만들기 (첨부 4개)\n";
$a = new Client($base);
$a->get($P . 'login');
$a->post($P . 'login', ['_csrf' => $a->csrf(), 'user_id' => $adminId, 'password' => $adminPw]);
check($a->status === 303, '관리자 로그인');
$a->get($P . 'admin_board&group_no=1');
check(str_contains($a->body, 'name="max_files"'), '설정 화면에 첨부 파일 개수 칸');
$common = ['group_no' => 1, 'title' => '첨부', 'memo_num' => 15, 'page_num' => 8, 'use_comment' => 1, 'use_pds' => 1, 'use_html' => 1,
    'max_upload_size' => 1048576, 'grant_list' => 10, 'grant_view' => 10, 'grant_write' => 10, 'grant_reply' => 10,
    'grant_comment' => 10, 'grant_delete' => 1, 'grant_notice' => 1, 'grant_view_secret' => 1, 'grant_html' => 1, 'table_width' => 95];
$a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => $bid, 'skinname' => 'default', 'max_files' => 4] + $common);
check($a->status === 303, '게시판 만들기');
$bno = (int) (preg_match('/no=(\d+)/', $a->location(), $m) ? $m[1] : 0);
$a->get($P . "admin_board&no=$bno");
check(str_contains($a->body, 'name="max_files" min="1" max="20" value="4"'), '저장된 첨부 개수 4');

echo "[2] 기본 화면: 4개 올리기 / 보기 / 받기\n";
$g = new Client($base);
$g->get($P . "write&id=$bid&mode=write");
check(str_contains($g->body, 'name="file4"') && !str_contains($g->body, 'name="file5"'), '글쓰기 폼에 파일 칸 4개');
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => '손님', 'password' => 'filepw1', 'subject' => '첨부 넷', 'memo' => '본문'], [
    'file1' => $txt('one.txt', 'ONE'), 'file2' => $txt('two.txt', 'TWO'), 'file3' => ['three.png', $png, 'image/png'], 'file4' => $txt('four.txt', 'FOUR'),
]);
check($g->status === 303, '파일 4개 글 등록', (string) $g->status);
$no = postno($g->location());
$g->get($P . "view&id=$bid&no=$no");
check(str_contains($g->body, 'one.txt') && str_contains($g->body, 'two.txt') && str_contains($g->body, 'three.png') && str_contains($g->body, 'four.txt'), '보기에 파일 4개');
check(str_contains($g->body, 'f=3&amp;inline=1'), '3번째 이미지 본문에 표시');
$g->get($P . "download&id=$bid&no=$no&f=4");
check($g->status === 200 && $g->body === 'FOUR', '4번째 파일 받기');
$g->get($P . "download&id=$bid&no=$no&f=3&inline=1");
check($g->status === 200 && $g->body === $png, '3번째 이미지 inline');
$g->get($P . "download&id=$bid&no=$no&f=5");
check($g->status === 404, '없는 5번째 파일 404');
$g->get($P . "view&id=$bid&no=$no");
check(str_contains($g->body, '다운로드 1회'), '3번 이후 받은 수 증가');

echo "[3] 3번째만 있는 글은 목록에 첨부 표시\n";
$g->get($P . "write&id=$bid&mode=write");
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => '손님', 'password' => 'filepw2', 'subject' => '셋째만', 'memo' => '본문2'],
    ['file3' => $txt('only3.txt', 'ONLY3')]);
check($g->status === 303, '3번째만 첨부한 글 등록');
$no2 = postno($g->location());
$g->get($P . "list&id=$bid");
check((bool) preg_match('/셋째만<\/a>.{0,300}첨부파일/su', $g->body), '목록 첨부 아이콘');

echo "[4] 같은 이름, 수정, 삭제\n";
$g->get($P . "write&id=$bid&mode=write");
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => '손님', 'password' => 'filepw3', 'subject' => '중복', 'memo' => '본문3'],
    ['file1' => $txt('dup.txt', 'A'), 'file4' => $txt('dup.txt', 'B')]);
check($g->status === 400, '같은 이름 파일 거부');
$g->get($P . "write&id=$bid&mode=modify&no=$no");
check(str_contains($g->body, '현재: three.png') && str_contains($g->body, 'name="del_file3"'), '수정 폼에 3번째 현재 파일');
$g->post($P . "write&id=$bid&mode=modify&no=$no", ['_csrf' => $g->csrf(), 'password' => 'filepw1', 'name' => '손님', 'subject' => '첨부 넷', 'memo' => '본문',
    'del_file3' => 1], ['file4' => $txt('four2.txt', 'FOUR2')]);
check($g->status === 303, '3번 삭제 + 4번 바꾸기');
$g->get($P . "view&id=$bid&no=$no");
check(!str_contains($g->body, 'three.png') && str_contains($g->body, 'four2.txt') && !str_contains($g->body, 'four.txt<'), '수정 결과 반영');
$g->get($P . "download&id=$bid&no=$no&f=3");
check($g->status === 404, '지운 3번째 파일 404');
$g->get($P . "download&id=$bid&no=$no&f=4");
check($g->body === 'FOUR2', '바꾼 4번째 파일');

echo "[5] 개수 범위, tcltk_classic 스킨\n";
$a->get($P . "admin_board&no=$bno");
$a->post($P . "admin_board&no=$bno", ['_csrf' => $a->csrf(), 'no' => $bno, 'skinname' => 'tcltk_classic', 'max_files' => 99] + $common);
$a->get($P . "admin_board&no=$bno");
check(str_contains($a->body, 'name="max_files" min="1" max="20" value="20"'), '첨부 개수 최대 20');
$a->post($P . "admin_board&no=$bno", ['_csrf' => $a->csrf(), 'no' => $bno, 'skinname' => 'tcltk_classic', 'max_files' => 4] + $common);
$g->get($P . "write&id=$bid&mode=write");
check(str_contains($g->body, 'name=file4') && !str_contains($g->body, 'name=file5'), '스킨 글쓰기 폼에 파일 칸 4개');
$g->get($P . "view&id=$bid&no=$no");
check(str_contains($g->body, '첨부 #4') && str_contains($g->body, 'four2.txt'), '스킨 보기에 4번째 파일');
$g->get($P . "view&id=$bid&no=$no2");
check(str_contains($g->body, '첨부 #3') && str_contains($g->body, 'only3.txt'), '스킨 보기에 3번째만 있는 글');

echo "[6] 글 삭제, 게시판 삭제\n";
$g->get($P . "delete&id=$bid&no=$no2");
$g->post($P . "delete&id=$bid&no=$no2", ['_csrf' => $g->csrf(), 'password' => 'filepw2']);
check($g->status === 303, '글 삭제');
$g->get($P . "download&id=$bid&no=$no2&f=3");
check($g->status === 404, '지운 글의 3번째 파일 404');
$a->get($P . "admin_board&no=$bno");
$a->post($P . 'admin_board_delete', ['_csrf' => $a->csrf(), 'no' => $bno, 'confirm_name' => $bid]);
check($a->status === 303, '게시판 삭제');

echo "\n결과: 통과 $pass, 실패 $fail\n";
exit($fail ? 1 : 0);
