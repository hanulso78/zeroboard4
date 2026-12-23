<?php
declare(strict_types=1);

/*
 * 기존 제로보드 4 스킨 호환 레이어
 *
 * skin/<이름>/ 에 예전 스킨 폴더를 그대로 넣으면 됩니다 (EUC-KR 이어도 됨).
 *  - 스킨 PHP 파일은 처음 쓸 때 PHP 8 에서 돌아가도록 변환해 storage/skin_cache 에 저장합니다.
 *    (EUC-KR → UTF-8, <? 짧은 태그, $data[no] 같은 따옴표 없는 배열 키, eregi() 등)
 *  - 스킨에 넘기는 값은 모두 미리 이스케이프/정화된 HTML 입니다. (XSS 수정 유지)
 *  - 스킨 안의 include 는 같은 스킨 폴더의 파일과 제로보드 기본 include(vote_check 등)만 허용합니다.
 *  - 스킨이 인라인 스크립트/스타일을 쓰므로 스킨 화면에서만 CSP 를 완화합니다.
 *
 * 주의: 스킨 파일은 PHP 코드로 실행됩니다. 믿을 수 있는 스킨만 넣으세요.
 */
final class LegacySkin
{
    /** 현재 렌더링 중인 스킨 이름 */
    private static string $current = '';

    public static function root(): string
    {
        return ZB_ROOT . '/skin';
    }

    public static function validName(string $name): bool
    {
        return $name !== '' && $name[0] !== '_' && (bool) preg_match('/^[A-Za-z0-9_\-]{1,60}$/', $name);
    }

    /** 사용할 수 있는 스킨 목록 (list_main.php 가 있는 폴더) */
    public static function available(): array
    {
        $out = [];
        foreach (glob(self::root() . '/*', GLOB_ONLYDIR) ?: [] as $d) {
            $n = basename($d);
            if (self::validName($n) && is_file($d . '/list_main.php')) {
                $out[] = $n;
            }
        }
        sort($out);
        return $out;
    }

    public static function exists(string $name): bool
    {
        return self::validName($name) && is_file(self::root() . '/' . $name . '/list_main.php');
    }

    /** 스킨 이미지/CSS 주소 접두어 ($dir). 예전 스킨이 '/' 로 시작하는 $dir 을 거부하므로 상대 경로를 씁니다. */
    public static function dirUrl(string $name): string
    {
        return 'skin.php/' . $name;
    }

    public static function commonUrl(): string
    {
        return 'skin.php/_common';
    }

    /* ------------------------------------------------------------------
     * 변환 (컴파일)
     * ------------------------------------------------------------------ */

    private static function cacheDir(): string
    {
        $d = rtrim((string) cfg('storage_dir'), '/\\') . '/skin_cache';
        if (!is_dir($d)) {
            @mkdir($d, 0770, true);
        }
        return $d;
    }

    /** 원본 파일 → 변환된 파일 경로 */
    public static function compiled(string $abs): string
    {
        $mt = (int) @filemtime($abs);
        $out = self::cacheDir() . '/' . sha1($abs . '|' . $mt . '|3') . '.php';
        if (!is_file($out)) {
            $code = self::transform((string) file_get_contents($abs));
            $tmp = $out . '.' . bin2hex(random_bytes(4));
            file_put_contents($tmp, $code);
            @chmod($tmp, 0660);
            rename($tmp, $out);
        }
        return $out;
    }

