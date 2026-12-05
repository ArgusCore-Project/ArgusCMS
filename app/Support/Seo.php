<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * What search engines and link previews (Discord, social media) learn about a page, plus robots.txt and the sitemap.
 * A controller says what its page is, before it returns the view:
 *   Seo::describe('Illidari, level 110 Night Elf Demon Hunter on Argus');   // or @section('description', ...) in the view
 *   Seo::image($post->coverUrl());  Seo::article($post->published_at);  Seo::noindex();  Seo::canonical($url);
 * and a module adds its pages to the sitemap, or keeps a path out of search engines, when it starts:
 *   Seo::sitemap(fn () => [[route('forums.index'), null], ...]);            // [address, changed (date or null)]
 *   Seo::disallow('/shop');
 * The layout prints everything with Seo::head(). The owner's switches are in Admin -> Site -> Search engines and bots.
 */
class Seo
{
    /** Crawlers that collect text to train AI models. Named in robots.txt when the owner keeps them out. */
    public const AI_CRAWLERS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-Web', 'anthropic-ai', 'Google-Extended', 'CCBot', 'PerplexityBot',
        'Bytespider', 'Amazonbot', 'Applebot-Extended', 'meta-externalagent', 'FacebookBot', 'cohere-ai', 'Diffbot', 'Omgilibot', 'ImagesiftBot', 'Timpibot', 'YouBot'];

    /** Pages that are about one visitor, or lead nowhere for a search engine. */
    private const PRIVATE_ROUTES = ['login', 'register', 'register.*', 'password.*', 'account', 'account.*', 'install', 'install.*', 'forums.create'];

    private const PRIVATE_PATHS = ['/admin', '/account', '/install', '/language/', '/login', '/register', '/forgot-password', '/reset-password'];

    private static array $page = [];

    /** @var callable[] */
    private static array $sitemaps = [];

    private static array $disallowed = [];

    public static function reset(): void
    {
        self::$page = [];
        self::$sitemaps = [];
        self::$disallowed = [];
    }

    /** A new request: what the page before said about itself is forgotten (a long-running server answers many). */
    public static function newPage(): void
    {
        self::$page = [];
    }

    public static function describe(?string $text): void
    {
        if (filled($text)) {
            self::$page['description'] = $text;
        }
    }

    public static function image(?string $url): void
    {
        if (filled($url)) {
            self::$page['image'] = $url;
        }
    }

    /** The page is an article (a news post, a forum topic): link previews and search results show its dates. */
    public static function article(mixed $published = null, mixed $changed = null, ?string $author = null): void
    {
        self::$page['article'] = ['published' => $published, 'changed' => $changed, 'author' => $author];
    }

    public static function canonical(string $url): void
    {
        self::$page['canonical'] = $url;
    }

    public static function noindex(): void
    {
        self::$page['noindex'] = true;
    }

    /** Structured data (schema.org) for this page, as an array; "@context" is added. */
    public static function schema(array $data): void
    {
        self::$page['schema'][] = ['@context' => 'https://schema.org'] + $data;
    }

    public static function sitemap(callable $source): void
    {
        self::$sitemaps[] = $source;
    }

    public static function disallow(string $path): void
    {
        self::$disallowed[] = '/'.ltrim($path, '/');
    }

    /** Whether search engines may show the site at all. */
    public static function open(): bool
    {
        return (bool) Settings::get('seo.index');
    }

    /** Whether this request's page may be shown in search results. */
    public static function indexable(): bool
    {
        $request = request();
        return self::open()
            && empty(self::$page['noindex'])
            && ! $request->routeIs(...self::PRIVATE_ROUTES)
            && ! $request->filled('q')                                           // search results
            && ! ($request->routeIs('armory.*') && ! Settings::get('seo.index_armory'));
    }

    /** The picture of a link preview when a page has none: the owner's, else the theme's assets/social.jpg (or .png). */
    public static function defaultImage(): ?string
    {
        if (filled($own = Settings::get('seo.image'))) {
            // The owner's: a file uploaded in the admin panel (kept with the other uploads), or a full address
            return preg_match('#^https?://#i', $own) ? $own : url('storage/'.ltrim($own, '/'));
        }
        foreach (themes()->chain() as $theme) {
            foreach (['social.jpg', 'social.png'] as $file) {
                if (is_file($theme->path('assets/'.$file))) {
                    return themes()->asset($file, $theme);
                }
            }
        }
        return null;
    }

    /** The tags for <head>. $title and $description are the view's sections, as Blade gives them (escaped). */
    public static function head(string $title = '', string $description = ''): HtmlString
    {
        $site = (string) Settings::get('site.name');
        $title = html_entity_decode(trim($title), ENT_QUOTES) ?: $site;
        $description = self::$page['description']
            ?? (html_entity_decode(trim($description), ENT_QUOTES) ?: (Settings::get('seo.description') ?: Settings::get('site.tagline')));
        $description = mb_strimwidth(trim(preg_replace('/\s+/u', ' ', (string) $description)), 0, 300, '…');

        $page = max(1, (int) request()->query('page', 1));
        $canonical = self::$page['canonical'] ?? (url()->current().($page > 1 ? '?page='.$page : ''));
        $image = self::$page['image'] ?? self::defaultImage();
        $image = $image && ! preg_match('#^https?://#i', $image) ? url($image) : $image;
        $article = self::$page['article'] ?? null;

        $tags = [
            ['name', 'description', $description],
            ['name', 'robots', self::indexable() ? 'index, follow, max-image-preview:large' : 'noindex, nofollow'],
            ['property', 'og:site_name', $title === $site ? null : $site],   // not twice, where the page's title is the site's name
            ['property', 'og:type', $article ? 'article' : 'website'],
            ['property', 'og:title', $title],
            ['property', 'og:description', $description],
            ['property', 'og:url', $canonical],
            ['property', 'og:locale', str_contains($locale = str_replace('-', '_', app()->getLocale()), '_') ? $locale : null],   // "en_GB"; a bare "en" is no locale for it
            ['property', 'og:image', $image],
            ['name', 'twitter:card', $image ? 'summary_large_image' : 'summary'],
            ['property', 'article:published_time', self::date($article['published'] ?? null)],
            ['property', 'article:modified_time', self::date($article['changed'] ?? null)],
            ['name', 'google-site-verification', Settings::get('seo.google')],
            ['name', 'msvalidate.01', Settings::get('seo.bing')],
        ];
        $html = '<link rel="canonical" href="'.e($canonical).'">'."\n";
        foreach ($tags as [$kind, $name, $value]) {
            if (filled($value)) {
                $html .= '    <meta '.$kind.'="'.$name.'" content="'.e($value).'">'."\n";
            }
        }
        foreach (self::$page['schema'] ?? [] as $data) {
            $html .= '    <script type="application/ld+json">'.json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP).'</script>'."\n";
        }
        return new HtmlString(rtrim($html));
    }

    /** robots.txt: where search engines may go, who is kept out, and where the sitemap is. */
    public static function robots(): string
    {
        if (! self::open()) {
            return "# The owner keeps this site out of search engines.\nUser-agent: *\nDisallow: /\n";
        }
        $paths = array_merge(self::PRIVATE_PATHS, self::$disallowed, Settings::get('seo.index_armory') ? [] : ['/armory']);
        $text = "User-agent: *\n".implode('', array_map(fn ($path) => "Disallow: $path\n", array_unique($paths)));
        if (! Settings::get('seo.ai_crawlers')) {
            $text .= "\n# Crawlers that collect text to train AI models: not here.\n"
                .implode('', array_map(fn ($bot) => "User-agent: $bot\n", self::AI_CRAWLERS))."Disallow: /\n";
        }
        return $text."\nSitemap: ".url('sitemap.xml')."\n";
    }

    /** Every address of the sitemap, with the day it last changed: [[address, 'Y-m-d' or null], ...]. Kept for half an hour. */
    public static function urls(): array
    {
        if (! self::open()) {
            return [];
        }
        $build = function () {
            $urls = [[url('/'), null], [route('news.index'), null]];
            foreach (Post::published()->orderByDesc('published_at')->limit(2000)->get(['slug', 'updated_at']) as $post) {
                $urls[] = [route('news.show', $post), $post->updated_at];
            }
            foreach (Page::where('published', true)->get(['slug', 'updated_at']) as $page) {
                $urls[] = [route('page', $page), $page->updated_at];
            }
            foreach (self::$sitemaps as $source) {
                try {
                    foreach ($source() as $entry) {
                        $urls[] = is_array($entry) ? [$entry[0], $entry[1] ?? null] : [$entry, null];
                    }
                } catch (Throwable $e) {
                    report($e);   // a module's database is away: the rest of the sitemap still goes out
                }
            }
            $seen = [];
            $list = [];
            foreach (array_slice($urls, 0, 20000) as [$url, $changed]) {
                if (! isset($seen[$url])) {
                    $seen[$url] = true;
                    $list[] = [$url, $changed ? substr((string) self::date($changed), 0, 10) : null];
                }
            }
            return $list;
        };

        // Kept under the site's known address only: a request claiming another one gets its answer, and nothing is kept
        return SiteUrl::isPrimary() ? Cache::remember('seo.sitemap', now()->addMinutes(30), $build) : $build();
    }

    private static function date(mixed $when): ?string
    {
        if (blank($when)) {
            return null;
        }
        try {
            return (is_numeric($when) ? \Illuminate\Support\Carbon::createFromTimestamp((int) $when) : \Illuminate\Support\Carbon::parse($when))->toIso8601String();
        } catch (Throwable) {
            return null;
        }
    }
}
