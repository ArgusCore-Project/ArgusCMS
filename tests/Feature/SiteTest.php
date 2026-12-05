<?php

namespace Tests\Feature;

use App\Game\GameManager;
use App\Game\Data\Character;
use App\Models\Page;
use App\Models\Post;
use App\Models\Realm;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeDriver;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    private FakeDriver $server;

    protected function setUp(): void
    {
        parent::setUp();
        $this->installed();
        $this->server = new FakeDriver;
        app(GameManager::class)->extend('fake', fn () => $this->server);
        Settings::set('game.driver', 'fake');
    }

    public function test_before_setup_every_page_leads_to_the_wizard(): void
    {
        @unlink(\App\Support\Install::marker());
        $this->get('/')->assertRedirect('/install');
        $this->get('/news')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('Set up your site');
    }

    public function test_after_setup_the_wizard_is_gone(): void
    {
        $this->get('/install')->assertNotFound();
    }

    public function test_the_start_page_shows_news_and_realms(): void
    {
        Post::create(['title' => 'Antorus opens', 'body' => 'The **raid** is live.', 'published_at' => now()->subHour()]);
        Post::create(['title' => 'A draft', 'body' => 'Not yet.']);
        Realm::create(['name' => 'Argus', 'driver' => 'fake', 'address' => '127.0.0.1', 'port' => 1]);

        $this->get('/')->assertOk()->assertSee('Antorus opens')->assertDontSee('A draft')->assertSee('Argus')->assertSee('Offline');
    }

    public function test_a_post_renders_markdown_and_drops_html(): void
    {
        $post = Post::create(['title' => 'Patch', 'body' => "Hello **world** <script>alert(1)</script>", 'published_at' => now()->subHour()]);
        $this->get('/news/'.$post->slug)->assertOk()->assertSee('<strong>world</strong>', false)->assertDontSee('<script>alert', false);
    }

    public function test_a_draft_is_for_the_team_only(): void
    {
        $post = Post::create(['title' => 'Soon', 'body' => 'x']);
        $this->get('/news/'.$post->slug)->assertNotFound();
        $this->actingAs(User::factory()->create(['rank' => User::ADMIN]))->get('/news/'.$post->slug)->assertOk();
    }

    public function test_a_page_fills_in_the_portal_address(): void
    {
        Settings::set('site.realmlist', 'logon.example.org');
        Page::create(['slug' => 'connect', 'title' => 'How to connect', 'body' => 'SET portal "{realmlist}"', 'in_menu' => true]);
        $this->get('/page/connect')->assertOk()->assertSee('logon.example.org');
    }

    public function test_registering_makes_the_website_and_the_game_account(): void
    {
        $this->post('/register', ['name' => 'Velen', 'email' => 'Velen@Example.org', 'password' => 'light-of-the-naaru-7', 'password_confirmation' => 'light-of-the-naaru-7', 'rules' => '1', 'opened' => \App\Support\BotCheck::opened(time() - 10)])
            ->assertRedirect('/account');

        $user = User::where('email', 'velen@example.org')->firstOrFail();
        $this->assertSame(1, $user->game_account_id);
        $this->assertTrue($this->server->verify('velen@example.org', 'light-of-the-naaru-7'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registering_is_refused_while_the_game_database_is_away(): void
    {
        $this->server->down = true;
        $this->post('/register', ['name' => 'Velen', 'email' => 'velen@example.org', 'password' => 'light-of-the-naaru-7', 'password_confirmation' => 'light-of-the-naaru-7', 'rules' => '1', 'opened' => \App\Support\BotCheck::opened(time() - 10)])
            ->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }

    public function test_a_player_from_before_the_website_signs_in_with_the_game_login(): void
    {
        $this->server->create('illidan@example.org', 'you-are-not-prepared');

        $this->post('/login', ['email' => 'illidan@example.org', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());

        $this->post('/login', ['email' => 'illidan@example.org', 'password' => 'you-are-not-prepared'])->assertRedirect('/account');
        $this->assertSame('illidan', User::firstOrFail()->name);
    }

    public function test_a_new_password_reaches_the_game(): void
    {
        $this->post('/register', ['name' => 'Velen', 'email' => 'velen@example.org', 'password' => 'light-of-the-naaru-7', 'password_confirmation' => 'light-of-the-naaru-7', 'rules' => '1', 'opened' => \App\Support\BotCheck::opened(time() - 10)]);
        $this->post('/account/password', ['current' => 'wrong', 'password' => 'a-new-password-7', 'password_confirmation' => 'a-new-password-7'])->assertSessionHasErrors('current');
        $this->post('/account/password', ['current' => 'light-of-the-naaru-7', 'password' => 'a-new-password-7', 'password_confirmation' => 'a-new-password-7'])->assertSessionHasNoErrors();

        $this->assertTrue($this->server->verify('velen@example.org', 'a-new-password-7'));
        $this->post('/logout');
        $this->post('/login', ['email' => 'velen@example.org', 'password' => 'a-new-password-7'])->assertRedirect('/account');
    }

    public function test_the_account_page_lists_the_characters(): void
    {
        Realm::create(['name' => 'Argus', 'driver' => 'fake', 'address' => '127.0.0.1', 'port' => 1]);
        $account = $this->server->create('velen@example.org', 'x');
        $this->server->characters[] = new Character(guid: 7, name: 'Prophet', race: 11, class: 5, gender: 0, level: 110, accountId: 10);
        $user = User::factory()->create(['email' => 'velen@example.org', 'game_account_id' => $account->id]);

        $this->actingAs($user)->get('/account')->assertOk()->assertSee('Prophet')->assertSee('Draenei')->assertSee('Priest');
    }

    public function test_comments_can_be_written_and_removed(): void
    {
        $post = Post::create(['title' => 'Patch', 'body' => 'x', 'published_at' => now()->subHour()]);
        $user = User::factory()->create();
        $this->post('/news/'.$post->slug.'/comments', ['body' => 'First'])->assertRedirect('/login');
        $this->actingAs($user)->post('/news/'.$post->slug.'/comments', ['body' => 'Good news'])->assertSessionHasNoErrors();
        $this->get('/news/'.$post->slug)->assertSee('Good news');

        $other = User::factory()->create();
        $comment = $post->comments()->first();
        $this->actingAs($other)->delete('/comments/'.$comment->id)->assertForbidden();
        $this->actingAs(User::factory()->create(['rank' => User::MODERATOR]))->delete('/comments/'.$comment->id);
        $this->get('/news/'.$post->slug)->assertDontSee('Good news');
    }

    public function test_only_administrators_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create(['rank' => User::ADMIN]))->get('/admin')->assertOk();
        $owner = User::factory()->create(['rank' => User::OWNER]);
        foreach (['/admin/posts', '/admin/site-pages', '/admin/users', '/admin/realms', '/admin/site-settings', '/admin/modules', '/admin/themes'] as $page) {
            $this->actingAs($owner)->get($page)->assertOk();
        }
        $this->actingAs(User::factory()->create(['rank' => User::ADMIN]))->get('/admin/modules')->assertForbidden();
    }
}