    public static function transform(string $src): string
    {
        if (!mb_check_encoding($src, 'UTF-8')) {
            $src = mb_convert_encoding($src, 'UTF-8', 'CP949');
        }
        // 짧은 여는 태그 <? → <?php  (<?= 와 <?xml 은 그대로)
        $src = preg_replace('/<\?(?!php\b|=|xml)/i', '<?php ', $src) ?? $src;

        $tokens = token_get_all($src);
        $out = '';
        $inStr = false;
        $n = count($tokens);
        for ($i = 0; $i < $n; $i++) {
            $t = $tokens[$i];
            $id = is_array($t) ? $t[0] : null;
            $text = is_array($t) ? $t[1] : $t;

            if ($t === '"' || $t === '`') {
                $inStr = !$inStr;
                $out .= $text;
                continue;
            }
            if ($id === T_START_HEREDOC) { $inStr = true; $out .= $text; continue; }
            if ($id === T_END_HEREDOC) { $inStr = false; $out .= $text; continue; }

            if (!$inStr) {
                // $arr[key] → $arr['key']
                if ($t === '[' && isset($tokens[$i + 1], $tokens[$i + 2])
                    && is_array($tokens[$i + 1]) && $tokens[$i + 1][0] === T_STRING && $tokens[$i + 2] === ']'
                    && !in_array(strtolower($tokens[$i + 1][1]), ['true', 'false', 'null'], true)) {
                    $out .= "['" . $tokens[$i + 1][1] . "']";
                    $i += 2;
                    continue;
                }
                // include/require 대상은 LegacySkin::inc() 가 결정
                if (in_array($id, [T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE], true)) {
                    $out .= $text . ' \LegacySkin::inc(';
                    $depth = 0;
                    for ($i++; $i < $n; $i++) {
                        $u = $tokens[$i];
                        if ($depth === 0 && ($u === ';' || (is_array($u) && $u[0] === T_CLOSE_TAG))) {
                            break;
                        }
                        if ($u === '(' || $u === '[') $depth++;
                        if ($u === ')' || $u === ']') $depth--;
                        $out .= is_array($u) ? $u[1] : $u;
                    }
                    $out .= ')';
                    if ($i < $n) {
                        $out .= is_array($tokens[$i]) ? $tokens[$i][1] : $tokens[$i];
                    }
                    continue;
                }
            }
            $out .= $text;
        }
        return $out;
    }

    /** 스킨 안의 include 대상 → 실제 파일 (허용되지 않으면 빈 파일) */
    public static function inc(mixed $target): string
    {
        $p = str_replace('\\', '/', (string) $target);
        if (preg_match('#(^|/)include/vote_check\.php$#', $p)) {
            return ZB_APP . '/legacy/vote_check.php';
        }
        if (preg_match('#(^|/)include/get_reply\.php$#', $p)) {
            return ZB_APP . '/legacy/get_reply.php';
        }
        $skin = self::$current;
        foreach ([self::dirUrl($skin) . '/', 'skin/' . $skin . '/', './'] as $pre) {
            if ($skin !== '' && str_starts_with($p, $pre)) {
                $rel = substr($p, strlen($pre));
                $abs = realpath(self::root() . '/' . $skin . '/' . $rel);
                $base = realpath(self::root() . '/' . $skin);
                if ($abs && $base && str_starts_with($abs, $base . DIRECTORY_SEPARATOR)
                    && preg_match('/\.(php|php3|inc|html?)$/i', $abs)) {
                    return self::compiled($abs);
                }
            }
        }
        return ZB_APP . '/legacy/empty.php';
    }

    /* ------------------------------------------------------------------
     * 실행
     * ------------------------------------------------------------------ */

    /**
     * 스킨 파일 하나를 실행. $vars 는 예전 전역 변수 역할 (스킨이 바꾼 값/새 변수도 반영됨)
     */
    public static function run(string $skin, string $file, array &$vars): void
    {
        $abs = self::root() . '/' . $skin . '/' . $file;
        if (!self::exists($skin) || !is_file($abs)) {
            return;
        }
        self::exec(self::compiled($abs), $vars, $skin);
    }

    /** 예전 공용 스크립트(app/legacy/script/*.php) 실행 */
    public static function runScript(string $file, array &$vars, string $skin): void
    {
        $abs = ZB_APP . '/legacy/script/' . basename($file);
        if (is_file($abs)) {
            self::exec(self::compiled($abs), $vars, $skin);
        }
    }

