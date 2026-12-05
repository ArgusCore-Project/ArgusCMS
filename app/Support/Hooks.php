<?php

namespace App\Support;

use Illuminate\Support\Facades\View;

/**
 * Named places in the pages where a module (or a theme) adds something, without editing a view:
 *   Hooks::add('home.side', 'forums::widgets.latest');        // a view
 *   Hooks::add('account.sections', fn () => view(...), 20);   // or anything that renders
 * and in a view: @hook('home.side'). The places the core offers are listed in docs/modules.md.
 */
class Hooks
{
    /** @var array<string, array<int, array{0: int, 1: string|callable}>> */
    private static array $places = [];

    public static function add(string $place, string|callable $content, int $order = 50): void
    {
        self::$places[$place][] = [$order, $content];
    }

    public static function has(string $place): bool
    {
        return ! empty(self::$places[$place]);
    }

    public static function render(string $place, array $data = []): string
    {
        $items = self::$places[$place] ?? [];
        usort($items, fn ($a, $b) => $a[0] <=> $b[0]);
        $html = '';
        foreach ($items as [, $content]) {
            $out = is_string($content) ? View::make($content, $data) : $content($data);
            $html .= (string) (is_object($out) && method_exists($out, 'render') ? $out->render() : $out);
        }
        return $html;
    }

    public static function reset(): void
    {
        self::$places = [];
    }
}
