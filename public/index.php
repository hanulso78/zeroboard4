<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require ZB_APP . '/actions/board.php';
require ZB_APP . '/actions/member.php';
require ZB_APP . '/actions/admin.php';
require ZB_APP . '/actions/legacy.php';

$routes = [
    'home' => 'act_home',
    // 게시판
    'list' => 'act_list', 'view' => 'act_view', 'write' => 'act_write', 'delete' => 'act_delete',
    'delete_selected' => 'act_delete_selected', 'secret' => 'act_secret',
    'comment' => 'act_comment', 'comment_delete' => 'act_comment_delete',
    'download' => 'act_download', 'thumb' => 'act_thumb', 'vote' => 'act_vote',
    'poll_vote' => 'act_poll_vote', 'legacy_select' => 'act_legacy_select',
    // 회원
    'login' => 'act_login', 'logout' => 'act_logout', 'join' => 'act_join', 'modify' => 'act_modify',
    'leave' => 'act_leave', 'member' => 'act_member',
    'memo' => 'act_memo', 'memo_view' => 'act_memo_view', 'memo_send' => 'act_memo_send', 'memo_delete' => 'act_memo_delete',
    // 관리자
    'admin' => 'act_admin', 'admin_group' => 'act_admin_group', 'admin_group_delete' => 'act_admin_group_delete',
    'admin_board' => 'act_admin_board', 'admin_board_delete' => 'act_admin_board_delete',
    'admin_category' => 'act_admin_category', 'admin_members' => 'act_admin_members',
    'admin_member' => 'act_admin_member', 'admin_member_delete' => 'act_admin_member_delete',
];

$act = $_GET['act'] ?? 'home';
if (!is_string($act) || !isset($routes[$act])) {
    abort(404, '페이지를 찾을 수 없습니다.');
}
$routes[$act]();
