<?php
declare(strict_types=1);

/** 아주 단순한 PHP 템플릿 렌더러. 템플릿 안에서는 출력 시 항상 e() 를 사용합니다. */
final class View
{
    public static function fetch(string $tpl, array $vars = []): string
    {
        if (!preg_match('#^[a-z0-9_/]+$#', $tpl)) {
            throw new InvalidArgumentException('bad template');
        }
        $file = ZB_APP . '/views/' . $tpl . '.php';
        $render = static function (string $__file, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            try {
                include $__file;
                return (string) ob_get_clean();
            } catch (Throwable $t) {
                ob_end_clean();
                throw $t;
            }
        };
        return $render($file, $vars);
    }

    /** 레이아웃을 씌워 출력 */
    public static function page(string $tpl, array $vars = []): void
    {
        $vars['content'] = self::fetch($tpl, $vars);
        echo self::fetch('layout', $vars);
    }
}
