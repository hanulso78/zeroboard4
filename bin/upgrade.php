<?php
declare(strict_types=1);

/*
 * DB 구조 업그레이드 (CLI 전용)
 *
 *   php bin/upgrade.php
 *
 * 예전 버전으로 설치한 DB 에 새로 생긴 테이블/칸을 추가합니다. 여러 번 실행해도 됩니다.
 *  - board_file 테이블 (3번째 이후 첨부 파일)
 *  - admin_table.max_files (게시판별 첨부 파일 개수, 기본 2)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$done = Schema::upgrade();
echo $done ? '추가함: ' . implode(', ', $done) . "\n" : "이미 최신 구조입니다.\n";
