<?php

namespace App\Support;

/**
 * The site's menus. The core fills "main" (the top navigation) and "account" (the signed-in player's side menu);
 * modules add their own entries: Menu::add('main', 'Armory', 'armory.index', 30).
 */
class Menu
{
    /** @var array<string, array<int, array>> */
    private static array $menus = [];

    /** $target is a route name, or an address starting with / or http. $show: everyone, guests, players or staff. */
    public static function add(string $menu, string $label, string $target, int $order = 50, string $show = 'everyone', ?string $icon = null): void
    {
        self::$menus[$menu][] = compact('label', 'target', 'order', 'show', 'icon');
    }

    /** The entries the visitor may see, in order, each with its address and whether it is the open page. */
    public static function items(string $menu): array
    {
        $user = auth()->user();
        $items = array_filter(self::$menus[$menu] ?? [], fn ($item) => match ($item['show']) {
            'guests'  => $user === null,
            'players' => $user !== null,
            'staff'   => (bool) $user?->isStaff(),
            default   => true,
        });
        usort($items, fn ($a, $b) => $a['order'] <=> $b['order']);

        return array_map(function ($item) {
            $isUrl = str_starts_with($item['target'], '/') || str_starts_with($item['target'], 'http');
            $item['url'] = $isUrl ? $item['target'] : (\Illuminate\Support\Facades\Route::has($item['target']) ? route($item['target']) : '#');
            $path = trim((string) parse_url($item['url'], PHP_URL_PATH), '/');
            $item['active'] = $path === '' ? request()->path() === '/' : request()->is($path, $path.'/*');
            $item['label'] = __($item['label']);
            return $item;
        }, $items);
    }

    public static function reset(): void
    {
        self::$menus = [];
    }
}
