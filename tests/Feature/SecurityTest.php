<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\UserResource;
use App\Game\Data\Character;
use App\Models\Post;
use App\Models\User;
use App\Support\Markdown;
use App\Support\PackageZip;
use App\Support\Settings;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Forums\Models\Board;
use Modules\Forums\Models\Post as ForumPost;
use Modules\GameAdmin\Filament\Pages\ServerConsole;
use Modules\VoteShop\Models\ShopItem;
use Modules\VoteShop\Models\ShopOrder;
use Modules\VoteShop\Models\VoteSite;
use Modules\VoteShop\Points;
use Tests\ModuleTestCase;
use ZipArchive;

/**
 * What must not be possible. Each test is one boundary from SECURITY_AUDIT_REPORT.md (its finding is named in the
 * test's comment); they are written to fail when the boundary is open.
 */
class SecurityTest extends ModuleTestCase
{
    private function user(int $rank = User::PLAYER, array $more = []): User
    {
        return User::factory()->create(['rank' => $rank] + $more);
    }

    // -- Who may do what (AC-01, AC-02, AC-03)

    public function test_each_rank_reaches_only_its_own_part_of_the_admin_panel(): void
    {
        $ownerOnly = ['/admin/site-settings', '/admin/modules', '/admin/themes', '/admin/search-and-bots', '/admin/server-console', '/admin/realms', '/admin/shop-items'];
        $admin = ['/admin', '/admin/posts', '/admin/site-pages', '/admin/users', '/admin/boards', '/admin/vote-sites', '/admin/shop-orders', '/admin/point-entries', '/admin/bans', '/admin/online-players'];

        foreach ([...$ownerOnly, ...$admin] as $page) {
            $this->get($page)->assertRedirect('/admin/login');
            auth()->logout();
            $this->actingAs($this->user(User::PLAYER))->get($page)->assertForbidden();
            $this->actingAs($this->user(User::MODERATOR))->get($page)->assertForbidden();
            auth()->logout();
        }
        $administrator = $this->user(User::ADMIN);
        foreach ($admin as $page) {
            $this->actingAs($administrator)->get($page)->assertOk();
        }
        foreach ($ownerOnly as $page) {
            $this->actingAs($administrator)->get($page)->assertForbidden();
        }
        $owner = $this->user(User::OWNER);
        foreach ([...$ownerOnly, ...$admin] as $page) {
            $this->actingAs($owner)->get($page)->assertOk();
        }
    }

    public function test_a_muted_administrator_is_out_of_the_panel(): void
    {
        $this->actingAs($this->user(User::ADMIN, ['banned_until' => now()->addDay()]))->get('/admin')->assertForbidden();
    }

    public function test_an_administrator_cannot_touch_the_owner_or_give_ranks(): void
    {
        $owner = $this->user(User::OWNER, ['name' => 'TheOwner']);
        $admin = $this->user(User::ADMIN);
        $peer = $this->user(User::ADMIN);
        $player = $this->user(User::PLAYER, ['name' => 'Someone']);

        $this->actingAs($admin);
        $this->assertFalse(UserResource::canEdit($owner), 'an administrator edits the owner');
        $this->assertFalse(UserResource::canEdit($peer), 'an administrator edits another administrator');
        $this->assertTrue(UserResource::canEdit($player));

        // Whatever the form sends: a rank is not theirs to give, and nobody above or beside them is muted
        Livewire::actingAs($admin)->test(ManageUsers::class)
            ->callTableAction('edit', $player, data: ['name' => 'Someone', 'rank' => User::OWNER]);
        $this->assertSame(User::PLAYER, $player->fresh()->rank);

        $admin->update(['rank' => User::OWNER]);
        $this->assertSame(User::ADMIN, $admin->fresh()->rank, 'an administrator made themselves owner');
        $owner->update(['banned_until' => now()->addYear()]);
        $this->assertNull($owner->fresh()->banned_until, 'an administrator locked the owner out');

        $this->actingAs($this->user(User::OWNER));
        $this->assertTrue(UserResource::canEdit($peer));
        $peer->update(['rank' => User::MODERATOR]);
        $this->assertSame(User::MODERATOR, $peer->fresh()->rank);
    }

