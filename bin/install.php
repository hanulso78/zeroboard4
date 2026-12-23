<?php
declare(strict_types=1);

/*
 * 설치 (CLI 전용)
 *
 *   php bin/install.php --dsn="mysql:host=127.0.0.1;dbname=zb;charset=utf8mb4" --db-user=zb --db-pass=...
 *        --admin-id=admin --admin-name=관리자 [--admin-pass=...] [--prefix=zetyx_] [--site-name=...] [--base-url=/bbs]
 *        [--no-sample]
 *
 * app/config.php 가 이미 있으면 그 설정을 쓰고 DB 옵션은 무시합니다.
 * --admin-pass 를 주지 않으면 환경변수 ZB_ADMIN_PASS, 그것도 없으면 입력을 받습니다.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$opt = getopt('', ['dsn:', 'db-user:', 'db-pass:', 'prefix:', 'site-name:', 'base-url:',
    'admin-id:', 'admin-name:', 'admin-pass:', 'no-sample', 'help']);
if (isset($opt['help'])) {
    echo file_get_contents(__FILE__, false, null, 0, 900);
    exit(0);
}

$root = dirname(__DIR__);
$cfgFile = $root . '/app/config.php';
if (!is_file($cfgFile)) {
    foreach (['dsn', 'db-user'] as $k) {
        if (empty($opt[$k])) {
            fwrite(STDERR, "--$k 가 필요합니다 (app/config.php 가 없음)\n");
            exit(1);
        }
    }
    $cfg = [
        'db' => ['dsn' => $opt['dsn'], 'user' => $opt['db-user'], 'pass' => $opt['db-pass'] ?? ''],
        'prefix' => $opt['prefix'] ?? 'zetyx_',
        'site_name' => $opt['site-name'] ?? 'Zeroboard',
        'base_url' => $opt['base-url'] ?? null,
        'debug' => false,
    ];
    $php = "<?php\n// 설치 시 생성됨 (" . date('Y-m-d H:i') . "). 기본값은 config.default.php 참고\nreturn " . var_export($cfg, true) . ";\n";
    if (file_put_contents($cfgFile, $php) === false) {
        fwrite(STDERR, "app/config.php 를 쓸 수 없습니다\n");
        exit(1);
    }
    @chmod($cfgFile, 0640);
    echo "app/config.php 생성\n";
}

require $root . '/app/bootstrap.php';

$adminId = $opt['admin-id'] ?? 'admin';
$adminName = $opt['admin-name'] ?? '관리자';
$adminPass = $opt['admin-pass'] ?? (getenv('ZB_ADMIN_PASS') ?: '');

if (Db::tableExists(Db::prefix() . 'member_table')) {
    echo "이미 설치되어 있습니다 (" . Db::prefix() . "member_table 존재). 누락된 신규 테이블만 만듭니다.\n";
    foreach (Schema::core() as $name => $sql) {
        if (!Db::tableExists(Db::prefix() . $name)) {
            Db::pdo()->exec($sql);
            echo "  + {$name}\n";
        }
    }
    exit(0);
}

if ($adminPass === '') {
    echo "최고관리자 비밀번호: ";
    $adminPass = trim((string) fgets(STDIN));
}
if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $adminId) || mb_strlen($adminPass) < (int) cfg('password_min', 8)) {
    fwrite(STDERR, "관리자 아이디(영문/숫자/_ 3~20자)와 비밀번호(" . (int) cfg('password_min', 8) . "자 이상)를 확인하세요\n");
    exit(1);
}

Schema::createCore();
Db::exec('INSERT INTO ' . Db::t('group_table') . " (name, is_open, use_join, join_level, member_num) VALUES (?, '1', '1', '9', 1)", ['기본 그룹']);
$gno = Db::lastId();
Db::exec('INSERT INTO ' . Db::t('member_table') . " (group_no, user_id, password, name, level, is_admin, reg_date) VALUES (?,?,?,?,1,'1',?)",
    [$gno, $adminId, Password::hash($adminPass), $adminName, time()]);
echo "최고관리자 '{$adminId}' 생성\n";

if (!isset($opt['no-sample'])) {
    Schema::createBoard('free');
    Db::exec('INSERT INTO ' . Db::t('admin_table') . " (group_no, name, title, skinname, use_category, avoid_tag) VALUES (?, 'free', '자유게시판', 'default', '0', 'b,i,u,font,br,p,span,a,img,strong,em')", [$gno]);
    Db::exec('UPDATE ' . Db::t('group_table') . ' SET board_num=1 WHERE no=?', [$gno]);
    echo "예제 게시판 'free' 생성\n";
}

// storage 하위 디렉터리(uploads, logs)는 웹 서버 사용자 권한으로 필요할 때 자동 생성됩니다.
// (여기서 CLI 사용자로 만들면 웹 서버가 쓰지 못할 수 있음)
$st = rtrim((string) cfg('storage_dir'), '/\\');
if (!is_dir($st)) {
    @mkdir($st, 0770, true);
}
echo "설치 완료. 웹 서버의 문서 루트를 public/ 으로 지정하고, storage/ 를 웹 서버 사용자가 쓸 수 있게 하세요.\n";
