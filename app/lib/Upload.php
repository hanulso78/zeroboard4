<?php
declare(strict_types=1);

/**
 * 첨부 파일.
 * 파일은 웹 루트 밖(storage/uploads)에 무작위 이름으로 저장하고
 * 반드시 download 액션을 거쳐서만 내려받게 합니다. (업로드된 스크립트 실행 차단)
 *
 * DB 컬럼: file_nameN = 저장 경로(u/...), s_file_nameN = 원래 파일 이름
 * 기존 제로보드 데이터는 마이그레이션 때 u/ 아래로 옮겨집니다.
 * (옮기지 않은 'data/...' 경로는 storage/legacy/ 아래에서 찾습니다)
 */
final class Upload
{
    /** 확장자 블랙리스트 (어느 위치에 있든 거부: a.php.jpg 등) */
    private const BLOCK = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar', 'phps', 'inc',
        'html', 'htm', 'xhtml', 'shtml', 'shtm', 'svg', 'svgz', 'xml', 'js', 'mjs', 'cgi', 'pl', 'py', 'rb', 'sh',
        'asp', 'aspx', 'asa', 'cer', 'jsp', 'jspx', 'htaccess', 'htpasswd', 'hta', 'ztx', 'dot'];

    private const IMAGE_EXT = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'gif' => 'image/gif', 'webp' => 'image/webp'];

    public static function dir(): string
    {
        return rtrim((string) cfg('storage_dir'), '/\\');
    }

    public static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1f\x7f"\'<>:|?*]/u', '', $name) ?? '';
        $name = trim($name, " .");
        return mb_substr($name, 0, 200);
    }

    /**
     * $_FILES 항목 하나를 검사/저장
     * @return array{0:string,1:string}|null [저장경로, 원래이름] (파일 없음이면 null)
     */
    public static function store(mixed $f, string $boardId, array $setup, string $extList, bool $isAdmin): ?array
    {
        if (!is_array($f) || !isset($f['error']) || is_array($f['error'])) {
            return null;
        }
        if ($f['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            abort(400, '파일이 너무 큽니다.');
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            abort(400, '파일 업로드에 실패했습니다.');
        }
        $size = (int) filesize((string) $f['tmp_name']);
        if ($size <= 0) {
            return null;
        }
        $max = (int) $setup['max_upload_size'];
        if (!$isAdmin && $max > 0 && $size > $max) {
            abort(400, '파일은 최대 ' . fmt_size($max) . ' 까지 올릴 수 있습니다.');
        }

        $name = self::cleanName((string) $f['name']);
        if ($name === '') {
            abort(400, '파일 이름이 올바르지 않습니다.');
        }
        $parts = array_map('strtolower', explode('.', $name));
        $ext = count($parts) > 1 ? end($parts) : '';
        foreach (array_slice($parts, 1) as $p) {
            if (in_array($p, self::BLOCK, true)) {
                abort(400, 'HTML, 스크립트 관련 파일은 올릴 수 없습니다.');
            }
        }
        $allow = array_filter(array_map(static fn($x) => strtolower(trim($x, " .\t")), preg_split('/[\s,;|]+/', $extList) ?: []));
        if ($allow && ($ext === '' || !in_array($ext, $allow, true))) {
            abort(400, '올릴 수 있는 파일 형식: ' . implode(', ', $allow));
        }

        $rel = 'u/' . $boardId . '/' . date('Ym') . '/' . bin2hex(random_bytes(16));
        $abs = self::dir() . '/uploads/' . $rel;
        if (!is_dir(dirname($abs)) && !@mkdir(dirname($abs), 0770, true)) {
            abort(500, '업로드 디렉터리를 만들 수 없습니다.');
        }
        if (!move_uploaded_file((string) $f['tmp_name'], $abs)) {
            abort(500, '파일 저장에 실패했습니다.');
        }
        @chmod($abs, 0660);
        return [$rel, $name];
    }

    /** DB 경로 → 실제 파일 경로 (저장소 밖으로 나가지 못하게 검사) */
    public static function absPath(?string $stored): ?string
    {
        $stored = (string) $stored;
        if ($stored === '' || str_contains($stored, "\0")) {
            return null;
        }
        if (str_starts_with($stored, 'u/')) {
            $base = self::dir() . '/uploads';
        } elseif (str_starts_with($stored, 'data/')) {
            $base = self::dir() . '/legacy';
        } else {
            return null;
        }
        $real = realpath($base . '/' . $stored);
        $realBase = realpath($base);
        if ($real === false || $realBase === false || !is_file($real)) {
            return null;
        }
        $realBase = rtrim(str_replace('\\', '/', $realBase), '/') . '/';
        if (!str_starts_with(str_replace('\\', '/', $real), $realBase)) {
            return null;
        }
        return $real;
    }

    public static function remove(?string $stored): void
    {
        $p = self::absPath($stored);
        if ($p !== null) {
            @unlink($p);
        }
    }

    /** 게시판 삭제 시 업로드 디렉터리(storage/uploads/u/<id>) 통째로 삭제 */
    public static function removeBoardDir(string $boardId): void
    {
        if (!valid_board_id($boardId)) {
            return;
        }
        $dir = realpath(self::dir() . '/uploads/u/' . $boardId);
        $base = realpath(self::dir() . '/uploads/u');
        if ($dir === false || $base === false || dirname($dir) !== $base) {
            return;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }

    /** 이미지라면 MIME 타입, 아니면 null (확장자 + 실제 내용 모두 확인) */
    public static function imageMime(string $origName, ?string $absPath): ?string
    {
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!isset(self::IMAGE_EXT[$ext]) || $absPath === null) {
            return null;
        }
        $info = @getimagesize($absPath);
        if (!$info || !in_array($info['mime'] ?? '', self::IMAGE_EXT, true)) {
            return null;
        }
        return $info['mime'];
    }

    public static function send(string $abs, string $name, ?string $inlineMime): never
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $name) ?: 'download';
        header_remove('Content-Security-Policy');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . ($inlineMime ?? 'application/octet-stream'));
        header('Content-Disposition: ' . ($inlineMime ? 'inline' : 'attachment')
            . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('Content-Length: ' . filesize($abs));
        header('Cache-Control: private, max-age=0');
        readfile($abs);
        exit;
    }
}
