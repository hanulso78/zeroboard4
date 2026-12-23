<?php
declare(strict_types=1);

// 예전 write_ok.php: 기존 스킨의 글쓰기 폼이 여기로 보냄
$_GET['act'] = 'write';
foreach (['id', 'no', 'mode', 'page', 'category', 'keyword', 'sn', 'ss', 'sc', 'select_arrange', 'desc'] as $__k) {
    if (isset($_POST[$__k]) && is_string($_POST[$__k])) {
        $_GET[$__k] = $_POST[$__k];
    }
}

require __DIR__ . '/index.php';
