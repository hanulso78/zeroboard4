<?php
declare(strict_types=1);

// 예전 list_all.php: 선택 삭제(delete_all)만 지원, 선택 글 보기(view_all) 등은 목록으로 돌려보냄
$exec = is_string($_POST['exec'] ?? null) ? $_POST['exec'] : '';
foreach (['id', 'page', 'category', 'keyword', 'sn', 'ss', 'sc', 'select_arrange', 'desc'] as $__k) {
    if (isset($_POST[$__k]) && is_string($_POST[$__k]) && $_POST[$__k] !== '') {
        $_GET[$__k] = $_POST[$__k];
    }
}
if ($exec === 'delete_all') {
    $_GET['act'] = 'delete_selected';
    if (is_string($_POST['selected'] ?? null)) {
        $_POST['cart'] = array_filter(explode(';', $_POST['selected']));
    }
    require __DIR__ . '/index.php';
    return;
}
$_GET['act'] = 'list';
$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/index.php';
