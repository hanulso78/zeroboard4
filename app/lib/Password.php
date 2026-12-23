<?php
declare(strict_types=1);

/**
 * 비밀번호 해시.
 * 새 비밀번호는 password_hash() (bcrypt/argon2) 를 쓰고,
 * 기존 제로보드가 MySQL PASSWORD() 로 저장한 값도 검증할 수 있게 합니다.
 *  - MySQL 4.1+ PASSWORD()  : '*' + 40자리 16진수  (SHA1(SHA1(pw)))
 *  - MySQL 3.23/4.0 PASSWORD(): 16자리 16진수 (OLD_PASSWORD)
 * 로그인에 성공하면 회원 비밀번호는 새 해시로 자동 교체됩니다.
 */
final class Password
{
    public static function hash(string $pw): string
    {
        return password_hash($pw, PASSWORD_DEFAULT);
    }

    public static function verify(string $pw, ?string $hash): bool
    {
        $hash = (string) $hash;
        if ($hash === '' || $pw === '') {
            return false;
        }
        if ($hash[0] === '$') {
            return password_verify($pw, $hash);
        }
        if (preg_match('/^\*[0-9A-Fa-f]{40}$/', $hash)) {
            return hash_equals(strtoupper($hash), self::mysql41($pw));
        }
        if (preg_match('/^[0-9A-Fa-f]{16}$/', $hash)) {
            return hash_equals(strtolower($hash), self::mysql323($pw));
        }
        return false;
    }

    public static function needsRehash(?string $hash): bool
    {
        $hash = (string) $hash;
        return $hash === '' || $hash[0] !== '$' || password_needs_rehash($hash, PASSWORD_DEFAULT);
    }

    public static function mysql41(string $pw): string
    {
        return '*' . strtoupper(sha1(sha1($pw, true)));
    }

    /** MySQL OLD_PASSWORD() 구현 (32비트 연산) */
    public static function mysql323(string $pw): string
    {
        $nr = 1345345333;
        $add = 7;
        $nr2 = 0x12345671;
        $len = strlen($pw);
        for ($i = 0; $i < $len; $i++) {
            $c = $pw[$i];
            if ($c === ' ' || $c === "\t") {
                continue;
            }
            $tmp = ord($c);
            $nr ^= (((($nr & 63) + $add) * $tmp) + (($nr << 8) & 0xFFFFFFFF)) & 0xFFFFFFFF;
            $nr &= 0xFFFFFFFF;
            $nr2 = ($nr2 + ((($nr2 << 8) & 0xFFFFFFFF) ^ $nr)) & 0xFFFFFFFF;
            $add = ($add + $tmp) & 0xFFFFFFFF;
        }
        return sprintf('%08x%08x', $nr & 0x7FFFFFFF, $nr2 & 0x7FFFFFFF);
    }
}
