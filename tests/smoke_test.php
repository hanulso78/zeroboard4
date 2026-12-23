<?php
declare(strict_types=1);

/*
 * 기능 + 보안 스모크 테스트 (HTTP 로 실제 동작 확인)
 *
 *   php tests/smoke_test.php http://127.0.0.1:8088 admin '<관리자 비밀번호>' [phase]
 *
 * phase: all(기본) | interval (연속 글쓰기 제한 확인) | throttle (로그인 실패 제한 확인)
 * 테스트용 게시판/회원을 만들고 지우지 않으므로 테스트 DB 에서만 실행하세요.
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8088', '/');
$adminId = $argv[2] ?? 'admin';
$adminPw = $argv[3] ?? '';
$phase = $argv[4] ?? 'all';

final class Client
{
    public array $cookies = [];
    public int $status = 0;
    public array $headers = [];
    public string $body = '';

    public function __construct(private string $base) {}

    public function req(string $method, string $path, array $data = [], array $files = []): self
    {
        $basePath = (string) parse_url($this->base, PHP_URL_PATH);
        $origin = preg_replace('#^(https?://[^/]+).*$#', '$1', $this->base);
        if (str_starts_with($path, 'http')) {
            $url = $path;
        } elseif ($basePath !== '' && str_starts_with($path, rtrim($basePath, '/') . '/')) {
            $url = $origin . $path;   // 서버가 준 절대 경로 (Location 등)
        } else {
            $url = $this->base . $path;
        }
        $hdr = [];
        if ($this->cookies) {
            $hdr[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies));
        }
        $content = null;
        if ($method === 'POST') {
            if ($files) {
                $bnd = '----zbtest' . bin2hex(random_bytes(8));
                $content = '';
                foreach ($this->flatten($data) as [$k, $v]) {
                    $content .= "--$bnd\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
                }
                foreach ($files as $k => [$fname, $fdata, $ftype]) {
                    $content .= "--$bnd\r\nContent-Disposition: form-data; name=\"$k\"; filename=\"$fname\"\r\nContent-Type: $ftype\r\n\r\n$fdata\r\n";
                }
                $content .= "--$bnd--\r\n";
                $hdr[] = "Content-Type: multipart/form-data; boundary=$bnd";
            } else {
                $content = http_build_query($data);
                $hdr[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        }
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $hdr), 'content' => $content,
            'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 20,
        ]]);
        $this->body = (string) @file_get_contents($url, false, $ctx);
        $this->headers = [];
        $this->status = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) {
                $this->status = (int) $m[1];
                $this->headers = [];
                continue;
            }
            [$k, $v] = array_map('trim', explode(':', $h, 2)) + [1 => ''];
            $this->headers[strtolower($k)][] = $v;
            if (strtolower($k) === 'set-cookie' && preg_match('/^([^=]+)=([^;]*)/', $v, $m)) {
                if ($m[2] === '' || $m[2] === 'deleted' || stripos($v, 'expires=Thu, 01') !== false) {
                    unset($this->cookies[$m[1]]);
                } else {
                    $this->cookies[$m[1]] = $m[2];
                }
            }
        }
        return $this;
    }

    private function flatten(array $d, string $prefix = ''): array
    {
        $out = [];
        foreach ($d as $k => $v) {
            $key = $prefix === '' ? (string) $k : $prefix . '[' . $k . ']';
            if (is_array($v)) {
                foreach ($v as $vv) {
                    $out[] = [$key . '[]', $vv];
                }
            } else {
                $out[] = [$key, (string) $v];
            }
        }
        return $out;
    }

    public function get(string $p): self { return $this->req('GET', $p); }
    public function post(string $p, array $d = [], array $f = []): self { return $this->req('POST', $p, $d, $f); }
    public function header(string $k): string { return $this->headers[strtolower($k)][0] ?? ''; }
    public function location(): string { return html_entity_decode($this->header('location')); }

    public function csrf(): string
    {
        if (!preg_match('/name="_csrf" value="([0-9a-f]{64})"/', $this->body, $m)) {
            throw new RuntimeException("CSRF 토큰 없음 (status {$this->status})\n" . substr($this->body, 0, 500));
        }
        return $m[1];
    }
}

$pass = 0;
$fail = 0;
function check(bool $ok, string $what, string $extra = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "  ok   $what\n";
    } else {
        $fail++;
        echo "  FAIL $what" . ($extra !== '' ? "  -- $extra" : '') . "\n";
    }
}
function postno(string $loc): int
{
    return preg_match('/[?&]no=(\d+)/', $loc, $m) ? (int) $m[1] : 0;
}

$P = '/index.php?act=';
$tag = date('His') . random_int(100, 999);

if ($phase === 'interval') {
    $g = new Client($base);
    $g->get($P . 'write&id=free');
    $t = $g->csrf();
    $g->post($P . 'write&id=free&mode=write', ['_csrf' => $t, 'name' => 'a', 'password' => 'pw1234', 'subject' => "int1 $tag", 'memo' => "x1 $tag"]);
    check($g->status === 303, '첫 글 등록');
    $g->post($P . 'write&id=free&mode=write', ['_csrf' => $t, 'name' => 'a', 'password' => 'pw1234', 'subject' => "int2 $tag", 'memo' => "x2 $tag"]);
    check($g->status === 429, '30초 안에 두 번째 글은 거부(429)', (string) $g->status);
    goto done;
}
if ($phase === 'throttle') {
    $g = new Client($base);
    for ($i = 0; $i < 12; $i++) {
        $g->get($P . 'login');
        $g->post($P . 'login', ['_csrf' => $g->csrf(), 'user_id' => 'nobody', 'password' => 'wrong' . $i]);
        if ($g->status === 429) break;
    }
    check($g->status === 429, '로그인 연속 실패 시 429 로 차단', "{$i}회째 status {$g->status}");
    goto done;
}

echo "[1] 기본 페이지와 보안 헤더\n";
$g = new Client($base);
$g->get('/');
check($g->status === 200, '첫 화면 200', (string) $g->status);
check(str_contains($g->header('content-security-policy'), "script-src 'self'"), 'CSP 헤더');
check($g->header('x-content-type-options') === 'nosniff', 'nosniff 헤더');
check($g->header('x-frame-options') === 'SAMEORIGIN', 'X-Frame-Options');
$sc = implode(' | ', $g->headers['set-cookie'] ?? []);
check(stripos($sc, 'httponly') !== false && stripos($sc, 'samesite=lax') !== false, '세션 쿠키 HttpOnly, SameSite', $sc);
check(str_contains($g->body, 'Zeroboard') && str_contains($g->body, 'Copyright'), '저작권 표시 유지');
$g->get($P . 'list&id=free');
check($g->status === 200 && str_contains($g->body, '자유게시판'), '목록 200');

echo "[2] SQL 인젝션 / 잘못된 입력\n";
$g->get($P . "list&id=free'%20OR%201=1--");
check($g->status === 404, "게시판 id 인젝션 → 404", (string) $g->status);
$g->get($P . 'list&id=free&select_arrange=' . rawurlencode('hit;DROP TABLE x') . '&desc=' . rawurlencode('desc;--'));
check($g->status === 200, '정렬 인젝션은 무시', (string) $g->status);
$g->get($P . 'list&id=free&keyword=' . rawurlencode("%' UNION SELECT 1,2,3-- "));
check($g->status === 200, '검색어 인젝션 처리', (string) $g->status);
$g->get($P . 'view&id=free&no=' . rawurlencode('1 OR 1=1'));
check($g->status === 404, '글 번호 인젝션 → 404', (string) $g->status);
$g->get($P . 'nosuchact');
check($g->status === 404, '없는 액션 404');
$g->get('/../app/config.php');
check($g->status !== 200 || !str_contains($g->body, '"dsn"') && !str_contains($g->body, "'dsn'"), '설정 파일 노출 안 됨');

echo "[3] 비회원 글쓰기 + CSRF + XSS\n";
$g->get($P . 'write&id=free&mode=write');
check($g->status === 200, '글쓰기 폼');
$tok = $g->csrf();
$xssSubj = "<script>alert('x')</script> 제목 $tag";
$g->post($P . 'write&id=free&mode=write', ['name' => '손님', 'password' => 'guestpw1', 'subject' => 'nocsrf', 'memo' => 'x']);
check($g->status === 400, 'CSRF 토큰 없으면 거부', (string) $g->status);
$g->post($P . 'write&id=free&mode=write', ['_csrf' => $tok, 'name' => '<b>손님</b>', 'password' => 'guestpw1',
    'subject' => $xssSubj, 'memo' => "본문 <img src=x onerror=alert(1)>\n둘째 줄 http://example.com/a?b=1&c=2", 'use_html' => '0']);
check($g->status === 303, '글 등록 → 303', (string) $g->status . ' ' . substr(strip_tags($g->body), 0, 200));
$no1 = postno($g->location());
$g->get($g->location());
check($g->status === 200, '글 보기 200');
check(!str_contains($g->body, "<script>alert('x')") && str_contains($g->body, '&lt;script&gt;'), '제목 XSS 이스케이프');
check(!str_contains($g->body, '<img src=x onerror') && str_contains($g->body, '&lt;img src=x onerror'), '텍스트 본문 이스케이프');
check(str_contains($g->body, '<a href="http://example.com/a?b=1&amp;c=2"'), '자동 링크');
check(str_contains($g->body, '&lt;b&gt;손님&lt;/b&gt;'), '이름 이스케이프');

// HTML 모드 (비회원, 게시판 use_html=1 → 일부 태그만 허용)
$g->get($P . 'write&id=free&mode=write');
$g->post($P . 'write&id=free&mode=write', ['_csrf' => $g->csrf(), 'name' => '손님2', 'password' => 'guestpw2',
    'subject' => "html $tag", 'use_html' => '2',
    'memo' => '<b>굵게</b><img src="javascript:alert(1)"><img src="http://example.com/a.png" onerror="alert(1)">'
        . '<a href="javascript:alert(1)">js</a><a href=" jav&#x09;ascript:alert(2)">js2</a><iframe src="//evil"></iframe>'
        . '<table><tr><td>표</td></tr></table><div style="background:url(x)">스타일</div><svg onload=alert(1)>']);
check($g->status === 303, 'HTML 글 등록', (string) $g->status);
$noHtml = postno($g->location());
$g->get($g->location());
$content = preg_match('#<div class="content">(.*?)</div>\s*<div class="post-actions">#s', $g->body, $mm) ? $mm[1] : '';
check(str_contains($content, '<b>굵게</b>'), '허용 태그 유지');
check(!preg_match('/onerror|javascript:|<iframe|<svg|onload|style=/i', $content), '위험 속성/태그 제거', $content);
check(!str_contains($content, '<table'), '부분 허용 목록 밖 태그(table) 제거');

echo "[4] 답글 순서\n";
$g->get($P . "write&id=free&mode=reply&no=$no1");
check($g->status === 200, '답글 폼');
$g->post($P . "write&id=free&mode=reply&no=$no1", ['_csrf' => $g->csrf(), 'name' => '답글러', 'password' => 'replypw1',
    'subject' => "[re] 답글 $tag", 'memo' => "답글 내용 $tag"]);
check($g->status === 303, '답글 등록');
$noRe = postno($g->location());
$g->get($P . 'list&id=free');
$pRoot = strpos($g->body, "&amp;no=$no1\"");
$pRe = strpos($g->body, "&amp;no=$noRe\"");
$pHtml = strpos($g->body, "&amp;no=$noHtml\"");
check($pHtml !== false && $pRoot !== false && $pRe !== false && $pHtml < $pRoot && $pRoot < $pRe, '목록: 새 글 > 원글 > 답글 순서',
    "html#$noHtml@" . var_export($pHtml, true) . " root#$no1@" . var_export($pRoot, true) . " re#$noRe@" . var_export($pRe, true));

echo "[5] 코멘트\n";
$g->get($P . "view&id=free&no=$no1");
$g->post($P . "comment&id=free&no=$no1", ['_csrf' => $g->csrf(), 'name' => '댓글', 'password' => 'cpw12345', 'memo' => "코멘트 <script>x</script> $tag"]);
check($g->status === 303, '코멘트 등록');
$g->get($P . "view&id=free&no=$no1");
check(str_contains($g->body, '코멘트 &lt;script&gt;x&lt;/script&gt;'), '코멘트 이스케이프');
preg_match('/c_no=(\d+)/', html_entity_decode($g->body), $cm);
$cno = (int) ($cm[1] ?? 0);
check($cno > 0, '코멘트 삭제 링크');
$g->get($P . "comment_delete&id=free&no=$no1&c_no=$cno");
$g->post($P . "comment_delete&id=free&no=$no1&c_no=$cno", ['_csrf' => $g->csrf(), 'password' => 'wrong']);
check($g->status === 403, '틀린 비밀번호로 코멘트 삭제 거부', (string) $g->status);
$g->get($P . "comment_delete&id=free&no=$noRe&c_no=$cno");
check($g->status === 404, '다른 글 번호로 코멘트 삭제 시도 → 404', (string) $g->status);
$g->get($P . "comment_delete&id=free&no=$no1&c_no=$cno");
$g->post($P . "comment_delete&id=free&no=$no1&c_no=$cno", ['_csrf' => $g->csrf(), 'password' => 'cpw12345']);
check($g->status === 303, '맞는 비밀번호로 코멘트 삭제');

echo "[6] 비밀글\n";
$g->get($P . 'write&id=free&mode=write');
$g->post($P . 'write&id=free&mode=write', ['_csrf' => $g->csrf(), 'name' => '비밀', 'password' => 'secretpw1',
    'subject' => "비밀글 $tag", 'memo' => "숨은 내용 $tag", 'is_secret' => '1']);
$noSec = postno($g->location());
$g->get($P . "view&id=free&no=$noSec");
check(str_contains($g->body, "숨은 내용 $tag"), '작성자 세션은 비밀글 열람');
$o = new Client($base);
$o->get($P . "view&id=free&no=$noSec");
check(!str_contains($o->body, "숨은 내용 $tag") && str_contains($o->body, '비밀글'), '다른 사람은 비밀번호 요구');
$o->get($P . "download&id=free&no=$noSec&f=1");
check($o->status === 404 || $o->status === 403, '비밀글 첨부 직접 접근 불가');
// 비밀글에 답글을 달아 비밀번호를 만들어 우회하는 공격
$o->get($P . "write&id=free&mode=reply&no=$noSec");
check($o->status === 403, '읽을 수 없는 비밀글에 답글 불가', (string) $o->status);
$o->get($P . "view&id=free&no=$noSec");
$o->post($P . "secret&id=free&no=$noSec", ['_csrf' => $o->csrf(), 'password' => 'wrong']);
check($o->status === 403, '틀린 비밀번호 거부');
$o->get($P . "view&id=free&no=$noSec");
$o->post($P . "secret&id=free&no=$noSec", ['_csrf' => $o->csrf(), 'password' => 'secretpw1']);
$o->get($P . "view&id=free&no=$noSec");
check(str_contains($o->body, "숨은 내용 $tag"), '맞는 비밀번호로 열람');

echo "[7] 수정/삭제 권한\n";
$o2 = new Client($base);
$o2->get($P . "write&id=free&mode=modify&no=$no1");
$o2->post($P . "write&id=free&mode=modify&no=$no1", ['_csrf' => $o2->csrf(), 'password' => 'wrong', 'name' => 'x', 'subject' => 'hacked', 'memo' => 'hacked']);
check($o2->status === 403, '틀린 비밀번호로 수정 거부', (string) $o2->status);
$o2->get($P . "write&id=free&mode=modify&no=$no1");
$o2->post($P . "write&id=free&mode=modify&no=$no1", ['_csrf' => $o2->csrf(), 'password' => 'guestpw1', 'name' => '손님', 'subject' => "수정됨 $tag", 'memo' => '수정 본문']);
check($o2->status === 303, '맞는 비밀번호로 수정');
$o2->get($P . "delete&id=free&no=$no1");
check($o2->status === 400, '답글 있는 글은 삭제 불가 (확인 화면부터 거부)', (string) $o2->status);
$o2->get($P . "view&id=free&no=$no1");
$o2->post($P . "delete&id=free&no=$no1", ['_csrf' => $o2->csrf(), 'password' => 'guestpw1']);
check($o2->status === 400, '답글 있는 글은 POST 로도 삭제 불가', (string) $o2->status);
$o2->get($P . "delete&id=free&no=$noRe");
$o2->post($P . "delete&id=free&no=$noRe", ['_csrf' => $o2->csrf(), 'password' => 'nope']);
check($o2->status === 403, '틀린 비밀번호로 삭제 거부');
$o2->get($P . "delete&id=free&no=$noRe");
$o2->post($P . "delete&id=free&no=$noRe", ['_csrf' => $o2->csrf(), 'password' => 'replypw1']);
check($o2->status === 303, '답글 삭제');
$o2->get($P . "delete&id=free&no=$no1");
check($o2->status === 200, '답글이 지워진 원글은 삭제 가능');

echo "[8] 로그인 / 오픈 리다이렉트 / 세션 고정\n";
$a = new Client($base);
$a->get($P . 'login&s_url=' . rawurlencode('https://evil.example/'));
$before = $a->cookies['ZB4SESS'] ?? '';
$a->post($P . 'login', ['_csrf' => $a->csrf(), 'user_id' => $adminId, 'password' => 'wrong-pass', 's_url' => 'https://evil.example/']);
check($a->status === 200 && str_contains($a->body, '올바르지 않습니다'), '잘못된 비밀번호');
$a->post($P . 'login', ['_csrf' => $a->csrf(), 'user_id' => $adminId, 'password' => $adminPw, 's_url' => '//evil.example/']);
check($a->status === 303, '관리자 로그인', (string) $a->status);
check(!str_contains($a->location(), 'evil.example'), '외부 주소로 리다이렉트 안 함', $a->location());
check(($a->cookies['ZB4SESS'] ?? '') !== $before, '로그인 시 세션 ID 재발급');
$a->get($P . 'admin');
check($a->status === 200 && str_contains($a->body, '최고 관리자'), '관리자 페이지');
$g->get($P . 'admin');
check($g->status === 303 || $g->status === 403, '비회원은 관리자 페이지 불가', (string) $g->status);

echo "[9] 관리자: 게시판 만들기 + 자료실 + 첨부 보안\n";
$bid = 'pds' . $tag;
$a->get($P . 'admin_board&group_no=1');
$a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => $bid, 'group_no' => '1', 'title' => '자료실 테스트',
    'memo_num' => '10', 'page_num' => '5', 'use_pds' => '1', 'max_upload_size' => '100000', 'use_comment' => '1',
    'use_html' => '1', 'use_category' => '1', 'use_secret' => '1', 'use_showreply' => '1',
    'grant_list' => '10', 'grant_view' => '10', 'grant_write' => '10', 'grant_reply' => '10', 'grant_comment' => '10',
    'grant_delete' => '1', 'grant_notice' => '1', 'grant_view_secret' => '1', 'grant_html' => '2']);
check($a->status === 303, '게시판 생성', (string) $a->status . ' ' . substr(strip_tags($a->body), 0, 300));
$a->get($P . "admin_board&group_no=1");
$a->post($P . 'admin_board', ['_csrf' => $a->csrf(), 'name' => "bad'; DROP TABLE x;--", 'group_no' => '1']);
check($a->status === 400, '잘못된 게시판 이름 거부');

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$g->get($P . "write&id=$bid&mode=write");
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => 'up', 'password' => 'uppw1234', 'subject' => 'php 업로드', 'memo' => 'x'],
    ['file1' => ['shell.php', '<?php echo 1;', 'application/x-php']]);
check($g->status === 400, '.php 업로드 차단', (string) $g->status);
$g->get($P . "write&id=$bid&mode=write");
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => 'up', 'password' => 'uppw1234', 'subject' => '이중 확장자', 'memo' => 'x'],
    ['file1' => ['shell.php.png', $png, 'image/png']]);
check($g->status === 400, '이중 확장자(.php.png) 차단', (string) $g->status);
$g->get($P . "write&id=$bid&mode=write");
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => 'up', 'password' => 'uppw1234', 'subject' => '큰 파일', 'memo' => 'x'],
    ['file1' => ['big.bin', str_repeat('A', 150000), 'application/octet-stream']]);
check($g->status === 400, '크기 제한', (string) $g->status);
$g->get($P . "write&id=$bid&mode=write");
$g->post($P . "write&id=$bid&mode=write", ['_csrf' => $g->csrf(), 'name' => 'up', 'password' => 'uppw1234', 'subject' => "그림 $tag", 'memo' => '첨부'],
    ['file1' => ['한글 그림.png', $png, 'image/png'], 'file2' => ['fake.png', '<html><script>alert(1)</script>', 'image/png']]);
check($g->status === 303, '이미지 업로드', (string) $g->status . ' ' . substr(strip_tags($g->body), 0, 300));
$noUp = postno($g->location());
$g->get($g->location());
check(str_contains($g->body, '한글 그림.png'), '한글 파일 이름 표시');
$g->get($P . "download&id=$bid&no=$noUp&f=1&inline=1");
check($g->status === 200 && $g->header('content-type') === 'image/png' && $g->body === $png, '이미지 인라인 표시');
$g->get($P . "download&id=$bid&no=$noUp&f=2&inline=1");
check($g->header('content-type') === 'application/octet-stream' && str_starts_with($g->header('content-disposition'), 'attachment'),
    '가짜 이미지(HTML)는 첨부로만 내려받음', $g->header('content-type'));
$g->get($P . "download&id=$bid&no=$noUp&f=1");
check(str_contains($g->header('content-disposition'), "filename*=UTF-8''%ED%95%9C%EA%B8%80"), '다운로드 파일명 UTF-8');
check(str_contains($g->header('content-security-policy'), 'sandbox'), '다운로드 응답 CSP sandbox');
$g->get('/data/' . $bid . '/');
check(!str_contains($g->body, "\x89PNG") && !str_contains($g->body, 'Index of'), '업로드 파일은 웹 루트에 없음 (다운로드 액션으로만 접근)');

echo "[10] 공지 / 관리자 HTML\n";
$a->get($P . 'write&id=free&mode=write');
$a->post($P . 'write&id=free&mode=write', ['_csrf' => $a->csrf(), 'subject' => "공지 $tag", 'memo' => '<p>공지 <b>본문</b><script>x()</script></p>',
    'notice' => '1', 'use_html' => '2']);
check($a->status === 303, '공지 등록');
$noNotice = postno($a->location());
$a->get($a->location());
check(str_contains($a->body, '<b>본문</b>') && !str_contains($a->body, 'x()'), '관리자 HTML도 정화');
$g->get($P . 'list&id=free');
$posN = strpos($g->body, "&amp;no=$noNotice\"");
$posO = strpos($g->body, "&amp;no=$noSec\"");
check($posN !== false && $posO !== false && $posN < $posO && str_contains($g->body, 'class="notice'), '공지가 맨 위');
$g->get($P . 'write&id=free&mode=write');
$g->post($P . 'write&id=free&mode=write', ['_csrf' => $g->csrf(), 'name' => 'n', 'password' => 'npw12345', 'subject' => "공지시도 $tag", 'memo' => 'x', 'notice' => '1']);
$noFake = postno($g->location());
$g->get($P . 'list&id=free');
check(!preg_match('#<tr class="notice[^"]*">(?:(?!</tr>).)*no=' . $noFake . '"#s', $g->body), '비회원은 공지 불가');

echo "[11] 회원 가입 / 쪽지 / 로그아웃\n";
$u = new Client($base);
$uid = 'u' . $tag;
$u->get($P . 'join');
$u->post($P . 'join', ['_csrf' => $u->csrf(), 'group_no' => '1', 'user_id' => $uid, 'password' => 'short', 'password2' => 'short', 'name' => '회원']);
check($u->status === 400, '짧은 비밀번호 거부');
$u->get($P . 'join');
$u->post($P . 'join', ['_csrf' => $u->csrf(), 'group_no' => '1', 'user_id' => $uid, 'password' => 'MemberPw1', 'password2' => 'MemberPw1',
    'name' => '<i>회원</i>', 'email' => 'm@example.com', 'open_email' => '1', 'openinfo' => '1']);
check($u->status === 303, '회원 가입', (string) $u->status . ' ' . substr(strip_tags($u->body), 0, 200));
$u->get('/');
check(str_contains($u->body, '&lt;i&gt;회원&lt;/i&gt;'), '가입 후 로그인 상태 + 이름 이스케이프');
$u2 = new Client($base);
$u2->get($P . 'join');
$u2->post($P . 'join', ['_csrf' => $u2->csrf(), 'group_no' => '1', 'user_id' => $uid, 'password' => 'MemberPw1', 'password2' => 'MemberPw1', 'name' => 'dup']);
check($u2->status === 400, '중복 아이디 거부');
$u->get($P . 'memo_send');
$u->post($P . 'memo_send', ['_csrf' => $u->csrf(), 'to' => $adminId, 'subject' => "쪽지 $tag", 'memo' => '안녕하세요 <b>관리자</b>님']);
check($u->status === 303, '쪽지 보내기');
$a->get('/');
check(str_contains($a->body, '새 쪽지'), '받는 사람에게 새 쪽지 표시');
$a->get($P . 'memo');
preg_match('/act=memo_view&amp;no=(\d+)/', $a->body, $mm);
$memoNo = (int) ($mm[1] ?? 0);
$a->get($P . "memo_view&no=$memoNo");
check(str_contains($a->body, '&lt;b&gt;관리자&lt;/b&gt;'), '쪽지 읽기 + 이스케이프');
$u->get($P . "memo_view&no=$memoNo");
check($u->status === 404, '남의 쪽지는 못 읽음', (string) $u->status);
// 회원 글쓰기 → 본인만 수정
$u->get($P . 'write&id=free&mode=write');
$u->post($P . 'write&id=free&mode=write', ['_csrf' => $u->csrf(), 'subject' => "회원글 $tag", 'memo' => '회원 본문']);
$noMem = postno($u->location());
$g->get($P . "write&id=free&mode=modify&no=$noMem");
check($g->status === 403, '비회원은 회원 글 수정 불가', (string) $g->status);
$u->get($P . "write&id=free&mode=modify&no=$noMem");
check($u->status === 200, '본인 글 수정 폼');
$u->get('/');
$u->post($P . 'logout', ['_csrf' => $u->csrf()]);
check($u->status === 303, '로그아웃(POST)');
$u->get('/');
check(!str_contains($u->body, 'class="linkbtn">로그아웃'), '로그아웃 후 비로그인 상태');
$u->get($P . 'logout');
check($u->status === 405, 'GET 로그아웃 거부(CSRF 방지)', (string) $u->status);

echo "[12] 로그인 유지 쿠키\n";
$r = new Client($base);
$r->get($P . 'login');
$r->post($P . 'login', ['_csrf' => $r->csrf(), 'user_id' => $uid, 'password' => 'MemberPw1', 'auto_login' => '1']);
$auto = $r->cookies['ZB4AUTO'] ?? '';
check((bool) preg_match('/^[0-9a-f]{24}(:|%3A)[0-9a-f]{64}$/i', $auto), '무작위 로그인 유지 토큰', $auto);
$r2 = new Client($base);
$r2->cookies['ZB4AUTO'] = $auto;
$r2->get('/');
check(str_contains($r2->body, 'class="linkbtn">로그아웃'), '새 브라우저에서 자동 로그인');
check(($r2->cookies['ZB4AUTO'] ?? '') !== $auto, '사용한 토큰은 교체됨');
$r3 = new Client($base);
$r3->cookies['ZB4AUTO'] = $auto;
$r3->get('/');
check(!str_contains($r3->body, 'class="linkbtn">로그아웃'), '이미 쓴 토큰은 재사용 불가');

echo "[13] 예전 주소 호환\n";
$g->get("/zboard.php?id=free&no=$noSec");
check($g->status === 301 && str_contains($g->location(), "act=view") && str_contains($g->location(), "no=$noSec"), 'zboard.php?no= → view', $g->location());
$g->get('/zboard.php?id=free&page=1');
check($g->status === 301 && str_contains($g->location(), 'act=list'), 'zboard.php → list');

echo "[14] 관리자 선택 삭제 (CSRF 포함)\n";
$a->get($P . 'list&id=free');
$a->post($P . 'delete_selected&id=free', ['_csrf' => $a->csrf(), 'cart' => [$noFake, $noHtml]]);
check($a->status === 303, '선택 삭제');
$g->get($P . "view&id=free&no=$noFake");
check($g->status === 404, '삭제된 글 404');
$g->get($P . 'list&id=free');
$g->post($P . 'delete_selected&id=free', ['_csrf' => $g->csrf(), 'cart' => [$noSec]]);
check($g->status === 403, '비회원 선택 삭제 불가', (string) $g->status);

done:
echo "\n결과: 통과 $pass, 실패 $fail\n";
exit($fail ? 1 : 0);
