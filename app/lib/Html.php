<?php
declare(strict_types=1);

/**
 * 본문 출력용 HTML 처리.
 *  - 허용 목록(allowlist) 기반 HTML 정화 (XSS 방지)
 *  - 일반 텍스트 → 안전한 HTML (자동 링크, 줄바꿈)
 */
final class Html
{
    /** 허용 태그 => 허용 속성 */
    public const TAGS = [
        'a' => ['href', 'target', 'name', 'title'],
        'abbr' => ['title'], 'b' => [], 'big' => [], 'blockquote' => [], 'br' => [], 'caption' => [],
        'center' => [], 'cite' => [], 'code' => [], 'col' => ['width', 'span'], 'colgroup' => ['width', 'span'],
        'dd' => [], 'del' => [], 'div' => ['align'], 'dl' => [], 'dt' => [], 'em' => [],
        'font' => ['color', 'size', 'face'],
        'h1' => ['align'], 'h2' => ['align'], 'h3' => ['align'], 'h4' => ['align'], 'h5' => ['align'], 'h6' => ['align'],
        'hr' => ['width', 'size', 'align'], 'i' => [],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'border', 'align', 'vspace', 'hspace'],
        'ins' => [], 'li' => ['value'], 'ol' => ['start', 'type'], 'p' => ['align'], 'pre' => [], 'q' => [],
        's' => [], 'small' => [], 'span' => ['title'], 'strike' => [], 'strong' => [], 'sub' => [], 'sup' => [],
        'table' => ['width', 'border', 'cellpadding', 'cellspacing', 'bgcolor', 'align'],
        'tbody' => [], 'thead' => [], 'tfoot' => [],
        'td' => ['colspan', 'rowspan', 'width', 'height', 'bgcolor', 'align', 'valign', 'nowrap'],
        'th' => ['colspan', 'rowspan', 'width', 'height', 'bgcolor', 'align', 'valign', 'nowrap'],
        'tr' => ['bgcolor', 'align', 'valign'], 'tt' => [], 'u' => [], 'ul' => ['type'],
    ];

    /** 내용까지 통째로 제거할 태그 */
    private const DROP = ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form',
        'input', 'textarea', 'select', 'option', 'button', 'meta', 'link', 'base', 'svg', 'math', 'template',
        'noscript', 'title', 'head', 'xml', 'audio', 'video', 'source', 'param'];

    /**
     * @param string[]|null $only 허용 태그를 이 목록으로 더 좁힘 (게시판의 '부분 HTML 허용' 설정)
     */
    public static function sanitize(string $html, ?array $only = null): string
    {
        if (trim($html) === '') {
            return '';
        }
        $allowed = self::TAGS;
        if ($only !== null) {
            $only = array_map('strtolower', $only);
            $allowed = array_intersect_key($allowed, array_flip($only)) + ['br' => []];
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body><div id="zb-root">' . $html . '</div></body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('zb-root');
        if (!$root) {
            return e(strip_tags($html));
        }
        self::walk($root, $allowed);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }

    private static function walk(DOMNode $node, array $allowed): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->nodeName);
                if (in_array($tag, self::DROP, true)) {
                    $node->removeChild($child);
                    continue;
                }
                self::walk($child, $allowed);
                if (!isset($allowed[$tag])) {
                    // 허용되지 않은 태그는 벗기고 내용만 남김
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                self::cleanAttrs($child, $tag, $allowed[$tag]);
            } elseif ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction
                || $child instanceof DOMCdataSection) {
                $node->removeChild($child);
            }
        }
    }

    private static function cleanAttrs(DOMElement $el, string $tag, array $attrs): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $val = trim($attr->nodeValue ?? '');
            $keep = in_array($name, $attrs, true) && self::validAttr($name, $val);
            if (!$keep) {
                $el->removeAttribute($attr->nodeName);
            }
        }
        if ($tag === 'a') {
            if ($el->hasAttribute('target')) {
                $el->setAttribute('target', '_blank');
            }
            $el->setAttribute('rel', 'nofollow noopener noreferrer');
        }
    }

    private static function validAttr(string $name, string $val): bool
    {
        switch ($name) {
            case 'href':
                return self::safeUrl($val, true);
            case 'src':
                return self::safeUrl($val, false);
            case 'color':
            case 'bgcolor':
                return (bool) preg_match('/^#?[0-9a-zA-Z]{1,20}$/', $val);
            case 'width':
            case 'height':
            case 'border':
            case 'cellpadding':
            case 'cellspacing':
            case 'vspace':
            case 'hspace':
            case 'colspan':
            case 'rowspan':
            case 'span':
            case 'start':
            case 'value':
                return (bool) preg_match('/^\d{1,4}%?$/', $val);
            case 'size':
                return (bool) preg_match('/^[+-]?\d{1,2}$/', $val);
            case 'align':
            case 'valign':
                return in_array(strtolower($val), ['left', 'right', 'center', 'justify', 'top', 'middle', 'bottom', 'absmiddle', 'baseline'], true);
            case 'target':
                return true;
            case 'type':
                return (bool) preg_match('/^[1aAiIdiscleqr]{1,6}$/', $val);
            case 'face':
                return (bool) preg_match('/^[\p{L}\p{N} ,\-_]{1,80}$/u', $val);
            default:
                return mb_strlen($val) <= 200;
        }
    }

    /** http(s), (링크의 경우) mailto, 그리고 스킴 없는 상대경로만 허용 */
    public static function safeUrl(string $url, bool $isLink): bool
    {
        $u = preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '';
        if ($u === '') {
            return false;
        }
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.\-]*):/', $u, $m)) {
            $scheme = strtolower($m[1]);
            return in_array($scheme, $isLink ? ['http', 'https', 'mailto', 'ftp'] : ['http', 'https'], true);
        }
        return true;
    }

    /** 일반 텍스트를 HTML로: 이스케이프 + (자동링크) + 줄바꿈 */
    public static function text(string $s, bool $autolink = true): string
    {
        $h = e($s);
        if ($autolink) {
            $h = self::autolink($h);
        }
        return nl2br($h, false);
    }

    /** 이미 이스케이프된 텍스트에서 URL 을 링크로 */
    public static function autolink(string $escaped): string
    {
        return preg_replace_callback(
            '~\b((?:https?|ftp)://(?:(?!&quot;|&#039;|&apos;|&lt;|&gt;)[^\s<>])+)~i',
            static fn($m) => '<a href="' . $m[1] . '" target="_blank" rel="nofollow noopener noreferrer">' . $m[1] . '</a>',
            $escaped
        ) ?? $escaped;
    }

    /**
     * 게시물 본문 출력
     *  use_html 0 = 텍스트, 1 = HTML + 자동 줄바꿈, 2 = HTML 그대로
     */
    public static function renderMemo(string $memo, int $useHtml, bool $autolink): string
    {
        if ($useHtml <= 0) {
            return self::text($memo, $autolink);
        }
        if ($useHtml === 1) {
            $memo = nl2br($memo, false);
        }
        return self::sanitize($memo);
    }

    /** 검색어 강조 (원문 기준으로 분리 후 각각 이스케이프) */
    public static function highlight(string $text, string $keyword): string
    {
        if ($keyword === '') {
            return e($text);
        }
        $parts = preg_split('/(' . preg_quote($keyword, '/') . ')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return e($text);
        }
        $out = '';
        foreach ($parts as $i => $p) {
            $out .= ($i % 2) ? '<mark>' . e($p) . '</mark>' : e($p);
        }
        return $out;
    }
}
