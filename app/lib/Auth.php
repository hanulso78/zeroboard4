<?php
declare(strict_types=1);

/**
 * 로그인 / 권한.
 *  level    : 1(최고) ~ 10(비회원)
 *  is_admin : 1 = 최고관리자, 2 = 그룹관리자, 3 = 일반회원
 *  board_name : 게시판 관리자로 지정된 게시판 번호 목록 (쉼표 구분)
 */
final class Auth
{
    private const REMEMBER_COOKIE = 'ZB4AUTO';
    private static ?array $member = null;
    private static bool $loaded = false;

    public static function member(): ?array
    {
        if (self::$loaded) {
            return self::$member;
        }
        self::$loaded = true;

        $no = (int) ($_SESSION['zb_logged_no'] ?? 0);
        if ($no > 0) {
            $idle = (int) cfg('login_idle', 7200);
            if (time() - (int) ($_SESSION['zb_logged_time'] ?? 0) > $idle) {
                self::clearSession();
                $no = 0;
            } else {
                $_SESSION['zb_logged_time'] = time();
            }
        }
        if ($no === 0) {
            $no = self::fromRememberCookie();
        }
        if ($no > 0) {
            self::$member = Db::row('SELECT * FROM ' . Db::t('member_table') . ' WHERE no=?', [$no]);
            if (!self::$member) {
                self::clearSession();
            }
        }
        return self::$member;
    }

    public static function reload(): void
    {
        self::$loaded = false;
        self::$member = null;
    }

    public static function level(): int
    {
        $m = self::member();
        return $m ? max(1, min(10, (int) $m['level'])) : 10;
    }

    public static function no(): int
    {
        return (int) (self::member()['no'] ?? 0);
    }

    public static function isSuper(): bool
    {
        return (int) (self::member()['is_admin'] ?? 3) === 1;
    }

    public static function isGroupAdmin(int $groupNo): bool
    {
        $m = self::member();
        if (!$m) {
            return false;
        }
        return (int) $m['is_admin'] === 1 || ((int) $m['is_admin'] === 2 && (int) $m['group_no'] === $groupNo);
    }

    /** 게시판 관리 권한 (최고관리자, 해당 그룹관리자, 지정된 게시판 관리자) */
    public static function isBoardAdmin(array $setup): bool
    {
        $m = self::member();
        if (!$m) {
            return false;
        }
        if (self::isGroupAdmin((int) $setup['group_no'])) {
            return true;
        }
        return in_array((int) $setup['no'], self::boardList($m), true);
    }

    /** @return int[] */
    public static function boardList(array $m): array
    {
        $out = [];
        foreach (explode(',', (string) $m['board_name']) as $v) {
            $v = trim($v);
            if ($v !== '' && ctype_digit($v)) {
                $out[] = (int) $v;
            }
        }
        return $out;
    }

    public static function canUseAdmin(): bool
    {
        $m = self::member();
        return $m && ((int) $m['is_admin'] <= 2 || self::boardList($m));
    }

    /**
     * 아이디/비밀번호 확인. 성공 시 회원 배열.
     * 예전 MySQL PASSWORD() 해시는 성공 시 새 해시로 교체.
     */
    public static function attempt(string $userId, string $pw): ?array
    {
        $m = Db::row('SELECT * FROM ' . Db::t('member_table') . ' WHERE user_id=?', [$userId]);
        if (!$m) {
            // 타이밍 차이를 줄이기 위한 더미 검증
            password_verify($pw, password_hash('zb-dummy', PASSWORD_DEFAULT));
            return null;
        }
        if (!Password::verify($pw, $m['password'])) {
            return null;
        }
        if (Password::needsRehash($m['password'])) {
            $m['password'] = Password::hash($pw);
            Db::exec('UPDATE ' . Db::t('member_table') . ' SET password=? WHERE no=?', [$m['password'], $m['no']]);
        }
        return $m;
    }

    public static function login(array $m, bool $remember): void
    {
        session_regenerate_id(true);
        $_SESSION['zb_logged_no'] = (int) $m['no'];
        $_SESSION['zb_logged_time'] = time();
        unset($_SESSION['zb_secret']);
        Db::exec('UPDATE ' . Db::t('member_table') . ' SET last_login=? WHERE no=?', [time(), $m['no']]);
        if ($remember) {
            self::issueRemember((int) $m['no']);
        }
        self::reload();
    }

    public static function logout(): void
    {
        $c = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (is_string($c) && str_contains($c, ':')) {
            [$sel] = explode(':', $c, 2);
            Db::exec('DELETE FROM ' . Db::t('autologin') . ' WHERE selector=?', [$sel]);
        }
        self::setCookie('', time() - 3600);
        self::clearSession();
        session_regenerate_id(true);
        self::reload();
    }

    /** 회원 탈퇴/비밀번호 변경 시 모든 로그인 유지 토큰 삭제 */
    public static function revokeAll(int $memberNo): void
    {
        Db::exec('DELETE FROM ' . Db::t('autologin') . ' WHERE member_no=?', [$memberNo]);
    }

    private static function clearSession(): void
    {
        unset($_SESSION['zb_logged_no'], $_SESSION['zb_logged_time'], $_SESSION['zb_secret']);
    }

    private static function issueRemember(int $no): void
    {
        $sel = bin2hex(random_bytes(12));
        $val = bin2hex(random_bytes(32));
        $exp = time() + 86400 * (int) cfg('remember_days', 30);
        Db::exec('INSERT INTO ' . Db::t('autologin') . ' (selector, token_hash, member_no, expires) VALUES (?,?,?,?)',
            [$sel, hash('sha256', $val), $no, $exp]);
        self::setCookie($sel . ':' . $val, $exp);
    }

    private static function fromRememberCookie(): int
    {
        $c = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (!is_string($c) || !preg_match('/^([0-9a-f]{24}):([0-9a-f]{64})$/', $c, $m)) {
            return 0;
        }
        try {
            $row = Db::row('SELECT * FROM ' . Db::t('autologin') . ' WHERE selector=?', [$m[1]]);
        } catch (Throwable) {
            return 0;
        }
        if (!$row || (int) $row['expires'] < time() || !hash_equals($row['token_hash'], hash('sha256', $m[2]))) {
            if ($row) {
                Db::exec('DELETE FROM ' . Db::t('autologin') . ' WHERE selector=?', [$m[1]]);
            }
            self::setCookie('', time() - 3600);
            return 0;
        }
        // 토큰 교체(재사용 방지)
        Db::exec('DELETE FROM ' . Db::t('autologin') . ' WHERE selector=?', [$m[1]]);
        $no = (int) $row['member_no'];
        session_regenerate_id(true);
        $_SESSION['zb_logged_no'] = $no;
        $_SESSION['zb_logged_time'] = time();
        self::issueRemember($no);
        return $no;
    }

    private static function setCookie(string $v, int $exp): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::REMEMBER_COOKIE, $v, [
            'expires'  => $exp,
            'path'     => base_url() . '/',
            'secure'   => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
