<?php
declare(strict_types=1);

/* ------------------------------------------------------------------
 * 설정 / 출력 / 요청 헬퍼
 * ------------------------------------------------------------------ */

function cfg(string $key, mixed $default = null): mixed
{
    $v = $GLOBALS['ZB_CONFIG'] ?? [];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) {
            return $default;
        }
        $v = $v[$k];
    }
    return $v;
}

/** HTML 이스케이프 */
function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function base_url(): string
{
    $b = cfg('base_url');
    if (is_string($b)) {
        return rtrim($b, '/');
    }
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($dir, '/');
}

function url(string $act, array $params = []): string
{
    $params = array_filter($params, static fn($v) => $v !== null && $v !== '' && $v !== false);
    $q = http_build_query(['act' => $act] + $params, '', '&', PHP_QUERY_RFC3986);
    return base_url() . '/index.php?' . $q;
}

function asset(string $path): string
{
    $file = ZB_ROOT . '/public/assets/' . $path;
    $v = is_file($file) ? (string) filemtime($file) : '0';
    return base_url() . '/assets/' . $path . '?v=' . $v;
}

function current_url(): string
{
    return (string) ($_SERVER['REQUEST_URI'] ?? '/');
}

/**
 * 리다이렉트 대상이 같은 사이트 안의 경로인지 확인 (오픈 리다이렉트 방지)
 */
