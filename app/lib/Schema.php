<?php
declare(strict_types=1);

/**
 * 테이블 스키마.
 * 기존 Zeroboard 4.1 테이블 구조(이름/컬럼)를 그대로 유지하되
 *  - utf8mb4, InnoDB
 *  - password 컬럼 255자 (bcrypt/argon2)
 *  - ip 컬럼 45자 (IPv6)
 * 로 바꿨습니다. 기존 데이터는 bin/migrate.php 로 옮깁니다.
 */
final class Schema
{
    public const OPT = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    /** @return array<string,string> 공통 테이블 이름 => CREATE 문 */
    public static function core(): array
    {
        $o = self::OPT;
        return [
            'member_table' => 'CREATE TABLE ' . Db::t('member_table') . " (
                no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                group_no INT NOT NULL,
                user_id VARCHAR(20) NOT NULL,
                password VARCHAR(255) NOT NULL,
                board_name VARCHAR(255) NOT NULL DEFAULT '',
                name VARCHAR(20) NOT NULL,
                level INT NOT NULL DEFAULT 10,
                email VARCHAR(255) NULL,
                homepage VARCHAR(255) NULL,
                icq VARCHAR(20) NULL, aol VARCHAR(20) NULL, msn VARCHAR(20) NULL,
                jumin VARCHAR(41) NULL,
                comment TEXT NULL,
                point1 INT NOT NULL DEFAULT 0,
                point2 INT NOT NULL DEFAULT 0,
                job VARCHAR(50) NULL, hobby VARCHAR(50) NULL,
                home_address VARCHAR(255) NULL, home_tel VARCHAR(20) NULL,
                office_address VARCHAR(255) NULL, office_tel VARCHAR(20) NULL,
                handphone VARCHAR(20) NULL,
                mailing CHAR(1) NOT NULL DEFAULT '0',
                birth INT NULL,
                picture VARCHAR(255) NULL,
                reg_date INT NOT NULL DEFAULT 0,
                openinfo CHAR(1) NOT NULL DEFAULT '1',
                is_admin CHAR(1) NOT NULL DEFAULT '3',
                new_memo CHAR(1) NOT NULL DEFAULT '0',
                open_email CHAR(1) NOT NULL DEFAULT '1', open_homepage CHAR(1) NOT NULL DEFAULT '1',
                open_icq CHAR(1) NOT NULL DEFAULT '1', open_aol CHAR(1) NOT NULL DEFAULT '1',
                open_msn CHAR(1) NOT NULL DEFAULT '1', open_comment CHAR(1) NOT NULL DEFAULT '1',
                open_job CHAR(1) NOT NULL DEFAULT '1', open_hobby CHAR(1) NOT NULL DEFAULT '1',
                open_home_address CHAR(1) NOT NULL DEFAULT '1', open_home_tel CHAR(1) NOT NULL DEFAULT '1',
                open_office_address CHAR(1) NOT NULL DEFAULT '1', open_office_tel CHAR(1) NOT NULL DEFAULT '1',
                open_handphone CHAR(1) NOT NULL DEFAULT '1', open_birth CHAR(1) NOT NULL DEFAULT '1',
                open_picture CHAR(1) NOT NULL DEFAULT '1',
                last_login INT NOT NULL DEFAULT 0,
                UNIQUE KEY user_id (user_id),
                KEY group_no (group_no),
                KEY name (name)
            )$o",
            'group_table' => 'CREATE TABLE ' . Db::t('group_table') . " (
                no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(20) NOT NULL,
                header_url VARCHAR(255) NULL, header TEXT NULL,
                footer_url VARCHAR(255) NULL, footer TEXT NULL,
                is_open CHAR(1) NOT NULL DEFAULT '1',
                icon VARCHAR(255) NULL,
                use_join CHAR(1) NOT NULL DEFAULT '1',
                use_icon CHAR(1) NOT NULL DEFAULT '0',
                join_return_url VARCHAR(255) NULL,
                member_num INT NOT NULL DEFAULT 0,
                board_num INT NOT NULL DEFAULT 0,
                join_level CHAR(2) NOT NULL DEFAULT '9',
                use_icq CHAR(1) DEFAULT '1', use_aol CHAR(1) DEFAULT '0', use_msn CHAR(1) DEFAULT '0',
                use_jumin CHAR(1) DEFAULT '0', use_comment CHAR(1) DEFAULT '1', use_job CHAR(1) DEFAULT '0',
                use_hobby CHAR(1) DEFAULT '0', use_home_address CHAR(1) DEFAULT '0', use_home_tel CHAR(1) DEFAULT '0',
                use_office_address CHAR(1) DEFAULT '0', use_office_tel CHAR(1) DEFAULT '0',
                use_handphone CHAR(1) DEFAULT '0', use_mailing CHAR(1) DEFAULT '1', use_birth CHAR(1) DEFAULT '0',
                use_picture CHAR(1) DEFAULT '0',
                KEY name (name)
            )$o",
            'admin_table' => 'CREATE TABLE ' . Db::t('admin_table') . " (
                no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                group_no INT UNSIGNED NOT NULL,
                name VARCHAR(40) NOT NULL,
                total_article INT NOT NULL DEFAULT 0,
                skinname VARCHAR(255) NULL,
                header TEXT NULL, footer TEXT NULL,
                title VARCHAR(255) NULL,
                header_url VARCHAR(255) NULL, footer_url VARCHAR(255) NULL,
                bg_image VARCHAR(255) NULL,
                bg_color VARCHAR(255) DEFAULT '#ffffff',
                table_width INT NOT NULL DEFAULT 95,
                memo_num INT NOT NULL DEFAULT 15,
                page_num INT NOT NULL DEFAULT 8,
                only_board CHAR(1) NOT NULL DEFAULT '1',
                cut_length INT NOT NULL DEFAULT 0,
                use_category CHAR(1) NOT NULL DEFAULT '0',
                use_html CHAR(1) NOT NULL DEFAULT '1',
                use_filter CHAR(1) NOT NULL DEFAULT '1',
                use_status CHAR(1) NOT NULL DEFAULT '1',
                max_upload_size INT DEFAULT 2097152,
                use_pds CHAR(1) DEFAULT '0',
                pds_ext1 VARCHAR(255) DEFAULT '',
                pds_ext2 VARCHAR(255) DEFAULT '',
                max_files TINYINT UNSIGNED NOT NULL DEFAULT 2,
                use_homelink CHAR(1) NOT NULL DEFAULT '0',
                use_filelink CHAR(1) NOT NULL DEFAULT '0',
                use_cart CHAR(1) NOT NULL DEFAULT '0',
                use_autolink CHAR(1) NOT NULL DEFAULT '1',
                use_showip CHAR(1) NOT NULL DEFAULT '0',
                use_comment CHAR(1) NOT NULL DEFAULT '1',
                use_formmail CHAR(1) NOT NULL DEFAULT '1',
                use_showreply CHAR(1) NOT NULL DEFAULT '1',
                use_secret CHAR(1) NOT NULL DEFAULT '1',
                use_alllist CHAR(1) NOT NULL DEFAULT '0',
                grant_html INT NOT NULL DEFAULT 2,
                grant_list INT NOT NULL DEFAULT 10,
                grant_view INT NOT NULL DEFAULT 10,
                grant_comment INT NOT NULL DEFAULT 10,
                grant_write INT NOT NULL DEFAULT 10,
                grant_reply INT NOT NULL DEFAULT 10,
                grant_delete INT NOT NULL DEFAULT 1,
                grant_notice INT NOT NULL DEFAULT 1,
                grant_view_secret INT NOT NULL DEFAULT 1,
                filter TEXT NULL, avoid_tag TEXT NULL, avoid_ip TEXT NULL,
                UNIQUE KEY name (name),
                KEY group_no (group_no)
            )$o",
            'get_memo' => 'CREATE TABLE ' . Db::t('get_memo') . " (
                no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                member_no INT NOT NULL,
                member_from INT NOT NULL,
                subject VARCHAR(200) NOT NULL,
                memo TEXT NOT NULL,
                readed CHAR(1) NOT NULL DEFAULT '0',
                reg_date INT NOT NULL,
                KEY member_no (member_no, readed),
                KEY member_from (member_from)
            )$o",
            'send_memo' => 'CREATE TABLE ' . Db::t('send_memo') . " (
                no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                member_no INT NOT NULL,
                member_to INT NOT NULL,
                subject VARCHAR(200) NOT NULL,
                memo TEXT NOT NULL,
                readed CHAR(1) NOT NULL DEFAULT '0',
                reg_date INT NOT NULL,
                KEY member_no (member_no)
            )$o",
            // 신규: 로그인 유지 토큰 (selector + 해시된 validator)
            'autologin' => 'CREATE TABLE ' . Db::t('autologin') . " (
                selector CHAR(24) NOT NULL PRIMARY KEY,
                token_hash CHAR(64) NOT NULL,
                member_no INT NOT NULL,
                expires INT NOT NULL,
                KEY member_no (member_no)
            )$o",
            // 신규: 로그인/비밀번호 실패 기록 (무차별 대입 방지)
            'login_fail' => 'CREATE TABLE ' . Db::t('login_fail') . " (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                ip VARCHAR(45) NOT NULL,
                kind VARCHAR(16) NOT NULL,
                ts INT NOT NULL,
                KEY ip_kind (ip, kind, ts)
            )$o",
            // 신규: 3번째 이후 첨부 파일 (1, 2번은 기존처럼 게시판 테이블의 file_name1/2 칸에 저장)
            'board_file' => 'CREATE TABLE ' . Db::t('board_file') . " (
                no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                board_no INT NOT NULL,
                post_no INT NOT NULL,
                idx TINYINT UNSIGNED NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                s_file_name VARCHAR(255) NOT NULL,
                download INT NOT NULL DEFAULT 0,
                UNIQUE KEY post_idx (board_no, post_no, idx)
            )$o",
        ];
    }

    /** @return array<string,string> 게시판 하나에 필요한 테이블 */
    public static function board(string $id): array
    {
        $o = self::OPT;
        return [
            '' => 'CREATE TABLE ' . Db::bt($id) . " (
                no INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                division INT NOT NULL DEFAULT 1,
                headnum INT NOT NULL DEFAULT 0,
                arrangenum INT NOT NULL DEFAULT 0,
                depth INT UNSIGNED NOT NULL DEFAULT 0,
                prev_no INT NOT NULL DEFAULT 0,
                next_no INT NOT NULL DEFAULT 0,
                father INT NOT NULL DEFAULT 0,
                child INT NOT NULL DEFAULT 0,
                ismember INT NOT NULL DEFAULT 0,
                islevel INT NOT NULL DEFAULT 10,
                memo MEDIUMTEXT NULL,
                ip VARCHAR(45) NULL,
                password VARCHAR(255) NULL,
                name VARCHAR(20) NOT NULL,
                homepage VARCHAR(255) NULL,
                email VARCHAR(255) NULL,
                subject VARCHAR(250) NOT NULL,
                use_html CHAR(1) NOT NULL DEFAULT '0',
                reply_mail CHAR(1) NOT NULL DEFAULT '0',
                category INT NOT NULL DEFAULT 1,
                is_secret CHAR(1) NOT NULL DEFAULT '0',
                sitelink1 VARCHAR(255) NULL, sitelink2 VARCHAR(255) NULL,
                file_name1 VARCHAR(255) NULL, file_name2 VARCHAR(255) NULL,
                s_file_name1 VARCHAR(255) NULL, s_file_name2 VARCHAR(255) NULL,
                download1 INT NOT NULL DEFAULT 0,
                download2 INT NOT NULL DEFAULT 0,
                reg_date INT NOT NULL DEFAULT 0,
                hit INT NOT NULL DEFAULT 0,
                vote INT NOT NULL DEFAULT 0,
                total_comment INT NOT NULL DEFAULT 0,
                x VARCHAR(255) NULL, y VARCHAR(255) NULL,
                KEY headnum (headnum, arrangenum),
                KEY father (father),
                KEY ismember (ismember),
                KEY name (name),
                KEY reg_date (reg_date),
                KEY hit (hit),
                KEY vote (vote),
                KEY category (category),
                KEY ip_date (ip, reg_date)
            )$o",
            'comment' => 'CREATE TABLE ' . Db::bt($id, 'comment') . " (
                no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                parent INT NOT NULL,
                ismember INT NOT NULL DEFAULT 0,
                name VARCHAR(20) NULL,
                password VARCHAR(255) NULL,
                memo TEXT NULL,
                ip VARCHAR(45) NULL,
                reg_date INT NOT NULL DEFAULT 0,
                KEY parent (parent)
            )$o",
            'category' => 'CREATE TABLE ' . Db::bt($id, 'category') . " (
                no INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                num INT NOT NULL DEFAULT 0,
                name VARCHAR(100) NOT NULL,
                KEY name (name)
            )$o",
        ];
    }

    public static function createCore(): void
    {
        foreach (self::core() as $sql) {
            Db::pdo()->exec($sql);
        }
    }

    /** 예전 버전으로 설치한 DB 를 지금 구조로 맞춤 (bin/upgrade.php). 바뀐 내용을 돌려줌 */
    public static function upgrade(): array
    {
        $done = [];
        $core = self::core();
        $have = fn(string $t) => (bool) Db::val('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$t]);
        foreach ($core as $name => $sql) {
            if (!$have(Db::prefix() . $name)) {
                Db::pdo()->exec($sql);
                $done[] = "table $name";
            }
        }
        $col = (bool) Db::val('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',
            [Db::prefix() . 'admin_table', 'max_files']);
        if (!$col) {
            Db::pdo()->exec('ALTER TABLE ' . Db::t('admin_table') . ' ADD max_files TINYINT UNSIGNED NOT NULL DEFAULT 2 AFTER pds_ext2');
            $done[] = 'admin_table.max_files';
        }
        // 이름이 바뀐 스킨 (예전 이름 => 새 이름). 스킨 폴더가 새 이름으로만 있을 때 게시판 설정을 옮김
        foreach (['tcltk_classic' => 'classic_board', 'classic' => 'classic_board',
            'modern_dark' => 'modern_dark_board', 'tcltk_gallery' => 'classic_gallery'] as $old => $new) {
            if (!is_dir(ZB_ROOT . '/skin/' . $old) && is_dir(ZB_ROOT . '/skin/' . $new)) {
                $n = Db::exec('UPDATE ' . Db::t('admin_table') . ' SET skinname=? WHERE skinname=?', [$new, $old]);
                if ($n) $done[] = "skin $old -> $new ($n)";
            }
        }
        return $done;
    }

    public static function createBoard(string $id): void
    {
        foreach (self::board($id) as $sql) {
            Db::pdo()->exec($sql);
        }
        Db::exec('INSERT INTO ' . Db::bt($id, 'category') . " (num, name) VALUES (0, '일반')");
    }

    public static function dropBoard(string $id): void
    {
        foreach (['', 'comment', 'category'] as $k) {
            Db::pdo()->exec('DROP TABLE IF EXISTS ' . Db::bt($id, $k));
        }
        // 기존 제로보드의 division 테이블이 남아 있으면 함께 삭제
        Db::pdo()->exec('DROP TABLE IF EXISTS `' . Db::prefix() . 'division_' . $id . '`');
    }
}
