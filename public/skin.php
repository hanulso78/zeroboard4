<?php
declare(strict_types=1);

/*
 * 기존 스킨의 이미지/CSS 제공: skin.php/<스킨>/<파일>
 * 최근 글 스킨(latest_skin) 이미지: skin.php/_latest/<스킨>/images/<파일>
 * 스킨 폴더(../skin)는 웹에 공개하지 않고, 정해진 확장자의 파일만 이 스크립트로 내보냅니다.
 */
$types = [
    'gif' => 'image/gif', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
    'bmp' => 'image/bmp', 'ico' => 'image/x-icon', 'css' => 'text/css; charset=UTF-8',
];
$path = (string) ($_SERVER['PATH_INFO'] ?? '');
if ($path === '' && isset($_GET['f']) && is_string($_GET['f'])) {
    $path = $_GET['f'];
}
$path = ltrim(str_replace('\\', '/', $path), '/');
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$root = realpath(dirname(__DIR__) . '/skin');
if (str_starts_with($path, '_latest/')) {
    $path = substr($path, 8);
    $root = realpath(dirname(__DIR__) . '/latest_skin');
}
$file = $root ? realpath($root . '/' . $path) : false;

if (!isset($types[$ext]) || !preg_match('#^[A-Za-z0-9_\-]{1,60}/[A-Za-z0-9_\-./]{1,200}$#', $path) || str_contains($path, '..')
    || $file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !is_file($file)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Not found');
}

$mtime = (int) filemtime($file);
$etag = '"' . dechex($mtime) . '-' . dechex((int) filesize($file)) . '"';
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Type: ' . $types[$ext]);
if ($ext === 'css') {
    // EUC-KR 스킨 CSS 는 UTF-8 로 변환해서 보냄
    $css = (string) file_get_contents($file);
    if (!mb_check_encoding($css, 'UTF-8')) {
        $css = mb_convert_encoding($css, 'UTF-8', 'CP949');
    }
    header('Content-Length: ' . strlen($css));
    echo $css;
    exit;
}
header('Content-Length: ' . filesize($file));
readfile($file);