function safe_redirect_target(?string $to, string $fallback): string
{
    $to = (string) $to;
    if ($to === '' || preg_match('/[\x00-\x1f\\\\]/', $to)) {
        return $fallback;
    }
    // "/path" 형태만 허용, "//host" 및 스킴 포함 주소는 거부
    if ($to[0] === '/' && !str_starts_with($to, '//')) {
        return $to;
    }
    return $fallback;
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function g_str(string $k, string $def = '', int $max = 1000): string
{
    $v = $_GET[$k] ?? $def;
    return is_string($v) ? mb_substr(trim($v), 0, $max) : $def;
}

function g_int(string $k, int $def = 0): int
{
    $v = $_GET[$k] ?? null;
    return (is_string($v) && preg_match('/^-?\d{1,10}$/', $v)) ? (int) $v : $def;
}

function p_str(string $k, string $def = '', int $max = 100000): string
{
    $v = $_POST[$k] ?? $def;
    if (!is_string($v)) {
        return $def;
    }
    // 잘못된 UTF-8 제거, NUL 제거
    $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
    $v = str_replace("\0", '', $v);
    return mb_substr($v, 0, $max);
}

function p_int(string $k, int $def = 0): int
{
    $v = $_POST[$k] ?? null;
    return (is_string($v) && preg_match('/^-?\d{1,10}$/', trim($v))) ? (int) trim($v) : $def;
}

function p_bool(string $k): bool
{
    return isset($_POST[$k]) && $_POST[$k] !== '' && $_POST[$k] !== '0';
}

/** 공백(전각 공백, 한글 채움문자 포함)만 있는지 */
function is_blank(?string $s): bool
{
    $s = (string) $s;
    $s = str_replace(["\u{3000}", "\u{3164}", "\u{200B}", '&nbsp;'], '', $s);
    return trim(strip_tags($s)) === '';
}

function valid_board_id(string $id): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_]{1,40}$/', $id);
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $trusted = (array) cfg('trusted_proxies', []);
    if ($trusted && in_array($ip, $trusted, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = array_map('trim', explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']));
        $cand = end($parts);
        if (filter_var($cand, FILTER_VALIDATE_IP)) {
            $ip = $cand;
        }
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $trusted = (array) cfg('trusted_proxies', []);
    return $trusted && in_array($_SERVER['REMOTE_ADDR'] ?? '', $trusted, true)
        && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/* ------------------------------------------------------------------
 * 세션 / 보안 헤더 / CSRF
 * ------------------------------------------------------------------ */

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' https: http: data:; "
        . "style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'self'");
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function start_session(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string) max(1440, (int) cfg('login_idle', 7200)));
    session_name('ZB4SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_url() . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $dir = cfg('session_dir');
    if (is_string($dir) && $dir !== '') {
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        session_save_path($dir);
    }
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * POST 이거나, 주소에 CSRF 토큰(_csrf)이 붙은 GET 요청만 허용
 * (기존 스킨이 링크로 부르는 추천/로그아웃/설문 투표용)
 */
function require_post_or_token(): void
{
    if (!is_post()) {
        $tok = $_GET['_csrf'] ?? '';
        if (is_string($tok) && $tok !== '' && !empty($_SESSION['_csrf']) && hash_equals((string) $_SESSION['_csrf'], $tok)) {
            return;
        }
    }
    require_post();
}

/** POST 요청 + CSRF 토큰 + Origin 검사 */
function require_post(): void
{
    if (!is_post()) {
        abort(405, '잘못된 요청 방식입니다.');
    }
    $tok = $_POST['_csrf'] ?? '';
    if (!is_string($tok) || empty($_SESSION['_csrf']) || !hash_equals((string) $_SESSION['_csrf'], $tok)) {
        abort(400, '요청이 만료되었거나 올바르지 않습니다. 페이지를 새로 고친 뒤 다시 시도하세요.');
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && $origin !== 'null') {
        $host = parse_url($origin, PHP_URL_HOST);
        $port = parse_url($origin, PHP_URL_PORT);
        $o = $host . ($port ? ':' . $port : '');
        if (strcasecmp($o, (string) ($_SERVER['HTTP_HOST'] ?? '')) !== 0) {
            abort(400, '다른 사이트에서 보낸 요청은 처리할 수 없습니다.');
        }
    }
}

function flash(string $msg): void
{
    $_SESSION['_flash'][] = $msg;
}

function take_flash(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($f) ? $f : [];
}

/* ------------------------------------------------------------------
 * 오류 처리
 * ------------------------------------------------------------------ */

final class HttpError extends RuntimeException
{
}

function abort(int $code, string $message): never
{
    throw new HttpError($message, $code);
}

function zb_exception_handler(Throwable $ex): void
{
    if ($ex instanceof HttpError) {
        $code = $ex->getCode() ?: 400;
        $msg = $ex->getMessage();
    } else {
        $code = 500;
        $msg = '처리 중 오류가 발생했습니다.';
        zb_log('error', get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
        if (cfg('debug')) {
            $msg .= "\n" . $ex->getMessage() . "\n" . $ex->getTraceAsString();
        }
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "[$code] $msg\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code($code);
    }
    try {
        View::page('error', ['title' => '오류', 'message' => $msg, 'code' => $code]);
    } catch (Throwable) {
        echo '<!doctype html><meta charset="utf-8"><p>' . nl2br(e($msg)) . '</p>';
    }
}

function zb_log(string $channel, string $line): void
{
    $dir = rtrim((string) cfg('storage_dir'), '/\\') . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0770, true);
    }
    @file_put_contents($dir . '/' . $channel . '-' . date('Ym') . '.log',
        date('c') . ' ' . str_replace(["\r", "\n"], ' ', $line) . "\n", FILE_APPEND | LOCK_EX);
}

/* ------------------------------------------------------------------
 * 기타
 * ------------------------------------------------------------------ */

function cut_str(string $s, int $len): string
{
    if ($len <= 0 || mb_strwidth($s) <= $len) {
        return $s;
    }
    return mb_strimwidth($s, 0, $len, '…');
}

function fmt_size(int|float $size): string
{
    if ($size < 1024) {
        return $size . ' Byte';
    }
    if ($size < 1048576) {
        return sprintf('%0.1f KB', $size / 1024);
    }
    return sprintf('%0.2f MB', $size / 1048576);
}

function fmt_date(int|string|null $ts, string $f = 'Y/m/d'): string
{
    $ts = (int) $ts;
    return $ts > 0 ? date($f, $ts) : '';
}

/** 홈페이지 주소 정리: http(s) 만 허용 */
function clean_homepage(string $s): string
{
    $s = trim($s);
    if ($s === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $s)) {
        $s = 'http://' . $s;
    }
    return filter_var($s, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $s) ? mb_substr($s, 0, 255) : '';
}

