<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\ModuleManager;
use Modules\Forums\Models\Board;
use Modules\Forums\Models\Topic;
use Modules\VoteShop\Models\ShopItem;
use Modules\VoteShop\Models\ShopOrder;
use Modules\VoteShop\Models\VoteSite;
use Modules\VoteShop\Points;
use Tests\ModuleTestCase;

class ModulesTest extends ModuleTestCase
{
    public function test_modules_add_their_menu_entries_and_admin_pages(): void
    {
        $this->assertCount(4, app(ModuleManager::class)->enabled());
        $this->get('/')->assertOk()->assertSee('Armory')->assertSee('Forums')->assertSee('Vote')->assertSee('Shop')->assertSee('In the forums');

        $owner = User::factory()->create(['rank' => User::OWNER]);
        foreach (['/admin/boards', '/admin/vote-sites', '/admin/shop-items', '/admin/shop-orders', '/admin/point-entries', '/admin/bans', '/admin/online-players', '/admin/server-console'] as $page) {
            $this->actingAs($owner)->get($page)->assertOk();
        }
        $this->actingAs(User::factory()->create(['rank' => User::ADMIN]))->get('/admin/server-console')->assertForbidden();
    }

    public function test_a_module_that_is_off_has_no_pages(): void
    {
        file_put_contents('storage/framework/testing/modules.json', json_encode(['enabled' => ['forums']]));
        $this->refreshApplication();
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('forums.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('armory.index'));
        $this->assertSame(['forums'], array_map(fn ($m) => $m->slug, app(ModuleManager::class)->enabled()));
    }

    public function test_a_module_others_need_cannot_be_switched_off_and_a_missing_one_blocks(): void
    {
        $modules = app(ModuleManager::class);
        $modules->disable('armory');
        $this->assertFalse($modules->isEnabled('armory'));
        $this->expectException(\RuntimeException::class);
        $modules->enable('does-not-exist');
    }

    // -- Armory

    public function test_the_armory_ranks_finds_and_shows_characters(): void
    {
        $this->get('/armory')->assertOk()->assertSeeInOrder(['Prophet', 'Stranger'])->assertSee('Army of the Light');
        $this->get('/armory?by=kills')->assertOk()->assertSeeInOrder(['Stranger', 'Prophet']);
        $this->get('/armory?q=pro')->assertOk()->assertSee('Names starting with');
        $this->get('/armory/'.$this->realm->id.'/Prophet')->assertOk()->assertSee('Draenei')->assertSee('Item 151800')->assertSee('In the world');
        $this->get('/armory/'.$this->realm->id.'/Nobody')->assertNotFound();
        $this->get('/armory/'.$this->realm->id.'/guild/5')->assertOk()->assertSee('Prophet');
        $this->get('/armory/'.$this->realm->id.'/online')->assertOk()->assertSee('Prophet')->assertDontSee('Stranger');
    }

    public function test_the_armory_says_so_when_the_realm_is_away(): void
    {
        $this->server->down = true;
        $this->get('/armory')->assertStatus(503)->assertSee('cannot be read right now');
    }

    // -- Forums

    public function test_a_topic_is_written_answered_and_moderated(): void
    {
        $board = Board::create(['name' => 'General']);
        $news = Board::create(['name' => 'Announcements', 'team_only' => true]);
        $this->get('/forums')->assertOk()->assertSee('General');
        $this->get("/forums/board/{$board->id}/new")->assertRedirect('/login');

        $this->actingAs($this->player)->post("/forums/board/{$board->id}/new", ['title' => 'Looking for a guild', 'body' => 'Any **raiding** guilds?'])->assertRedirect();
        $topic = Topic::firstOrFail();
        $this->get("/forums/topic/{$topic->id}")->assertOk()->assertSee('<strong>raiding</strong>', false);
        $this->actingAs($this->player)->post("/forums/board/{$news->id}/new", ['title' => 'Not allowed', 'body' => 'x x'])->assertForbidden();

        $other = User::factory()->create();
        $this->actingAs($other)->post("/forums/topic/{$topic->id}/reply", ['body' => 'Try Army of the Light'])->assertRedirect();
        $this->assertSame(1, $topic->fresh()->replies);
        $this->actingAs($other)->post("/forums/topic/{$topic->id}/lock")->assertForbidden();

        $mod = User::factory()->create(['rank' => User::MODERATOR]);
        $this->actingAs($mod)->post("/forums/topic/{$topic->id}/lock");
        $this->assertTrue($topic->fresh()->locked);
        $this->actingAs($other)->post("/forums/topic/{$topic->id}/reply", ['body' => 'Still here?'])->assertForbidden();

        $reply = $topic->posts()->orderByDesc('id')->first();
        $this->actingAs($mod)->delete("/forums/post/{$reply->id}");
        $this->get("/forums/topic/{$topic->id}")->assertDontSee('Try Army of the Light');
        $this->assertSame(0, $topic->fresh()->replies);
    }

    public function test_a_muted_player_cannot_write(): void
    {
        $board = Board::create(['name' => 'General']);
        $this->player->update(['banned_until' => now()->addDay()]);
        $this->actingAs($this->player)->post("/forums/board/{$board->id}/new", ['title' => 'Hello there', 'body' => 'x x'])->assertSessionHasErrors('body');
        $this->assertSame(0, Topic::count());
    }

    // -- Vote and shop

    public function test_a_vote_gives_points_once_per_waiting_time(): void
    {
        $site = VoteSite::create(['name' => 'Toplist', 'url' => 'https://toplist.example/vote/1', 'points' => 3, 'hours' => 12]);
        $this->post("/vote/{$site->id}")->assertRedirect('/login');
        $this->actingAs($this->player)->post("/vote/{$site->id}")->assertRedirect('https://toplist.example/vote/1');
        $this->actingAs($this->player)->post("/vote/{$site->id}")->assertRedirect('https://toplist.example/vote/1');
        $this->assertSame(3, Points::balance($this->player));

        $this->travel(13)->hours();
        $this->actingAs($this->player)->post("/vote/{$site->id}");
        $this->assertSame(6, Points::balance($this->player));
        $this->get('/vote')->assertOk()->assertSee('Toplist');
    }

    public function test_the_shop_sends_the_item_and_takes_the_points(): void
    {
        $item = ShopItem::create(['name' => 'Fel "Mount"', 'cost' => 10, 'item_id' => 137574, 'count' => 2]);
        $to = $this->realm->id.':Prophet';

        $this->actingAs($this->player)->post("/shop/{$item->id}", ['character' => $to])->assertSessionHasErrors('shop');
        $this->assertSame([], $this->server->commands);

        Points::add($this->player, 25, 'test');
        $this->actingAs($this->player)->post("/shop/{$item->id}", ['character' => $this->realm->id.':Stranger'])->assertSessionHasErrors('shop');
        $this->actingAs($this->player)->post("/shop/{$item->id}", ['character' => $to])->assertSessionHasNoErrors();

        $this->assertSame(15, Points::balance($this->player));
        $this->assertCount(1, $this->server->commands);
        $this->assertStringStartsWith('send items Prophet "', $this->server->commands[0]);
        $this->assertStringEndsWith(' 137574:2', $this->server->commands[0]);
        $this->assertSame(4, substr_count($this->server->commands[0], '"'), 'a quote in a name cannot break the command');
        $this->assertSame('delivered', ShopOrder::firstOrFail()->status);
        $this->get('/shop')->assertOk()->assertSee('Delivered');
    }

    public function test_points_come_back_when_the_game_server_does_not_take_the_delivery(): void
    {
        $item = ShopItem::create(['name' => 'Pet', 'cost' => 10, 'item_id' => 1, 'count' => 1]);
        Points::add($this->player, 10, 'test');
        $this->server->consoleFails = true;

        $this->actingAs($this->player)->post("/shop/{$item->id}", ['character' => $this->realm->id.':Prophet'])->assertSessionHasErrors('shop');
        $this->assertSame(10, Points::balance($this->player));
        $this->assertSame('failed', ShopOrder::firstOrFail()->status);
    }

    // -- Game admin tools

    public function test_a_player_unsticks_their_own_character_only_and_not_twice_in_a_row(): void
    {
        $url = '/account/character/'.$this->realm->id;
        $this->actingAs($this->player)->post("$url/Stranger/unstuck")->assertForbidden();
        $this->actingAs($this->player)->post("$url/Prophet/unstuck")->assertSessionHas('status');
        $this->actingAs($this->player)->post("$url/Prophet/unstuck");
        $this->actingAs($this->player)->post("$url/Prophet/revive");
        $this->assertSame(['unstuck Prophet inn', 'revive Prophet'], $this->server->commands);
        $this->actingAs($this->player)->get('/account')->assertOk()->assertSee('Unstuck')->assertSee('Vote points');
    }

    public function test_the_ban_list_shows_the_games_bans(): void
    {
        $this->server->ban(1, 3600, 'Botting', 'GM');
        $this->actingAs(User::factory()->create(['rank' => User::ADMIN]))->get('/admin/bans')->assertOk()->assertSee('VELEN@EXAMPLE.ORG')->assertSee('Botting');
    }
}
