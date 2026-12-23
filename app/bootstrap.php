<?php
declare(strict_types=1);

/*
 * Zeroboard 4 (modernized) 공통 부트스트랩
 * 원본: Zeroboard 4.1 pl10 by zero (zeroboard.com)
 */

const ZB_VERSION = '4.1 pl10 / modern 1.0';

define('ZB_APP', __DIR__);
define('ZB_ROOT', dirname(__DIR__));

if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    exit('PHP 8.2 이상이 필요합니다.');
}

$__cfgFile = ZB_APP . '/config.php';
// CLI 도구(install/migrate)에서만 다른 설정 파일을 지정할 수 있음
if (PHP_SAPI === 'cli' && getenv('ZB_CONFIG')) {
    $__cfgFile = (string) getenv('ZB_CONFIG');
}
if (!is_file($__cfgFile)) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "app/config.php 가 없습니다. php bin/install.php 를 먼저 실행하세요.\n");
        exit(1);
    }
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit("설정 파일(app/config.php)이 없습니다. 서버에서 php bin/install.php 를 실행하세요.\n");
}

$GLOBALS['ZB_CONFIG'] = array_replace_recursive(
    require ZB_APP . '/config.default.php',
    require $__cfgFile
);
unset($__cfgFile);

require ZB_APP . '/lib/functions.php';
require ZB_APP . '/lib/Db.php';
require ZB_APP . '/lib/Schema.php';
require ZB_APP . '/lib/Password.php';
require ZB_APP . '/lib/Auth.php';
require ZB_APP . '/lib/Html.php';
require ZB_APP . '/lib/Upload.php';
require ZB_APP . '/lib/View.php';
require ZB_APP . '/lib/LegacySkin.php';
require ZB_APP . '/lib/LatestSkin.php';

error_reporting(E_ALL);
ini_set('display_errors', cfg('debug') ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set((string) cfg('timezone', 'Asia/Seoul'));
mb_internal_encoding('UTF-8');

set_exception_handler('zb_exception_handler');

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    start_session();
}