    private static function exec(string $compiled, array &$vars, string $skin): void
    {
        $prev = self::$current;
        self::$current = $skin;
        // 예전 코드 특성상 정의되지 않은 변수/키 경고는 무시
        set_error_handler(static fn(int $no): bool => ($no & (E_WARNING | E_NOTICE | E_DEPRECATED | E_USER_NOTICE | E_USER_WARNING | E_USER_DEPRECATED)) !== 0);
        try {
            (static function (string $__file, array &$__vars): void {
                extract($__vars, EXTR_SKIP);
                include $__file;
                $__keep = get_defined_vars();
                unset($__keep['__file'], $__keep['__vars']);
                $__vars = $__keep;
            })($compiled, $vars);
        } finally {
            restore_error_handler();
            self::$current = $prev;
        }
    }

    /* ------------------------------------------------------------------
     * 페이지 출력
     * ------------------------------------------------------------------ */

    /** 스킨 화면용 CSP (스킨의 인라인 스크립트/스타일 허용) */
    public static function sendHeaders(): void
    {
        header("Content-Security-Policy: default-src 'self'; img-src 'self' https: http: data:; "
            . "style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; object-src 'none'; "
            . "base-uri 'self'; form-action 'self'; frame-ancestors 'self'", true);
        header('Content-Type: text/html; charset=UTF-8');
    }

    /**
     * 전체 페이지 출력: 예전 head() / foot() 과 같은 틀
     * @param callable(array &$vars):void $body
     */
    public static function page(array $b, array &$vars, string $script, string $bodyAttr, callable $body): void
    {
        $skin = (string) $b['setup']['skinname'];
        $setup = $b['setup'];
        $group = $b['group'];
        $dir = self::dirUrl($skin);

        ob_start();
        $license = @file_get_contents(ZB_ROOT . '/license.txt');
        echo "<!--\n" . str_replace('--', '- -', (string) $license) . "\n-->\n";
        echo "<html>\n<head>\n<title>" . e((string) ($setup['title'] ?: $b['id'])) . "</title>\n";
        echo "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=UTF-8\">\n";
        // 파일이 바뀌면 주소도 바뀌게 해서 브라우저 캐시(1일)를 넘김
        $cssVer = (int) @filemtime(self::root() . '/' . $skin . '/style.css');
        echo '<link rel="stylesheet" href="' . e($dir) . '/style.css?v=' . $cssVer . "\" type=\"text/css\">\n";
        // 스킨이 <head> 에 넣을 내용 (예: 휴대폰용 viewport). 스킨 파일이므로 그대로 출력
        $head = self::root() . '/' . $skin . '/head.html';
        if (is_file($head)) {
            $h = (string) file_get_contents($head);
            echo mb_check_encoding($h, 'UTF-8') ? $h : mb_convert_encoding($h, 'UTF-8', 'CP949'), "\n";
        }
        if ($script !== '') {
            self::runScript($script, $vars, $skin);
        }
        echo "</head>\n<body topmargin=0 leftmargin=0 marginwidth=0 marginheight=0 " . $bodyAttr;
        $bg = (string) ($setup['bg_color'] ?? '');
        if (preg_match('/^#?[0-9A-Za-z]{1,20}$/', $bg)) {
            echo ' bgcolor="' . e($bg) . '"';
        }
        $bgi = (string) ($setup['bg_image'] ?? '');
        if ($bgi !== '' && Html::safeUrl($bgi, false)) {
            echo ' background="' . e($bgi) . '"';
        }
        echo ">\n";
        if ((string) ($group['header'] ?? '') !== '') echo Html::sanitize((string) $group['header']);
        if ((string) ($setup['header'] ?? '') !== '') echo Html::sanitize((string) $setup['header']);
        echo '<table border=0 cellspacing=0 cellpadding=0 width="' . e((string) $vars['width']) . '" height=1 style="table-layout:fixed;"><col width=100%></col><tr><td>'
            . '<img src="' . self::commonUrl() . '/t.gif" border=0 width=98% height=1 name=zb_get_table_width></td></tr></table>' . "\n";

        $body($vars);

        $maker = '';
        $mf = self::root() . '/' . $skin . '/maker.txt';
        if (is_file($mf)) {
            $line = trim((string) strtok((string) file_get_contents($mf), "\n"));
            if (!mb_check_encoding($line, 'UTF-8')) $line = mb_convert_encoding($line, 'UTF-8', 'CP949');
            if ($line !== '') $maker = '/ skin by ' . Html::sanitize($line);
        }
        echo "\n<table border=0 cellpadding=0 cellspacing=0 height=20 width=\"" . e((string) $vars['width']) . "\"><tr>"
            . "<td align=right style=\"font-family:tahoma,굴림;font-size:8pt;line-height:150%;letter-spacing:0px\">"
            . '<font style="font-size:7pt">Copyright 1999-' . date('Y') . '</font> <a href="http://www.zeroboard.com" target="_blank">'
            . '<font style="font-family:tahoma,굴림;font-size:8pt;">Zeroboard</font></a> ' . $maker . "</td></tr></table>\n";
        if ((string) ($setup['footer'] ?? '') !== '') echo Html::sanitize((string) $setup['footer']);
        if ((string) ($group['footer'] ?? '') !== '') echo Html::sanitize((string) $group['footer']);
        echo "\n</body>\n</html>\n";
        $html = (string) ob_get_clean();

        self::sendHeaders();
        echo self::postProcess($html);
    }

