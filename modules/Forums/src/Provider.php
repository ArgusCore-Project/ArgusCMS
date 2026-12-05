<?php

namespace Modules\Forums;

use App\Modules\ModuleServiceProvider;
use App\Support\Hooks;
use App\Support\Menu;
use App\Support\Seo;
use Modules\Forums\Models\Board;
use Modules\Forums\Models\Topic;

class Provider extends ModuleServiceProvider
{
    protected function start(): void
    {
        Menu::add('main', 'Forums', 'forums.index', 40);
        Hooks::add('home.side', 'forums::partials.latest', 20);
        // Boards and topics, for search engines
        Seo::sitemap(function () {
            $urls = [[route('forums.index'), null]];
            foreach (Board::get(['id', 'updated_at']) as $board) {
                $urls[] = [route('forums.board', $board), null];
            }
            foreach (Topic::orderByDesc('last_post_at')->limit(3000)->get(['id', 'last_post_at']) as $topic) {
                $urls[] = [route('forums.topic', $topic), $topic->last_post_at];
            }
            return $urls;
        });
    }
}
