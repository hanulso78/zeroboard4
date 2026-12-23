<?php
declare(strict_types=1);

/**
 * 예전 제로보드 4 최근 글 스킨(latest_skin/<이름>/main.html) 출력
 *
 * main.html 은 PHP 가 아닌 HTML 템플릿이고 [subject], [loop]..[/loop] 같은 약속어를 바꿔 넣습니다.
 * (약속어 설명은 latest_skin/README.TXT)
 *  - 글에서 온 값(제목, 이름, 본문 등)은 모두 이스케이프하거나 HTML 정화를 거칩니다.
 *  - 템플릿과 $title 은 사이트 운영자가 넣는 것이므로 HTML 그대로 씁니다.
 *  - EUC-KR 템플릿은 UTF-8 로 바꿔서 씁니다.
 *  - 비밀글은 나오지 않고, 목록/보기 권한이 없거나 비공개 그룹이면 아무것도 출력하지 않습니다.
 */
final class LatestSkin
{
    public static function root(): string
    {
        return ZB_ROOT . '/latest_skin';
    }

    /** "default/default_bbs" 처럼 하위 폴더까지 쓰는 이름 */
    public static function validName(string $name): bool
    {
        return (bool) preg_match('#^[A-Za-z0-9_\-]{1,60}(/[A-Za-z0-9_\-]{1,60}){0,3}$#', $name);
    }