function clean_email(string $s): string
{
    $s = trim($s);
    return ($s !== '' && filter_var($s, FILTER_VALIDATE_EMAIL)) ? mb_substr($s, 0, 255) : '';
}

/** IP 차단 목록(쉼표 구분, 앞부분 일치) 검사 */
function ip_blocked(string $list): bool
{
    $ip = client_ip();
    foreach (preg_split('/[\s,]+/', $list) ?: [] as $p) {
        $p = trim($p);
        if ($p !== '' && str_starts_with($ip, $p)) {
            return true;
        }
    }
    return false;
}

/** 금지어 검사. 걸린 단어를 반환 */
function filter_hit(string $list, string ...$texts): ?string
{
    $words = array_filter(array_map('trim', explode(',', $list)), static fn($w) => $w !== '');
    if (!$words) {
        return null;
    }
    foreach ($texts as $t) {
        $t = preg_replace('/[\s_\-.\/~@?=%&!]+/u', '', strip_tags($t)) ?? '';
        foreach ($words as $w) {
            if (mb_stripos($t, $w) !== false) {
                return $w;
            }
        }
    }
    return null;
}

/** 실패 횟수 제한 (로그인, 비밀번호 확인) */
function throttle_check(string $kind): void
{
    $win = (int) cfg('login_fail_window', 900);
    $max = (int) cfg('login_max_fail', 10);
    $n = (int) Db::val('SELECT COUNT(*) FROM ' . Db::t('login_fail') . ' WHERE ip=? AND kind=? AND ts>?',
        [client_ip(), $kind, time() - $win]);
    if ($n >= $max) {
        abort(429, '실패 횟수가 너무 많습니다. 잠시 후 다시 시도하세요.');
    }
}

function throttle_fail(string $kind): void
{
    Db::exec('INSERT INTO ' . Db::t('login_fail') . ' (ip, kind, ts) VALUES (?,?,?)', [client_ip(), $kind, time()]);
    if (random_int(1, 50) === 1) {
        Db::exec('DELETE FROM ' . Db::t('login_fail') . ' WHERE ts<?', [time() - 86400]);
    }
}

/** 메일 발송 (헤더 인젝션 방지) */
function zb_mail(string $to, string $toName, string $subject, string $body): bool
{
    if (!cfg('mail.enabled') || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $strip = static fn(string $s): string => trim(str_replace(["\r", "\n", "\0"], ' ', $s));
    $from = (string) cfg('mail.from');
    $headers = [
        'From: ' . mb_encode_mimeheader($strip((string) cfg('site_name')), 'UTF-8') . ' <' . $strip($from) . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    return @mail(
        mb_encode_mimeheader($strip($toName), 'UTF-8') . ' <' . $strip($to) . '>',
        mb_encode_mimeheader($strip($subject), 'UTF-8'),
        $body,
        implode("\r\n", $headers)
    );
}

/**
 * 글의 첨부 파일: [번호 => ['path' => 저장 경로, 'name' => 원래 이름, 'download' => 받은 수]]
 * 1, 2번은 게시판 테이블 칸, 3번부터는 board_file 테이블
 */
function post_files(array $b, array $d): array
{
    $out = [];
    foreach ([1, 2] as $i) {
        if ((string) ($d['s_file_name' . $i] ?? '') !== '') {
            $out[$i] = ['path' => (string) $d['file_name' . $i], 'name' => (string) $d['s_file_name' . $i], 'download' => (int) ($d['download' . $i] ?? 0)];
        }
    }
    foreach (Db::all('SELECT idx, file_name, s_file_name, download FROM ' . Db::t('board_file')
        . ' WHERE board_no=? AND post_no=? ORDER BY idx', [$b['setup']['no'], $d['no']]) as $r) {
        $out[(int) $r['idx']] = ['path' => (string) $r['file_name'], 'name' => (string) $r['s_file_name'], 'download' => (int) $r['download']];
    }
    return $out;
}
