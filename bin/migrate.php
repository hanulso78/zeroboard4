<?php
declare(strict_types=1);

/*
 * 기존 Zeroboard 4.x DB → 새 DB (utf8mb4) 마이그레이션 (CLI 전용)
 *
 *   php bin/migrate.php --legacy-dsn="mysql:host=127.0.0.1;dbname=old_zb" --legacy-user=u --legacy-pass=p
 *        [--legacy-prefix=zetyx_] [--source-encoding=cp949|utf8] [--legacy-dir=/path/to/old/bbs]
 *
 *  - 대상 DB 는 app/config.php 의 설정을 씁니다. 대상에 같은 이름의 테이블이 있으면 중단합니다.
 *  - 기존 데이터는 바이트 그대로 읽어(SET NAMES binary) CP949(EUC-KR) → UTF-8 로 변환합니다.
 *    (EUC-KR 컬럼이든, latin1 컬럼에 EUC-KR 바이트가 들어 있는 경우든 모두 처리)
 *  - 제목/이름 등은 예전 방식(addslashes, &lt; 변환)을 풀어서 원문으로 저장합니다.
 *  - 비밀번호는 그대로 옮기며, 로그인 시 새 해시로 자동 교체됩니다.
 *  - 주민등록번호는 옮기지 않습니다(삭제).
 *  - --legacy-dir 를 주면 첨부파일(data/게시판/...)을 storage/uploads 로 복사합니다.
 *    (디스크의 파일 이름이 EUC-KR 이어도 그대로 찾아서 복사하며, 새 이름은 무작위 이름입니다)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$opt = getopt('', ['legacy-dsn:', 'legacy-user:', 'legacy-pass:', 'legacy-prefix:', 'source-encoding:', 'legacy-dir:']);
if (empty($opt['legacy-dsn'])) {
    fwrite(STDERR, "사용법: php bin/migrate.php --legacy-dsn=... --legacy-user=... --legacy-pass=... [--legacy-dir=...]\n");
    exit(1);
}
$lp = $opt['legacy-prefix'] ?? 'zetyx_';
if (!preg_match('/^[A-Za-z0-9_]{0,20}$/', $lp)) {
    fwrite(STDERR, "잘못된 --legacy-prefix\n");
    exit(1);
}
$srcEnc = strtolower($opt['source-encoding'] ?? 'cp949');
$legacyDir = isset($opt['legacy-dir']) ? rtrim($opt['legacy-dir'], '/\\') : null;
if ($legacyDir !== null && !is_dir($legacyDir)) {
    fwrite(STDERR, "--legacy-dir 디렉터리가 없습니다: $legacyDir\n");
    exit(1);
}

$src = Db::connect($opt['legacy-dsn'], $opt['legacy-user'] ?? '', $opt['legacy-pass'] ?? '', 'binary');
$stats = ['skip' => 0, 'files' => 0, 'missing_files' => 0];

/* ---------------- 변환 함수 ---------------- */

function conv(mixed $v): mixed
{
    global $srcEnc;
    if (!is_string($v)) {
        return $v;
    }
    if ($srcEnc === 'utf8' || $srcEnc === 'utf-8') {
        return mb_scrub($v, 'UTF-8');
    }
    if (preg_match('//u', $v) && !preg_match('/[\x80-\xff]/', $v)) {
        return $v; // ASCII
    }
    return mb_convert_encoding($v, 'UTF-8', 'CP949');
}

/** 예전 제로보드가 저장한 짧은 텍스트(제목, 이름 등) → 원문 */
function plain(?string $v): string
{
    $v = stripslashes((string) $v);
    return html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** 대상 테이블 컬럼 정보 */
function target_columns(string $rawTable): array
{
    $cols = [];
    foreach (Db::all('SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, CHARACTER_MAXIMUM_LENGTH, COLUMN_DEFAULT
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$rawTable]) as $c) {
        $cols[$c['COLUMN_NAME']] = $c;
    }
    return $cols;
}

/** 값을 대상 컬럼 타입에 맞게 정리 (strict 모드 대비) */
function fit(mixed $v, array $col): mixed
{
    $isInt = in_array($col['DATA_TYPE'], ['int', 'bigint', 'tinyint', 'smallint', 'mediumint'], true);
    if ($v === null || $v === '') {
        if ($col['IS_NULLABLE'] === 'YES' && $v === null) {
            return null;
        }
        if ($isInt) {
            return is_numeric($col['COLUMN_DEFAULT'] ?? null) ? (int) $col['COLUMN_DEFAULT'] : 0;
        }
        return $v === null && $col['COLUMN_DEFAULT'] !== null ? trim((string) $col['COLUMN_DEFAULT'], "'") : '';
    }
    if ($isInt) {
        return (int) $v;
    }
    $max = (int) $col['CHARACTER_MAXIMUM_LENGTH'];
    return ($max > 0 && mb_strlen((string) $v) > $max) ? mb_substr((string) $v, 0, $max) : $v;
}