    /** main.html 이 있는 스킨 이름 목록 */
    public static function available(): array
    {
        $out = [];
        $root = self::root();
        if (!is_dir($root)) return [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getFilename() === 'main.html') {
                $name = str_replace('\\', '/', substr(dirname($f->getPathname()), strlen($root) + 1));
                if (self::validName($name)) $out[] = $name;
            }
        }
        sort($out);
        return $out;
    }

    public static function template(string $name): ?string
    {
        if (!self::validName($name)) return null;
        $root = realpath(self::root());
        $file = $root ? realpath($root . '/' . $name . '/main.html') : false;
        if ($file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) return null;
        $s = (string) file_get_contents($file);
        if (!mb_check_encoding($s, 'UTF-8')) {
            $s = (string) mb_convert_encoding($s, 'UTF-8', 'CP949');
        }
        return $s;
    }

    /** 스킨 이미지 주소 ([dir]) */
    public static function dirUrl(string $name): string
    {
        return base_url() . '/skin.php/_latest/' . $name . '/images/';
    }

    /** 게시판 정보 (권한이 없으면 null) */
    private static function board(string $id): ?array
    {
        if (!valid_board_id($id)) return null;
        $setup = Db::row('SELECT * FROM ' . Db::t('admin_table') . ' WHERE name=?', [$id]);
        if (!$setup || Auth::level() > (int) $setup['grant_list']) return null;
        $g = Db::row('SELECT is_open FROM ' . Db::t('group_table') . ' WHERE no=?', [$setup['group_no']]);
        if ($g && (string) $g['is_open'] === '0' && !Auth::isBoardAdmin($setup)) return null;
        return ['id' => $id, 'setup' => $setup, 't' => Db::bt($id)];
    }

    /** [loop] 앞, 반복 부분, 뒤 */
    private static function split(string $tpl): array
    {
        $p = explode('[loop]', $tpl, 2);
        if (count($p) < 2) return [$tpl, '', ''];
        $q = explode('[/loop]', $p[1], 2);
        return [$p[0], $q[0], $q[1] ?? ''];
    }

    private static function missing(string $skin): string
    {
        return '<!-- latest skin not found: ' . e($skin) . ' -->';
    }

    private static function titleLink(array $b, string $title): string
    {
        return '<a href="' . e(url('list', ['id' => $b['id']])) . '">' . $title . '</a>';
    }

    /** 일반 최근 글 (예전 print_bbs). 템플릿에 [notice_...] 가 있으면 첫 글은 본문까지 보여 줌 */
    public static function bbs(string $skin, string $title, string $id, int $num = 5, int $textlen = 30, string $datetype = 'Y/m/d'): string
    {
        $tpl = self::template($skin);
        if ($tpl === null) return self::missing($skin);
        $b = self::board($id);
        if (!$b) return '';
        $num = max(1, min(50, $num));
        $rows = Db::all('SELECT * FROM ' . $b['t'] . " WHERE is_secret='0' ORDER BY no DESC LIMIT $num");
        [$head, $loop, $foot] = self::split($tpl);
        $canView = Auth::level() <= (int) $b['setup']['grant_view'];

        if (str_contains($head, '[notice_')) {
            $d = array_shift($rows);
            $memo = $subject = $date = '';
            if ($d) {
                $subject = e(cut_str((string) $d['subject'], $textlen));
                $date = e(date($datetype, (int) $d['reg_date']));
                if ($canView) {
                    $memo = Html::renderMemo((string) $d['memo'], (int) $d['use_html'], (string) $b['setup']['use_autolink'] === '1');
                    $img = '';
                    foreach (post_files(['setup' => $b['setup']], $d) as $i => $pf) {
                        $abs = Upload::absPath($pf['path']);
                        if ($abs && Upload::imageMime($pf['name'], $abs) !== null) {
                            $img .= '<img src="' . e(url('download', ['id' => $id, 'no' => $d['no'], 'f' => $i, 'inline' => 1])) . '" border=0 style="max-width:100%"><br>';
                        }
                    }
                    $memo = $img . $memo;
                }
            }
            $head = strtr($head, ['[notice_subject]' => $subject, '[notice_date]' => $date, '[notice_memo]' => $memo]);
        }

        $list = '';
        foreach ($rows as $d) {
            $subject = e(cut_str((string) $d['subject'], $textlen));
            if ($canView) {
                $subject = '<a href="' . e(url('view', ['id' => $id, 'no' => $d['no']])) . '">' . $subject . '</a>';
            }
            $list .= "\n" . strtr($loop, [
                '[name]' => e((string) $d['name']),
                '[date]' => e(date($datetype, (int) $d['reg_date'])),
                '[subject]' => $subject,
                '[comment]' => (int) $d['total_comment'] ? '[' . (int) $d['total_comment'] . ']' : '',
            ]);
        }
        return strtr($head . $list . $foot, ['[title]' => self::titleLink($b, $title), '[dir]' => e(self::dirUrl($skin)), '[memo]' => '']);
    }

    /** 사진 최근 글 (예전 print_gallery). 첨부 중 첫 이미지를 작게 보여 줌 */
    public static function gallery(string $skin, string $title, string $id, int $num = 10, int $xsize = 80, int $ysize = 80, int $xnum = 10): string
    {
        $tpl = self::template($skin);
        if ($tpl === null) return self::missing($skin);
        $b = self::board($id);
        if (!$b) return '';
        $num = max(1, min(50, $num));
        $xsize = max(10, min(600, $xsize));
        $ysize = max(10, min(600, $ysize));
        $xnum = max(1, $xnum);
        $dir = self::dirUrl($skin);
        $canView = Auth::level() <= (int) $b['setup']['grant_view'];
        $html = '';
        $i = 0;
        foreach (Db::all('SELECT * FROM ' . $b['t'] . " WHERE is_secret='0' ORDER BY no DESC LIMIT $num") as $d) {
            $src = $dir . 't.gif';
            if ($canView) {
                foreach (post_files(['setup' => $b['setup']], $d) as $fi => $pf) {
                    $abs = Upload::absPath($pf['path']);
                    if ($abs && Upload::imageMime($pf['name'], $abs) !== null) {
                        $src = url('download', ['id' => $id, 'no' => $d['no'], 'f' => $fi, 'inline' => 1]);
                        break;
                    }
                }
            }
            $img = '<img src="' . e($src) . '" border=1 style="border-color:black;object-fit:cover" width=' . $xsize . ' height=' . $ysize
                . ' alt="' . e((string) $d['subject']) . '">';
            $html .= $canView ? '<a href="' . e(url('view', ['id' => $id, 'no' => $d['no']])) . '">' . $img . '</a>' : $img;
            $html .= (++$i % $xnum === 0) ? '<br>' : '&nbsp;';
        }
        return strtr($tpl, ['[title]' => self::titleLink($b, $title), '[img]' => $html, '[dir]' => e($dir)]);
    }

    /** 설문 (예전 print_survey). 가장 최근 설문과 항목, 항목을 누르면 투표 */
    public static function survey(string $skin, string $title, string $id, int $textlen = 30): string
    {
        $tpl = self::template($skin);
        if ($tpl === null) return self::missing($skin);
        $b = self::board($id);
        if (!$b) return '';
        [$head, $loop, $foot] = self::split($tpl);
        $main = Db::row('SELECT * FROM ' . $b['t'] . " WHERE arrangenum=0 AND is_secret='0' ORDER BY headnum LIMIT 1");
        $mainSubject = $mainVote = $list = '';
        if ($main) {
            $mainSubject = '<a href="' . e(url('view', ['id' => $id, 'no' => $main['no']])) . '">' . e((string) $main['subject']) . '</a>';
            $mainVote = (int) $main['vote'] ? '[' . (int) $main['vote'] . ']' : '';
            $canVote = Auth::level() <= (int) $b['setup']['grant_view'];
            foreach (Db::all('SELECT * FROM ' . $b['t'] . ' WHERE headnum=? AND arrangenum>0 ORDER BY arrangenum', [$main['headnum']]) as $d) {
                $subject = e(cut_str((string) $d['subject'], $textlen));
                if ($canVote) {
                    $subject = '<a href="' . e(url('poll_vote', ['id' => $id, 'no' => $main['no'], 'sub_no' => $d['no'], '_csrf' => csrf_token()])) . '">' . $subject . '</a>';
                }
                $list .= "\n" . strtr($loop, ['[subject]' => $subject, '[vote]' => (int) $d['vote'] ? '[' . (int) $d['vote'] . ']' : '']);
            }
        }
        return strtr($head . $list . $foot, [
            '[title]' => self::titleLink($b, $title), '[dir]' => e(self::dirUrl($skin)),
            '[main_subject]' => $mainSubject, '[main_vote]' => $mainVote,
        ]);
    }
}
