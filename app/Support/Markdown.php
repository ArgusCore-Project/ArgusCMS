<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\Text;
use Throwable;

/**
 * Text people write is Markdown; HTML in it is dropped, never trusted, and links can only be http(s) or mailto.
 *   html()      what the team writes (news, pages): pictures allowed.
 *   userHtml()  what players write (comments, forum posts): a picture becomes a link, since a picture is fetched by
 *               every reader's browser and tells its host who reads the page; links to other sites are marked so
 *               search engines give them no weight (nothing to gain for spam) and open without a way back to the site.
 * Both stop at a nesting depth nobody types by hand: thousands of nested quotes are a way to keep the server busy.
 */
class Markdown
{
    private const LIMITS = ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 12, 'max_delimiters_per_line' => 200];

    private static ?MarkdownConverter $forPlayers = null;

    public static function html(?string $text): HtmlString
    {
        return new HtmlString(Str::markdown((string) $text, self::LIMITS));
    }

    public static function userHtml(?string $text): HtmlString
    {
        if (self::$forPlayers === null) {
            $environment = new Environment(self::LIMITS + ['external_link' => [
                'internal_hosts' => array_values(array_unique(array_filter([parse_url(SiteUrl::root(), PHP_URL_HOST), ...array_map(fn ($h) => explode(':', $h)[0], SiteUrl::hosts())]))),
                'open_in_new_window' => true, 'nofollow' => 'external', 'noopener' => 'external', 'noreferrer' => 'external',
            ]]);
            $environment->addExtension(new CommonMarkCoreExtension);
            $environment->addExtension(new GithubFlavoredMarkdownExtension);
            $environment->addExtension(new ExternalLinkExtension);
            // Before the links are marked (that listener runs at -50): each picture becomes a link to it
            $environment->addEventListener(DocumentParsedEvent::class, function (DocumentParsedEvent $event) {
                $images = [];
                foreach ($event->getDocument()->iterator() as $node) {
                    if ($node instanceof Image) {
                        $images[] = $node;
                    }
                }
                foreach ($images as $image) {
                    $link = new Link($image->getUrl(), null, $image->getTitle());
                    $children = iterator_to_array($image->children());
                    foreach ($children as $child) {
                        $link->appendChild($child);
                    }
                    if (! $children) {
                        $link->appendChild(new Text($image->getUrl()));
                    }
                    $image->replaceWith($link);
                }
            }, 10);
            self::$forPlayers = new MarkdownConverter($environment);
        }
        try {
            return new HtmlString(self::$forPlayers->convert((string) $text)->getContent());
        } catch (Throwable $e) {
            report($e);
            return new HtmlString(nl2br(e((string) $text)));   // shown as plain text rather than not at all
        }
    }

    public static function plain(?string $text, int $limit = 180): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) self::html($text)))), $limit);
    }
}