/**
 * 테이블 복사 (no 기준으로 나눠서 읽음)
 * $tf(array $rawRow, array $utf8Row): ?array  -- null 이면 건너뜀
 */
function copy_table(PDO $src, string $srcTable, string $dstRaw, ?callable $tf = null, string $pk = 'no'): int
{
    global $stats;
    $cols = target_columns($dstRaw);
    $n = 0;
    $last = -PHP_INT_MAX;
    while (true) {
        $st = $src->prepare("SELECT * FROM `$srcTable` WHERE `$pk` > ? ORDER BY `$pk` LIMIT 500");
        $st->execute([$last]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            break;
        }
        Db::pdo()->beginTransaction();
        foreach ($rows as $raw) {
            $last = (int) $raw[$pk];
            $row = array_map('conv', $raw);
            if ($tf) {
                $row = $tf($raw, $row);
                if ($row === null) {
                    $stats['skip']++;
                    continue;
                }
            }
            $data = [];
            foreach ($row as $k => $v) {
                if (isset($cols[$k])) {
                    $data[$k] = fit($v, $cols[$k]);
                }
            }
            $names = implode(',', array_map(static fn($k) => "`$k`", array_keys($data)));
            $qs = implode(',', array_fill(0, count($data), '?'));
            Db::exec("INSERT INTO `$dstRaw` ($names) VALUES ($qs)", array_values($data));
            $n++;
        }
        Db::pdo()->commit();
    }
    return $n;
}