    /** 출력 후처리: POST 폼에 CSRF 토큰 삽입, 예전 images/ 경로 보정 */
    public static function postProcess(string $html): string
    {
        $field = csrf_field();
        $html = preg_replace_callback('/<form\b[^>]*>/i', static function (array $m) use ($field): string {
            return preg_match('/\bmethod\s*=\s*["\']?post/i', $m[0]) ? $m[0] . $field : $m[0];
        }, $html) ?? $html;
        $common = self::commonUrl() . '/';
        $html = preg_replace('#\b(src|background)\s*=\s*(["\']?)(?:\.?/)?images/#i', '$1=$2' . $common, $html) ?? $html;
        return $html;
    }
}

/* ----------------------------------------------------------------------
 * 예전 스킨이 쓰는 함수 (PHP 7 에서 없어진 것 포함)
 * -------------------------------------------------------------------- */

if (!function_exists('eregi')) {
    function eregi($pattern, $string, &$regs = null)
    {
        $r = @preg_match("\x01" . $pattern . "\x01i", (string) $string, $regs);
        return $r ? true : false;
    }
}
if (!function_exists('ereg')) {
    function ereg($pattern, $string, &$regs = null)
    {
        $r = @preg_match("\x01" . $pattern . "\x01", (string) $string, $regs);
        return $r ? true : false;
    }
}
if (!function_exists('eregi_replace')) {
    function eregi_replace($pattern, $replace, $string)
    {
        return (string) @preg_replace("\x01" . $pattern . "\x01i", $replace, (string) $string);
    }
}
if (!function_exists('ereg_replace')) {
    function ereg_replace($pattern, $replace, $string)
    {
        return (string) @preg_replace("\x01" . $pattern . "\x01", $replace, (string) $string);
    }
}
if (!function_exists('split')) {
    function split($pattern, $string, $limit = -1)
    {
        return preg_split("\x01" . $pattern . "\x01", (string) $string, (int) $limit) ?: [];
    }
}
if (!function_exists('size')) {
    function size($size)
    {
        return ' size=' . (int) $size . ' ';
    }
}
if (!function_exists('size2')) {
    function size2($size)
    {
        return ' cols=' . (int) $size . ' ';
    }
}
if (!function_exists('isblank')) {
    function isblank($str)
    {
        return is_blank((string) $str);
    }
}
if (!function_exists('getfilesize')) {
    function GetFileSize($size)
    {
        return fmt_size((int) $size);
    }
}
