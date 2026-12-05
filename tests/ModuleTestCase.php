<?php

namespace Tests;

use App\Game\Data\Character;
use App\Game\GameManager;
use App\Models\Realm;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeDriver;

/** A set-up site with every bundled module switched on, a fake game server, one realm and one player with a character. */
abstract class ModuleTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakeDriver $server;

    protected Realm $realm;

    protected User $player;

    /** The modules switched on for the test. */
    protected array $modules = ['armory', 'forums', 'vote-shop', 'game-admin'];

    protected function setUp(): void
    {
        // Before the application starts, so the modules' routes, tables and admin pages are there from the beginning
        @mkdir('storage/framework/testing', 0777, true);
        file_put_contents('storage/framework/testing/modules.json', json_encode(['enabled' => $this->modules]));
        parent::setUp();
        $this->installed();

        $this->server = new FakeDriver;
        app(GameManager::class)->extend('fake', fn () => $this->server);
        Settings::set('game.driver', 'fake');
        $this->realm = Realm::create(['name' => 'Argus', 'driver' => 'fake', 'address' => '127.0.0.1', 'port' => 1]);

        $account = $this->server->create('velen@example.org', 'x');
        $this->player = User::factory()->create(['name' => 'Velen', 'email' => 'velen@example.org', 'game_account_id' => $account->id]);
        $this->server->characters = [
            new Character(guid: 7, name: 'Prophet', race: 11, class: 5, gender: 0, level: 110, online: true, accountId: 10, guildId: 5, guildName: 'Army of the Light', kills: 40),
            new Character(guid: 8, name: 'Stranger', race: 2, class: 1, gender: 0, level: 98, accountId: 990, kills: 900),
        ];
    }
}
