<?php
declare(strict_types=1);

/*
 * 예전 주소 호환: zboard.php / view.php / write.php ... ?id=xxx&no=yy
 * 새 주소(index.php?act=...)로 영구 이동시킵니다.
 */
$map = [
    'zboard.php' => 'list', 'view.php' => 'view', 'write.php' => 'write', 'download.php' => 'download',
    'login.php' => 'login', 'member_join.php' => 'join', 'admin.php' => 'admin',
];
$self = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'zboard.php'));
$act = $map[$self] ?? 'list';

$q = ['act' => $act];
foreach (['id', 'no', 'page', 'category', 'mode', 'keyword', 'sn', 'ss', 'sc', 'select_arrange', 'desc', 'filenum', 'group_no'] as $k) {
    if (isset($_GET[$k]) && is_string($_GET[$k]) && $_GET[$k] !== '') {
        $q[$k] = mb_substr($_GET[$k], 0, 100);
    }
}
// zboard.php?no=N 은 글보기
if ($act === 'list' && isset($q['no']) && ctype_digit($q['no'])) {
    $q['act'] = 'view';
}
if ($act === 'download' && isset($q['filenum'])) {
    $q['f'] = $q['filenum'];
    unset($q['filenum']);
}
$base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
header('Location: ' . $base . '/index.php?' . http_build_query($q), true, 301);