function src_has(PDO $src, string $table): bool
{
    $st = $src->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

/** 첨부파일 복사: 예전 경로(raw 바이트) → storage/uploads/u/<id>/legacy/<random> */
function copy_file(string $boardId, string $rawPath): ?string
{
    global $legacyDir, $stats;
    if ($legacyDir === null || $rawPath === '') {
        return null;
    }
    $rel = ltrim(str_replace('\\', '/', $rawPath), './');
    if (str_contains($rel, '..') || !str_starts_with($rel, 'data/')) {
        return null;
    }
    $from = $legacyDir . '/' . $rel;
    if (!is_file($from)) {
        $stats['missing_files']++;
        return null;
    }
    $new = 'u/' . $boardId . '/legacy/' . bin2hex(random_bytes(16));
    $to = Upload::dir() . '/uploads/' . $new;
    if (!is_dir(dirname($to))) {
        mkdir(dirname($to), 0750, true);
    }
    if (!copy($from, $to)) {
        $stats['missing_files']++;
        return null;
    }
    @chmod($to, 0640);
    $stats['files']++;
    return $new;
}

/* ---------------- 시작 ---------------- */

foreach (['member_table', 'group_table', 'admin_table'] as $t) {
    if (!src_has($src, $lp . $t)) {
        fwrite(STDERR, "기존 DB 에 {$lp}{$t} 테이블이 없습니다\n");
        exit(1);
    }
}
foreach (array_keys(Schema::core()) as $t) {
    if (Db::tableExists(Db::prefix() . $t)) {
        fwrite(STDERR, "대상 DB 에 이미 " . Db::prefix() . "{$t} 테이블이 있습니다. 빈 DB 나 다른 prefix 를 쓰세요.\n");
        exit(1);
    }
}

echo "공통 테이블 생성\n";
Schema::createCore();

$n = copy_table($src, $lp . 'group_table', Db::prefix() . 'group_table', static function ($raw, $r) {
    $r['name'] = plain($r['name']);
    $r['header'] = stripslashes((string) $r['header']);
    $r['footer'] = stripslashes((string) $r['footer']);
    return $r;
});
echo "그룹 {$n}개\n";

$seen = [];
$n = copy_table($src, $lp . 'member_table', Db::prefix() . 'member_table', static function ($raw, $r) use (&$seen) {
    $uid = trim((string) $r['user_id']);
    if ($uid === '' || isset($seen[strtolower($uid)])) {
        fwrite(STDERR, "  ! 중복/빈 아이디 건너뜀: no={$r['no']} id={$uid}\n");
        return null;
    }
    $seen[strtolower($uid)] = true;
    $r['user_id'] = $uid;
    foreach (['name', 'email', 'homepage', 'comment', 'job', 'hobby', 'home_address', 'office_address', 'icq', 'aol', 'msn',
                 'home_tel', 'office_tel', 'handphone'] as $k) {
        $r[$k] = plain($r[$k] ?? '');
    }
    $r['jumin'] = null;  // 주민등록번호는 옮기지 않음
    $r['password'] = (string) $raw['password'];
    return $r;
});
echo "회원 {$n}명\n";

foreach (['get_memo', 'send_memo'] as $t) {
    if (src_has($src, $lp . $t)) {
        $n = copy_table($src, $lp . $t, Db::prefix() . $t, static function ($raw, $r) {
            $r['subject'] = plain($r['subject']);
            $r['memo'] = plain(strip_tags(stripslashes((string) $r['memo'])));
            return $r;
        });
        echo "쪽지($t) {$n}개\n";
    }
}

$boards = $src->query("SELECT * FROM `{$lp}admin_table` ORDER BY no")->fetchAll(PDO::FETCH_ASSOC);
$n = copy_table($src, $lp . 'admin_table', Db::prefix() . 'admin_table', static function ($raw, $r) {
    if (!valid_board_id((string) $r['name'])) {
        fwrite(STDERR, "  ! 이름이 올바르지 않은 게시판 건너뜀: {$r['name']}\n");
        return null;
    }
    $r['title'] = plain($r['title']);
    $r['header'] = stripslashes((string) $r['header']);
    $r['footer'] = stripslashes((string) $r['footer']);
    $r['filter'] = plain($r['filter']);
    // 기존 스킨 이름 유지 (skin/ 폴더에 같은 이름의 스킨이 없으면 기본 화면으로 표시됨)
    $r['skinname'] = preg_match('/^[A-Za-z0-9_\-]{1,60}$/', (string) $r['skinname']) ? (string) $r['skinname'] : 'default';
    return $r;
});
echo "게시판 설정 {$n}개\n";

foreach ($boards as $bd) {
    $id = (string) $bd['name'];
    if (!valid_board_id($id)) {
        continue;
    }
    foreach (Schema::board($id) as $sql) {
        Db::pdo()->exec($sql);
    }
    $p = Db::prefix();
    $cnt = ['post' => 0, 'comment' => 0, 'cat' => 0];

    if (src_has($src, "{$lp}board_category_$id")) {
        $cnt['cat'] = copy_table($src, "{$lp}board_category_$id", "{$p}board_category_$id", static function ($raw, $r) {
            $r['name'] = plain($r['name']);
            return $r;
        });
    }
    if (!$cnt['cat']) {
        Db::exec("INSERT INTO `{$p}board_category_$id` (num, name) VALUES (0, '일반')");
    }

    if (src_has($src, "{$lp}board_$id")) {
        $cnt['post'] = copy_table($src, "{$lp}board_$id", "{$p}board_$id", static function ($raw, $r) use ($id) {
            foreach (['subject', 'name', 'email', 'homepage', 'sitelink1', 'sitelink2'] as $k) {
                $r[$k] = plain($r[$k] ?? '');
            }
            $memo = stripslashes((string) $r['memo']);
            $r['use_html'] = (string) max(0, min(2, (int) $r['use_html']));
            // 텍스트 모드 글은 예전에 &lt; &nbsp; 등으로 저장되었으므로 원문으로 되돌림
            $r['memo'] = $r['use_html'] === '0' ? html_entity_decode($memo, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $memo;
            $r['password'] = (string) $raw['password'];
            $r['ismember'] = (int) $r['ismember'];
            $r['islevel'] = is_numeric($r['islevel']) ? (int) $r['islevel'] : 10;
            foreach ([1, 2] as $i) {
                $r['s_file_name' . $i] = Upload::cleanName(stripslashes((string) ($r['s_file_name' . $i] ?? '')));
                $new = copy_file($id, (string) $raw['file_name' . $i]);
                if ($new !== null) {
                    $r['file_name' . $i] = $new;
                } elseif ((string) $r['file_name' . $i] !== '') {
                    // 복사 못한 파일은 예전 경로 유지 (storage/legacy/ 에 data 디렉터리를 두면 내려받기 가능)
                    $r['file_name' . $i] = (string) $r['file_name' . $i];
                }
            }
            return $r;
        });
    }

    if (src_has($src, "{$lp}board_comment_$id")) {
        $cnt['comment'] = copy_table($src, "{$lp}board_comment_$id", "{$p}board_comment_$id", static function ($raw, $r) {
            $r['name'] = plain($r['name']);
            // 예전 코멘트는 이스케이프 + 자동링크 HTML 로 저장됨 → 원문 텍스트로
            $r['memo'] = html_entity_decode(strip_tags(stripslashes((string) $r['memo'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $r['password'] = (string) $raw['password'];
            return $r;
        });
    }

    $total = (int) Db::val("SELECT COUNT(*) FROM `{$p}board_$id`");
    Db::exec('UPDATE ' . Db::t('admin_table') . ' SET total_article=? WHERE name=?', [$total, $id]);
    Db::exec("UPDATE `{$p}board_category_$id` c SET num=(SELECT COUNT(*) FROM `{$p}board_$id` b WHERE b.category=c.no)");
    echo "  [$id] 글 {$cnt['post']}, 코멘트 {$cnt['comment']}, 카테고리 {$cnt['cat']}\n";
}

// 그룹의 회원/게시판 수 다시 계산
Db::exec('UPDATE ' . Db::t('group_table') . ' g SET member_num=(SELECT COUNT(*) FROM ' . Db::t('member_table') . ' m WHERE m.group_no=g.no),
    board_num=(SELECT COUNT(*) FROM ' . Db::t('admin_table') . ' a WHERE a.group_no=g.no)');

echo "완료. 건너뜀 {$stats['skip']}건, 첨부 복사 {$stats['files']}개, 찾지 못한 첨부 {$stats['missing_files']}개\n";
