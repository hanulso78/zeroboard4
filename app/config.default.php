<?php
/**
 * 기본 설정값. 이 파일은 수정하지 말고 app/config.php 에서 필요한 값만 덮어쓰세요.
 */
return [
    'db' => [
        'dsn'  => 'mysql:host=127.0.0.1;port=3306;dbname=zeroboard;charset=utf8mb4',
        'user' => 'zeroboard',
        'pass' => '',
    ],
    // 테이블 접두어. 기존 제로보드와 같은 'zetyx_' 를 기본으로 사용합니다.
    'prefix'        => 'zetyx_',
    'site_name'     => 'Zeroboard',
    // 웹에서 public/ 디렉터리의 경로 (예: '/bbs'). null 이면 자동으로 계산합니다.
    'base_url'      => null,
    // 업로드 파일, 로그가 저장될 곳 (웹 루트 밖이어야 합니다)
    'storage_dir'   => ZB_ROOT . '/storage',
    // 세션 파일 저장 경로 (null 이면 PHP 기본값)
    'session_dir'   => null,
    // 로그인 후 아무 동작이 없을 때 자동 로그아웃 시간(초)
    'login_idle'    => 7200,
    // 로그인 유지(자동 로그인) 유효 기간(일)
    'remember_days' => 30,
    'timezone'      => 'Asia/Seoul',
    // true 이면 오류 상세를 화면에 표시 (운영 서버에서는 반드시 false)
    'debug'         => false,
    // 리버스 프록시 뒤에서 X-Forwarded-For 를 믿을 프록시 IP 목록
    'trusted_proxies' => [],
    // 답글 알림 메일 (PHP mail() 사용)
    'mail' => [
        'enabled' => false,
        'from'    => 'noreply@localhost',
    ],
    'password_min'      => 8,
    // 로그인/비밀번호 확인 실패 제한: window 초 동안 max 회
    'login_max_fail'    => 10,
    'login_fail_window' => 900,
    // 같은 IP 에서 글 연속 등록 제한(초)
    'post_interval'     => 30,
];