    public function test_registering_cannot_set_a_rank_or_another_game_account(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.org', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'rules' => '1',
            'opened' => \App\Support\BotCheck::opened(time() - 10),
            'rank' => User::OWNER, 'game_account_id' => 1, 'banned_until' => null, 'id' => 1,
        ])->assertRedirect('/account');
        $made = User::where('email', 'sneaky@example.org')->firstOrFail();
        $this->assertSame(User::PLAYER, (int) $made->rank);
        $this->assertNotSame(1, $made->game_account_id);
    }

    public function test_players_remove_only_what_they_wrote(): void
    {
        $board = Board::create(['name' => 'General']);
        $this->actingAs($this->player)->post("/forums/board/{$board->id}/new", ['title' => 'A topic', 'body' => 'first']);
        $topic = $board->topics()->firstOrFail();
        $this->actingAs($this->player)->post("/forums/topic/{$topic->id}/reply", ['body' => 'a reply']);
        $reply = ForumPost::orderByDesc('id')->firstOrFail();

        $other = $this->user();
        $this->actingAs($other)->delete("/forums/post/{$reply->id}")->assertForbidden();
        foreach (['pin', 'lock', 'delete'] as $what) {
            $this->actingAs($other)->post("/forums/topic/{$topic->id}/$what")->assertForbidden();
        }
        $this->assertNull($reply->fresh()->hidden_at);
        $this->assertNotNull($topic->fresh());
    }

    // -- Signing in (AU-01 .. AU-04)

    public function test_a_password_link_never_carries_the_address_a_request_claims(): void
    {
        config(['app.url' => 'https://play.example']);
        Notification::fake();
        $this->post('http://evil.example/forgot-password', ['email' => $this->player->email]);

        Notification::assertSentTo($this->player, ResetPassword::class, function (ResetPassword $mail) {
            $link = $mail->toMail($this->player)->actionUrl;
            $this->assertStringStartsWith('https://play.example/reset-password/', $link);
            $this->assertStringNotContainsString('evil.example', $link);
            return true;
        });
    }

    public function test_the_sitemap_is_not_kept_for_an_address_the_site_does_not_know(): void
    {
        config(['app.url' => 'https://play.example']);
        Post::create(['title' => 'Patch', 'body' => 'x', 'published_at' => now()->subHour()]);
        $this->get('http://evil.example/sitemap.xml')->assertOk();
        $this->get('https://play.example/sitemap.xml')->assertOk()->assertSee('https://play.example/news/patch', false)->assertDontSee('evil.example');
    }

    public function test_a_new_password_ends_the_sessions_signed_in_with_the_old_one(): void
    {
        $user = $this->user(User::PLAYER, ['password' => 'the-old-password']);
        $this->post('/login', ['email' => $user->email, 'password' => 'the-old-password'])->assertRedirect('/account');
        $this->get('/account')->assertOk();

        // Somewhere else the password is changed (the link from a "forgot password" mail)
        User::find($user->id)->forceFill(['password' => Hash::make('a-new-password')])->save();
        $this->app['auth']->forgetGuards();

        $this->get('/account')->assertRedirect('/login');
    }

    public function test_signing_in_gives_a_new_session_and_signing_out_ends_it(): void
    {
        $user = $this->user(User::PLAYER, ['password' => 'the-right-password']);
        $this->get('/login');
        $before = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'the-right-password'])->assertRedirect('/account');
        $this->assertNotSame($before, session()->getId());

        $this->post('/logout')->assertRedirect('/');
        $this->app['auth']->forgetGuards();
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_wrong_passwords_for_one_account_stop_being_tried_whatever_address_they_come_from(): void
    {
        $user = $this->user(User::PLAYER, ['password' => 'the-right-password']);
        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.1.0.$i"])->post('/login', ['email' => $user->email, 'password' => "guess-$i"])->assertSessionHasErrors('email');
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.1'])->post('/login', ['email' => $user->email, 'password' => 'the-right-password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.1'])->post('/login', ['email' => $user->email, 'password' => 'the-right-password'])->assertRedirect('/account');
    }

    public function test_one_address_tries_only_so_often_and_a_forwarded_header_does_not_change_that(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $this->withHeaders(['X-Forwarded-For' => "203.0.113.$i"])->post('/login', ['email' => "nobody$i@example.org", 'password' => 'x'])->assertStatus(302);
        }
        $this->withHeaders(['X-Forwarded-For' => '203.0.113.99'])->post('/login', ['email' => 'nobody@example.org', 'password' => 'x'])->assertStatus(429);
    }

    // -- What the browser is told (HD-01)

    public function test_pages_carry_the_headers_that_keep_other_sites_and_scripts_out(): void
    {
        $page = $this->get('/')->assertOk();
        $policy = (string) $page->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $policy);
        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringContainsString("frame-ancestors 'self'", $policy);
        $this->assertStringNotContainsString('unsafe-eval', $policy);
        $page->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($page->headers->get('Permissions-Policy'));
        $this->assertNull($page->headers->get('Strict-Transport-Security'), 'not over plain http');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');

        // The admin panel's own scripts need more room; it still may not be framed
        $admin = $this->get('/admin/login')->assertOk();
        $admin->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $admin->headers->get('Content-Security-Policy'));
    }

    public function test_the_admin_panel_asks_no_other_site_for_anything(): void
    {
        $page = $this->actingAs($this->user(User::OWNER, ['name' => 'Kil']))->get('/admin')->assertOk()->getContent();
        preg_match_all('#(?:src|href)="(https?:)?//([^"/]+)#', $page, $found);
        $this->assertSame([], array_values(array_diff(array_unique($found[2]), ['localhost'])), 'the panel loads something from another site');
    }

    // -- Files (FS-01 .. FS-03)

    public function test_only_files_of_known_kinds_inside_their_folder_are_handed_out(): void
    {
        @mkdir(storage_path('app/public/sec'), 0777, true);
        $name = 'sec/t'.bin2hex(random_bytes(5));
        file_put_contents(storage_path("app/public/$name.php"), '<?php echo 1;');
        file_put_contents(storage_path("app/public/$name.svg"), '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        try {
            foreach ([
                '/storage/../.env', '/storage/..%2f..%2f.env', '/storage/%2e%2e/%2e%2e/.env', "/storage/$name.php", '/storage/.gitignore',
                '/theme/argus/../theme.json', '/theme/argus/..%2ftheme.json', '/theme/argus/theme.json', '/theme/nope/argus.css',
                '/module/forums/assets/../module.json', '/module/forums/assets/..%2fsrc%2fProvider.php',
            ] as $address) {
                $this->assertContains($this->get($address)->getStatusCode(), [404, 400], $address);
            }
            // A picture that carries a script is handed out so that the script cannot run
            $svg = $this->get("/storage/$name.svg")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('sandbox', (string) $svg->headers->get('Content-Security-Policy'));
        } finally {
            @unlink(storage_path("app/public/$name.php"));
            @unlink(storage_path("app/public/$name.svg"));
        }
    }

    public function test_an_archive_cannot_write_outside_its_folder(): void
    {
        $work = storage_path('framework/testing/zip-'.bin2hex(random_bytes(4)));
        @mkdir("$work/root", 0777, true);
        $zip = new ZipArchive;
        $zip->open("$work/evil.zip", ZipArchive::CREATE);
        $zip->addFromString('pack/theme.json', json_encode(['slug' => 'evil-pack', 'name' => 'Evil']));
        $zip->addFromString('pack/assets/ok.css', 'body{}');
        $zip->addFromString('pack/../outside.php', '<?php');
        $zip->addFromString('pack/a/../../outside2.php', '<?php');
        $zip->addFromString('pack//etc/outside3.php', '<?php');
        $zip->addFromString('pack/a\\..\\..\\outside4.php', '<?php');
        $zip->addFromString('other/outside5.php', '<?php');
        $zip->close();
        try {
            PackageZip::install("$work/evil.zip", "$work/root", 'theme.json');
            $this->assertFileExists("$work/root/evil-pack/assets/ok.css");
            $found = collect(File::allFiles($work))->map(fn ($f) => $f->getFilename())->all();
            foreach (['outside.php', 'outside2.php', 'outside4.php', 'outside5.php'] as $name) {
                $this->assertNotContains($name, $found);
            }
            $this->assertSame([], glob("$work/*.php") ?: []);
            $this->assertSame([], glob("$work/root/*.php") ?: []);
        } finally {
            File::deleteDirectory($work);
        }
    }

    public function test_an_archive_that_unpacks_to_far_more_than_it_weighs_is_refused(): void
    {
        $work = storage_path('framework/testing/zip-'.bin2hex(random_bytes(4)));
        @mkdir("$work/root", 0777, true);
        $zip = new ZipArchive;
        $zip->open("$work/bomb.zip", ZipArchive::CREATE);
        $zip->addFromString('theme.json', json_encode(['slug' => 'bomb', 'name' => 'Bomb']));
        for ($i = 0; $i < PackageZip::MAX_FILES + 5; $i++) {
            $zip->addFromString("assets/f$i.txt", 'x');
        }
        $zip->close();
        try {
            $this->expectException(\RuntimeException::class);
            PackageZip::install("$work/bomb.zip", "$work/root", 'theme.json');
        } finally {
            $this->assertDirectoryDoesNotExist("$work/root/bomb");
            File::deleteDirectory($work);
        }
    }

    public function test_the_setup_wizard_stays_closed_once_the_site_is_set_up(): void
    {
        $this->get('/install')->assertNotFound();
        $this->get('/install/back/welcome')->assertNotFound();
        foreach (['welcome', 'database', 'game', 'owner', 'modules'] as $step) {
            $this->withSession(['install.step' => $step, 'install.data' => ['owner' => ['site' => 'x', 'name' => 'Taker', 'email' => 'taker@example.org', 'password' => 'x']]])
                ->post("/install/$step", ['theme' => 'argus', 'driver' => 'sqlite'])->assertNotFound();
        }
        $this->assertSame(0, User::where('email', 'taker@example.org')->count());
    }

    // -- What people write (XS-01, XS-02)

    public function test_what_players_write_cannot_carry_scripts_trackers_or_search_engine_bait(): void
    {
        $board = Board::create(['name' => 'General']);
        $body = "Hello <script>alert(1)</script> <img src=x onerror=alert(2)>\n\n[click](javascript:alert(3)) [data](data:text/html;base64,PHNjcmlwdD4=)\n\n"
            ."![a picture](https://tracker.example/pixel.png)\n\n[my site](https://spam.example/buy)\n\n<iframe src=\"https://evil.example\"></iframe>";
        $this->actingAs($this->player)->post("/forums/board/{$board->id}/new", ['title' => '<b>bold</b> "title"', 'body' => $body])->assertRedirect();
        $page = $this->get('/forums/topic/'.$board->topics()->firstOrFail()->id)->assertOk();

        foreach (['<script>alert', '<img src=x', 'onerror=', 'href="javascript:', 'href="data:', '<iframe', '<b>bold</b>', 'src="https://tracker.example'] as $bad) {
            $page->assertDontSee($bad, false);
        }
        $page->assertSee('https://spam.example/buy', false);
        $this->assertMatchesRegularExpression('#<a[^>]+rel="[^"]*nofollow[^"]*"[^>]*href="https://spam\.example/buy"|<a[^>]+href="https://spam\.example/buy"[^>]+rel="[^"]*nofollow#', $page->getContent());

        // Comments under news are the same kind of text
        $post = Post::create(['title' => 'Patch', 'body' => '![ours](/storage/posts/x.png)', 'published_at' => now()->subHour()]);
        $this->actingAs($this->player)->post("/news/{$post->slug}/comments", ['body' => '![x](https://tracker.example/c.png) <script>1</script>']);
        $this->get("/news/{$post->slug}")->assertOk()->assertDontSee('src="https://tracker.example', false)->assertDontSee('<script>1', false)
            ->assertSee('<img src="/storage/posts/x.png"', false);
    }

    public function test_names_from_the_game_are_shown_as_text(): void
    {
        $this->server->characters[] = new Character(guid: 9, name: '<b>Hax</b>', race: 1, class: 1, gender: 0, level: 111, accountId: 10, guildId: 5, guildName: '<i>Guild</i>', online: true);
        foreach (['/armory', '/armory/'.$this->realm->id.'/guild/5', '/armory/'.$this->realm->id.'/online'] as $address) {
            $this->get($address)->assertOk()->assertDontSee('<b>Hax</b>', false)->assertDontSee('<i>Guild</i>', false)->assertSee('&lt;b&gt;Hax', false);
        }
        $this->get('/armory?q='.urlencode('"><script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_text_nested_absurdly_deep_is_still_rendered_at_once(): void
    {
        $started = microtime(true);
        $html = (string) Markdown::userHtml(str_repeat('> ', 9000).'deep'."\n\n".str_repeat('* ', 9000).'list'."\n\n".str_repeat('[', 9000).'x');
        $this->assertLessThan(3.0, microtime(true) - $started);
        $this->assertLessThan(60, substr_count($html, '<blockquote>'));
    }

    // -- Points and deliveries (BL-01 .. BL-03)

    public function test_one_address_gets_a_sites_vote_points_once_however_many_accounts_it_has(): void
    {
        $site = VoteSite::create(['name' => 'Toplist', 'url' => 'https://toplist.example/vote/1', 'points' => 3, 'hours' => 12]);
        $second = $this->user();
        $this->actingAs($this->player)->post("/vote/{$site->id}")->assertRedirect('https://toplist.example/vote/1');
        $this->actingAs($second)->post("/vote/{$site->id}")->assertRedirect('https://toplist.example/vote/1');
        $this->assertSame(3, Points::balance($this->player));
        $this->assertSame(0, Points::balance($second));

        $this->actingAs($second)->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->post("/vote/{$site->id}");
        $this->assertSame(3, Points::balance($second));
    }

    public function test_the_shop_takes_its_prices_and_items_from_the_site_never_from_the_form(): void
    {
        $item = ShopItem::create(['name' => 'Mount', 'cost' => 10, 'item_id' => 137574, 'count' => 1]);
        $hidden = ShopItem::create(['name' => 'Not for sale', 'cost' => 1, 'item_id' => 49623, 'count' => 1, 'active' => false]);
        Points::add($this->player, 15, 'test');
        $to = $this->realm->id.':Prophet';

        $this->actingAs($this->player)->post("/shop/{$item->id}", ['character' => $to, 'cost' => 0, 'item_id' => 49623, 'count' => 200, 'amount' => -50])->assertSessionHasNoErrors();
        $this->assertSame(5, Points::balance($this->player));
        $this->assertStringEndsWith(' 137574:1', $this->server->commands[0]);

        $this->actingAs($this->player)->post("/shop/{$item->id}", ['character' => $to])->assertSessionHasErrors('shop');   // 5 points are not 10
        $this->actingAs($this->player)->post("/shop/{$hidden->id}", ['character' => $to])->assertNotFound();
        foreach (['1:Prophet inn" "x', $this->realm->id.':Prophet 49623:1', $this->realm->id.":Prophet\nsend money Prophet x x 99999"] as $name) {
            $this->actingAs($this->player)->post("/shop/{$item->id}", ['character' => $name])->assertSessionHasErrors();
        }
        $this->assertCount(1, $this->server->commands);
        $this->assertSame(5, Points::balance($this->player));
    }

    public function test_a_delivery_nobody_can_be_sure_of_is_not_paid_back_by_itself(): void
    {
        $item = ShopItem::create(['name' => 'Pet', 'cost' => 10, 'item_id' => 1, 'count' => 1]);
        Points::add($this->player, 10, 'test');
        $this->server->consoleUnclear = true;

        $this->actingAs($this->player)->post("/shop/{$item->id}", ['character' => $this->realm->id.':Prophet'])->assertSessionHasErrors('shop');
        $this->assertSame(0, Points::balance($this->player), 'points came back although the item may have been sent');
        $this->assertSame('unclear', ShopOrder::firstOrFail()->status);
    }

    // -- What was left open after the first pass (section F of the report)

    public function test_under_a_second_known_address_pages_link_to_themselves_and_mails_to_the_saved_one(): void
    {
        config(['app.url' => 'http://10.0.0.5:8095']);
        Settings::set('site.url', 'https://play.example');
        Notification::fake();

        $this->get('http://10.0.0.5:8095/login')->assertOk()->assertSee('action="http://10.0.0.5:8095/login"', false);
        $this->get('https://play.example/login')->assertOk()->assertSee('action="https://play.example/login"', false);
        $this->post('http://10.0.0.5:8095/forgot-password', ['email' => $this->player->email]);
        Notification::assertSentTo($this->player, ResetPassword::class, fn (ResetPassword $mail) => str_starts_with($mail->toMail($this->player)->actionUrl, 'https://play.example/reset-password/'));
    }

    public function test_a_request_under_an_unknown_address_gets_links_to_the_saved_one(): void
    {
        config(['app.url' => 'http://10.0.0.5:8095']);
        Settings::set('site.url', 'https://play.example');
        $page = $this->get('http://evil.example/login')->assertOk();
        $page->assertDontSee('evil.example')->assertSee('action="https://play.example/login"', false);
    }

    public function test_an_opened_form_makes_one_account_not_many(): void
    {
        $form = fn (string $name, string $opened) => ['name' => $name, 'email' => "$name@example.org", 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'rules' => '1', 'opened' => $opened];
        $opened = \App\Support\BotCheck::opened(time() - 10);
        $this->post('/register', $form('First', $opened))->assertRedirect('/account');
        auth()->logout();
        $this->post('/register', $form('Second', $opened))->assertSessionHasErrors('bot');
        $this->assertSame(0, User::where('name', 'Second')->count());
    }

    public function test_a_new_password_needs_a_letter_and_a_digit_and_no_hidden_characters(): void
    {
        $try = fn (string $password) => $this->post('/register', ['name' => 'Pw'.bin2hex(random_bytes(3)), 'email' => bin2hex(random_bytes(4)).'@example.org', 'password' => $password,
            'password_confirmation' => $password, 'rules' => '1', 'opened' => \App\Support\BotCheck::opened(time() - 10)]);
        foreach (['onlyletters', '1234567890', 'short1', "good-enough-1\0", "tab\there-12"] as $weak) {
            $try($weak)->assertSessionHasErrors('password');
        }
        $try('good-enough-1')->assertRedirect('/account');
    }

    public function test_with_confirmation_on_the_form_does_not_tell_whether_an_address_has_an_account(): void
    {
        Settings::set('site.confirm_email', true);
        \Illuminate\Support\Facades\Mail::fake();
        $form = fn (string $name, string $email) => ['name' => $name, 'email' => $email, 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'rules' => '1', 'opened' => \App\Support\BotCheck::opened(time() - 10)];

        $this->post('/register', $form('Newcomer', 'new@example.org'))->assertRedirect('/login')->assertSessionHasNoErrors();
        $saidToNew = str_replace('new@example.org', 'X', (string) session('status'));
        $this->post('/register', $form('Copycat', strtoupper($this->player->email)))->assertRedirect('/login')->assertSessionHasNoErrors();
        $this->assertNotSame('', $saidToNew);
        $this->assertSame($saidToNew, str_replace($this->player->email, 'X', (string) session('status')));

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ConfirmAddress::class, 1);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\AlreadyRegistered::class, fn ($mail) => $mail->hasTo($this->player->email) && str_contains($mail->signIn, '/login'));
        // and the address's owner is not written to again and again
        $this->post('/register', $form('Copycat2', $this->player->email));
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\AlreadyRegistered::class, 1);
        $this->assertSame(0, User::whereIn('name', ['Copycat', 'Copycat2'])->count());
    }

    public function test_a_player_banned_in_the_game_reads_but_does_not_write_vote_or_shop(): void
    {
        $board = Board::create(['name' => 'General']);
        $site = VoteSite::create(['name' => 'Toplist', 'url' => 'https://toplist.example/vote/1', 'points' => 3, 'hours' => 12]);
        $item = ShopItem::create(['name' => 'Pet', 'cost' => 1, 'item_id' => 1, 'count' => 1]);
        $post = Post::create(['title' => 'Patch', 'body' => 'x', 'published_at' => now()->subHour()]);
        Points::add($this->player, 5, 'test');
        $this->server->bans[$this->player->game_account_id] = ['account' => $this->player->game_account_id, 'email' => '', 'from' => time(), 'until' => null, 'by' => 'GM', 'reason' => 'cheating'];

        $this->actingAs($this->player);
        $this->get('/forums')->assertOk();
        $this->get('/account')->assertOk();
        $this->post("/forums/board/{$board->id}/new", ['title' => 'Unban me', 'body' => 'please'])->assertSessionHasErrors();
        $this->post("/news/{$post->slug}/comments", ['body' => 'hello there'])->assertSessionHasErrors('body');
        $this->post("/vote/{$site->id}")->assertSessionHasErrors('vote');
        $this->post("/shop/{$item->id}", ['character' => $this->realm->id.':Prophet'])->assertSessionHasErrors('shop');
        $this->assertSame(0, $board->topics()->count());
        $this->assertSame(5, Points::balance($this->player));
        $this->assertSame([], $this->server->commands);
    }

    public function test_the_setup_wizard_goes_nowhere_without_the_code_from_the_server(): void
    {
        @unlink(\App\Support\Install::marker());
        @unlink(\App\Support\Install::codeFile());
        try {
            $this->get('/install')->assertOk()->assertSee('Setup code');
            $code = trim(file_get_contents(\App\Support\Install::codeFile()));
            $this->assertSame(16, strlen($code));
            $this->get('/install')->assertDontSee($code);

            $this->post('/install/welcome', ['code' => 'AAAAAAAAAAAAAAAA'])->assertSessionHasErrors('code');
            $this->post('/install/welcome', [])->assertSessionHasErrors('code');
            // A session that claims to be further along gets nothing either
            $this->withSession(['install.step' => 'owner'])->post('/install/owner', ['site' => 'x', 'name' => 'Taker', 'email' => 't@example.org', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1'])->assertNotFound();
            $this->withSession(['install.step' => 'owner'])->get('/install')->assertSee('Setup code');

            $this->withSession(['install.step' => 'welcome'])->post('/install/welcome', ['code' => strtolower($code)])->assertSessionHasNoErrors()->assertRedirect('/install');
            for ($i = 0; $i < 10; $i++) {
                $this->withSession(['install.step' => 'welcome'])->withServerVariables(['REMOTE_ADDR' => '10.7.7.7'])->post('/install/welcome', ['code' => "WRONG$i"])->assertSessionHasErrors('code');
            }
            $this->withSession(['install.step' => 'welcome'])->withServerVariables(['REMOTE_ADDR' => '10.7.7.7'])->post('/install/welcome', ['code' => $code])->assertSessionHasErrors('code');
        } finally {
            @unlink(\App\Support\Install::codeFile());
        }
    }

    public function test_behind_a_named_proxy_and_cloudflare_the_visitors_own_address_counts(): void
    {
        \Illuminate\Http\Middleware\TrustProxies::at(\App\Support\SiteUrl::proxies('10.0.0.25, cloudflare'));
        try {
            $from = fn (string $remote, string $chain) => $this->withServerVariables(['REMOTE_ADDR' => $remote])->withHeaders(['X-Forwarded-For' => $chain, 'X-Forwarded-Proto' => 'https']);
            \Illuminate\Support\Facades\Route::get('/_whoami', fn () => request()->ip().' '.(request()->isSecure() ? 'https' : 'http'));
            $from('10.0.0.25', '203.0.113.7, 172.70.243.124')->get('/_whoami')->assertSee('203.0.113.7 https');
            // a made-up first entry does not help: the nearest address that is no proxy counts
            $from('10.0.0.25', '1.2.3.4, 198.51.100.9')->get('/_whoami')->assertSee('198.51.100.9 https');
            // and whoever connects from elsewhere is believed nothing
            $from('10.0.0.99', '203.0.113.7, 172.70.243.124')->get('/_whoami')->assertSee('10.0.0.99 http');
        } finally {
            \Illuminate\Http\Middleware\TrustProxies::flushState();
        }
    }

    // -- The console (CO-01)

    public function test_the_console_keeps_passwords_out_of_the_log(): void
    {
        $this->assertSame('account set password 5#1 *** ***', ServerConsole::forLog('account set password 5#1 hunter22 hunter22'));
        $this->assertSame('bnetaccount create a@b.c ***', ServerConsole::forLog('bnetaccount create a@b.c hunter22'));
        $this->assertSame('account create bob ***', ServerConsole::forLog('account create bob hunter22'));
        $this->assertSame('server info', ServerConsole::forLog('server info'));
    }
}
