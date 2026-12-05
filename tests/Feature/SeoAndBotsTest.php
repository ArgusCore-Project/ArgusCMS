<?php

namespace Tests\Feature;

use App\Game\GameManager;
use App\Mail\ConfirmAddress;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Support\BotCheck;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\FakeDriver;
use Tests\TestCase;

class SeoAndBotsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->installed();
        app(GameManager::class)->extend('fake', fn () => new FakeDriver);
        Settings::set('game.driver', 'fake');
    }

    private function form(array $more = []): array
    {
        return $more + ['name' => 'Velen', 'email' => 'velen@example.org', 'password' => 'light-of-the-naaru-7', 'password_confirmation' => 'light-of-the-naaru-7',
            'rules' => '1', 'opened' => BotCheck::opened(time() - 10)];
    }

    public function test_robots_txt_keeps_private_pages_and_ai_crawlers_out_and_names_the_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin')->assertSee('Disallow: /account')->assertSee('User-agent: GPTBot')->assertSee('Sitemap: '.url('sitemap.xml'))
            ->assertDontSee('Disallow: /armory');
    }

    public function test_robots_txt_follows_the_owners_switches(): void
    {
        Settings::set(['seo.ai_crawlers' => true, 'seo.index_armory' => false]);
        $this->get('/robots.txt')->assertDontSee('GPTBot')->assertSee('Disallow: /armory');

        Settings::set('seo.index', false);
        $this->get('/robots.txt')->assertSee("User-agent: *\nDisallow: /\n", false)->assertDontSee('Sitemap');
        $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>', false);
    }

    public function test_the_sitemap_lists_what_is_published(): void
    {
        $post = Post::create(['title' => 'Antorus opens', 'body' => 'x', 'published_at' => now()->subHour()]);
        $draft = Post::create(['title' => 'Not yet', 'body' => 'x']);
        Page::create(['slug' => 'connect', 'title' => 'How to connect', 'body' => 'x', 'published' => true]);
        Page::create(['slug' => 'hidden', 'title' => 'Hidden', 'body' => 'x', 'published' => false]);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.url('/').'</loc>', false)->assertSee('<loc>'.route('news.show', $post).'</loc>', false)->assertSee('/page/connect</loc>', false)
            ->assertDontSee($draft->slug)->assertDontSee('/page/hidden');
    }

    public function test_a_news_post_tells_search_engines_and_link_previews_what_it_is(): void
    {
        $post = Post::create(['title' => 'Antorus "opens" & more', 'body' => 'The **raid** is live tonight.', 'published_at' => now()->subHour()]);

        $this->get('/news/'.$post->slug)->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('news.show', $post).'">', false)
            ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:title" content="Antorus &quot;opens&quot; &amp; more">', false)
            ->assertSee('<meta name="description" content="The raid is live tonight.">', false)
            ->assertSee('article:published_time', false)
            ->assertSee('"@type":"NewsArticle"', false);
    }

    public function test_a_draft_and_the_sign_in_pages_ask_not_to_be_listed(): void
    {
        $draft = Post::create(['title' => 'Soon', 'body' => 'x']);
        $this->actingAs(User::factory()->create(['rank' => User::ADMIN]))->get('/news/'.$draft->slug)->assertSee('noindex, nofollow', false);
        auth()->logout();

        $this->get('/login')->assertSee('noindex, nofollow', false);
        $this->get('/register')->assertSee('noindex, nofollow', false);
        $this->get('/')->assertSee('index, follow', false)->assertSee('"@type":"WebSite"', false);
    }

    public function test_the_start_page_names_the_site_once_and_shows_the_owners_picture(): void
    {
        // A name of its own: the tests run next to a site's real uploads and must not touch them
        $file = 'seo/test-'.bin2hex(random_bytes(6)).'.jpg';
        Settings::set(['site.name' => 'Argus Reborn', 'seo.image' => $file]);
        @mkdir(storage_path('app/public/seo'), 0777, true);
        file_put_contents(storage_path('app/public/'.$file), 'jpg');
        try {
            $this->get('/')->assertOk()->assertSee('<meta property="og:title" content="Argus Reborn">', false)->assertDontSee('og:site_name', false)
                ->assertSee('<meta property="og:image" content="'.url('storage/'.$file).'">', false);
            $this->get('/storage/'.$file)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->get('/storage/seo/../../../.env')->assertNotFound();
            $this->get('/login')->assertSee('og:site_name', false);
        } finally {
            @unlink(storage_path('app/public/'.$file));
        }
    }

    public function test_the_sign_up_form_carries_the_bot_check(): void
    {
        $this->get('/register')->assertOk()->assertSee('name="'.BotCheck::TRAP.'"', false)->assertSee('name="'.BotCheck::OPENED.'"', false);
    }

    public function test_a_program_that_fills_in_every_field_gets_no_account(): void
    {
        $this->post('/register', $this->form([BotCheck::TRAP => 'https://spam.example']))->assertSessionHasErrors('bot');
        $this->assertSame(0, User::count());
    }

    public function test_a_form_sent_at_once_or_without_its_time_gets_no_account(): void
    {
        $this->post('/register', $this->form(['opened' => BotCheck::opened()]))->assertSessionHasErrors('bot');
        $this->post('/register', $this->form(['opened' => 'made-up']))->assertSessionHasErrors('bot');
        $this->post('/register', collect($this->form())->except('opened')->all())->assertSessionHasErrors('bot');
        $this->assertSame(0, User::count());

        $this->post('/register', $this->form())->assertRedirect(route('account'));
        $this->assertSame(1, User::count());
    }

    public function test_an_address_makes_only_so_many_accounts_a_day(): void
    {
        Settings::set('bots.accounts_per_day', 1);
        $this->post('/register', $this->form())->assertRedirect(route('account'));
        auth()->logout();

        $this->post('/register', $this->form(['name' => 'Second', 'email' => 'second@example.org']))->assertSessionHasErrors('bot');
        $this->assertSame(1, User::count());

        Settings::set('bots.accounts_per_day', 0);   // no limit
        $this->post('/register', $this->form(['name' => 'Second', 'email' => 'second@example.org']))->assertRedirect(route('account'));
        $this->assertSame(2, User::count());
    }

    public function test_with_confirmation_the_account_is_made_by_the_link_in_the_mail(): void
    {
        Mail::fake();
        Settings::set('site.confirm_email', true);

        $this->post('/register', $this->form())->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertSame(0, User::count());
        $this->assertGuest();

        $link = null;
        Mail::assertSent(ConfirmAddress::class, function (ConfirmAddress $mail) use (&$link) {
            $link = $mail->link;
            return $mail->hasTo('velen@example.org');
        });

        $this->get($link)->assertRedirect(route('account'));
        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'velen@example.org')->value('game_account_id'));

        auth()->logout();
        $this->get($link)->assertRedirect(route('login'))->assertSessionHasErrors('email');   // a link works once
        $this->assertSame(1, User::count());
    }

    public function test_a_made_up_confirmation_link_makes_nothing(): void
    {
        Settings::set('site.confirm_email', true);
        $this->get('/register/confirm/'.str_repeat('a', 56))->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }
}
