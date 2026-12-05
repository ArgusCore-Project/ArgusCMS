<?php

namespace Tests\Feature;

use App\Game\Drivers\ArgusCore\ArgusAccounts;
use App\Game\Drivers\ArgusCore\ArgusCharacters;
use App\Game\Drivers\ArgusCore\ArgusModeration;
use App\Game\Srp6;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The ArgusCore driver against a real SQL database with the server's tables (the columns the driver uses): what it
 * writes is what the server's own account commands write, and nothing a visitor types becomes part of a query.
 */
class GameDatabaseTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.game_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        $this->db = DB::connection('game_test');
        $this->db->getPdo()->sqliteCreateFunction('UNIX_TIMESTAMP', fn () => time(), 0);
        $schema = $this->db->getSchemaBuilder();

        $schema->create('battlenet_accounts', function (Blueprint $t) {
            $t->increments('id'); $t->string('email', 320)->unique(); $t->tinyInteger('srp_version')->default(1); $t->binary('salt')->nullable(); $t->binary('verifier')->nullable();
            $t->timestamp('joindate')->nullable(); $t->timestamp('last_login')->nullable(); $t->string('last_ip')->nullable(); $t->boolean('locked')->default(0);
        });
        $schema->create('battlenet_account_bans', function (Blueprint $t) {
            $t->unsignedInteger('id'); $t->unsignedInteger('bandate'); $t->unsignedInteger('unbandate'); $t->string('bannedby'); $t->string('banreason');
        });
        $schema->create('account', function (Blueprint $t) {
            $t->increments('id'); $t->string('username')->unique(); $t->binary('salt'); $t->binary('verifier'); $t->string('reg_mail')->default(''); $t->string('email')->default('');
            $t->timestamp('joindate')->nullable(); $t->unsignedInteger('battlenet_account')->nullable(); $t->unsignedTinyInteger('battlenet_index')->nullable();
            $t->binary('session_key_auth')->nullable(); $t->binary('session_key_bnet')->nullable();
        });
        $schema->create('account_banned', function (Blueprint $t) {
            $t->unsignedInteger('id'); $t->unsignedInteger('bandate'); $t->unsignedInteger('unbandate'); $t->string('bannedby'); $t->string('banreason'); $t->tinyInteger('active')->default(1);
        });
        $schema->create('realmlist', function (Blueprint $t) { $t->increments('id'); $t->string('name'); $t->string('address'); $t->integer('port'); });
        $schema->create('realmcharacters', function (Blueprint $t) { $t->unsignedInteger('realmid'); $t->unsignedInteger('acctid'); $t->unsignedTinyInteger('numchars')->default(0); });
        $this->db->table('realmlist')->insert(['name' => 'Argus', 'address' => '127.0.0.1', 'port' => 8085]);

        $schema->create('characters', function (Blueprint $t) {
            $t->unsignedBigInteger('guid')->primary(); $t->unsignedInteger('account'); $t->string('name'); $t->tinyInteger('race')->default(1); $t->tinyInteger('class')->default(1);
            $t->tinyInteger('gender')->default(0); $t->tinyInteger('level')->default(1); $t->unsignedInteger('xp')->default(0); $t->tinyInteger('online')->default(0);
            $t->unsignedInteger('totalKills')->default(0); $t->unsignedInteger('totaltime')->default(0); $t->unsignedBigInteger('money')->default(0);
            $t->unsignedInteger('zone')->default(0); $t->unsignedInteger('map')->default(0); $t->unsignedInteger('logout_time')->default(0); $t->unsignedInteger('deleteDate')->nullable();
        });
        $schema->create('guild', function (Blueprint $t) { $t->unsignedInteger('guildid')->primary(); $t->string('name'); $t->unsignedBigInteger('leaderguid')->default(0); $t->unsignedInteger('createdate')->default(0); $t->string('motd')->default(''); });
        $schema->create('guild_member', function (Blueprint $t) { $t->unsignedInteger('guildid'); $t->unsignedBigInteger('guid'); $t->tinyInteger('rank')->default(0); });
        foreach ([[1, 5, 'Alpha', 110], [2, 6, 'Alphabet', 90], [3, 7, 'Beta', 80], [4, 7, 'A%b_c', 70]] as [$guid, $account, $name, $level]) {
            $this->db->table('characters')->insert(['guid' => $guid, 'account' => $account, 'name' => $name, 'level' => $level]);
        }
    }

    // -- SRP6: what the website writes is what the server reads (SRP-01)

    public function test_an_account_is_written_as_the_server_writes_it_and_its_password_is_checked_the_same_way(): void
    {
        $accounts = new ArgusAccounts($this->db);
        $made = $accounts->create('Player@Example.org', 'Secret-Pass1');

        $row = $this->db->table('battlenet_accounts')->where('id', $made->id)->first();
        $this->assertSame('PLAYER@EXAMPLE.ORG', $row->email);
        $this->assertSame(2, (int) $row->srp_version);
        $this->assertSame(32, strlen($row->salt));
        $this->assertTrue(Srp6::same(Srp6::bnetV2('player@example.org', 'Secret-Pass1', $row->salt), $row->verifier));

        $game = $this->db->table('account')->where('battlenet_account', $made->id)->first();
        $this->assertSame($made->id.'#1', $game->username);
        $this->assertSame(32, strlen($game->salt));
        $this->assertNotSame($row->salt, $game->salt, 'each verifier has a salt of its own');
        $this->assertSame(bin2hex(Srp6::game($game->username, 'SECRET-PASS1', $game->salt)), bin2hex($game->verifier));
        $this->assertSame(1, $this->db->table('realmcharacters')->where('acctid', $game->id)->count());

        $this->assertTrue($accounts->verify('player@example.org', 'Secret-Pass1'));
        $this->assertTrue($accounts->verify('PLAYER@EXAMPLE.ORG', 'Secret-Pass1'));
        foreach (['secret-pass1', 'Secret-Pass', 'Secret-Pass1 ', ' Secret-Pass1', 'Secret-Pass11', ''] as $wrong) {
            $this->assertFalse($accounts->verify('player@example.org', $wrong), "accepted: [$wrong]");
        }
        $this->assertFalse($accounts->verify('nobody@example.org', 'Secret-Pass1'));
        $this->assertFalse($accounts->verify('', ''));
    }

    public function test_two_accounts_with_one_password_share_nothing(): void
    {
        $accounts = new ArgusAccounts($this->db);
        $a = $accounts->create('a@example.org', 'the-same-password');
        $b = $accounts->create('b@example.org', 'the-same-password');
        $rows = $this->db->table('battlenet_accounts')->orderBy('id')->get();
        $this->assertNotSame(bin2hex($rows[0]->salt), bin2hex($rows[1]->salt));
        $this->assertNotSame(bin2hex($rows[0]->verifier), bin2hex($rows[1]->verifier));

        // One account's password does not open the other, and a taken address is refused
        $accounts->setPassword($a->id, 'another-password');
        $this->assertTrue($accounts->verify('a@example.org', 'another-password'));
        $this->assertFalse($accounts->verify('a@example.org', 'the-same-password'));
        $this->assertTrue($accounts->verify('b@example.org', 'the-same-password'));
        $this->expectException(\RuntimeException::class);
        $accounts->create('A@EXAMPLE.ORG', 'whatever-it-is');
    }

    public function test_a_new_password_replaces_both_verifiers_and_ends_the_games_sessions(): void
    {
        $accounts = new ArgusAccounts($this->db);
        $made = $accounts->create('p@example.org', 'first-password');
        $this->db->table('account')->update(['session_key_bnet' => 'abc']);
        $before = $this->db->table('battlenet_accounts')->first();

        $accounts->setPassword($made->id, 'second-password');
        $after = $this->db->table('battlenet_accounts')->first();
        $game = $this->db->table('account')->first();
        $this->assertNotSame(bin2hex($before->salt), bin2hex($after->salt));
        $this->assertNull($game->session_key_bnet);
        $this->assertSame(bin2hex(Srp6::game($game->username, 'SECOND-PASSWORD', $game->salt)), bin2hex($game->verifier));
    }

    /** The server cuts the game account's password at 16 bytes (std::string::substr), not 16 letters. */
    public function test_the_game_accounts_password_is_cut_where_the_server_cuts_it(): void
    {
        $accounts = new ArgusAccounts($this->db);
        $password = 'pässwörd-with-ümlauts';
        $accounts->create('u@example.org', $password);
        $game = $this->db->table('account')->first();
        $this->assertSame(bin2hex(Srp6::game($game->username, substr($password, 0, 16), $game->salt)), bin2hex($game->verifier));
        $this->assertTrue($accounts->verify('u@example.org', $password));
    }

    public function test_a_verifier_written_with_the_old_cut_is_put_right_and_no_other_is_touched(): void
    {
        $accounts = new ArgusAccounts($this->db);
        $password = 'pässwörd-with-ümlauts';
        $made = $accounts->create('u@example.org', $password);
        $plain = $accounts->create('p@example.org', 'plain-password-1');
        $game = $this->db->table('account')->where('battlenet_account', $made->id)->first();
        // as the website wrote it before the fix
        $this->db->table('account')->where('id', $game->id)->update(['verifier' => Srp6::game($game->username, mb_substr($password, 0, 16), $game->salt)]);
        $other = bin2hex($this->db->table('account')->where('battlenet_account', $plain->id)->value('verifier'));

        $this->assertFalse($accounts->repairGameVerifier($made->id, 'not-the-pässwörd-at-all'), 'a password that does not explain the verifier changes nothing');
        $this->assertTrue($accounts->repairGameVerifier($made->id, $password));
        $this->assertSame(bin2hex(Srp6::game($game->username, substr($password, 0, 16), $game->salt)), bin2hex($this->db->table('account')->where('id', $game->id)->value('verifier')));
        $this->assertFalse($accounts->repairGameVerifier($made->id, $password), 'done once');
        $this->assertFalse($accounts->repairGameVerifier($plain->id, 'plain-password-1'));
        $this->assertSame($other, bin2hex($this->db->table('account')->where('battlenet_account', $plain->id)->value('verifier')));
    }

    public function test_an_account_from_the_servers_older_format_still_signs_in(): void
    {
        $salt = random_bytes(32);
        $this->db->table('battlenet_accounts')->insert(['email' => 'OLD@EXAMPLE.ORG', 'srp_version' => 1, 'salt' => $salt, 'verifier' => Srp6::bnetV1('OLD@EXAMPLE.ORG', 'Old-Pass', $salt)]);
        $accounts = new ArgusAccounts($this->db);
        $this->assertTrue($accounts->verify('old@example.org', 'old-pass'), 'version 1 ignores the case of the password, as the server does');
        $this->assertFalse($accounts->verify('old@example.org', 'old-pasz'));
    }

    // -- Nothing typed becomes SQL (DB-01)

    public function test_what_is_typed_into_the_armory_stays_a_value(): void
    {
        $characters = new ArgusCharacters($this->db);
        $this->assertSame(['Alpha', 'Alphabet'], $characters->search('alp')->pluck('name')->all());
        foreach (["' OR '1'='1", "x' UNION SELECT 1,2,3 --", '%', '_', "\\", "a' ; DROP TABLE characters; --", '%%%'] as $typed) {
            $this->assertCount(0, $characters->search($typed), "search matched: [$typed]");
            $this->assertNull($characters->findByName($typed), "name matched: [$typed]");
        }
        $this->assertSame(['A%b_c'], $characters->search('a%b')->pluck('name')->all(), 'a typed % is the letter, not "anything"');
        $this->assertSame(4, $characters->total());
        $this->assertSame('Alpha', $characters->top('level; DROP TABLE characters', 1)->first()->name);
    }

    public function test_an_e_mail_address_typed_at_sign_in_stays_a_value(): void
    {
        $accounts = new ArgusAccounts($this->db);
        $accounts->create('real@example.org', 'a-real-password');
        foreach (["' OR '1'='1", "real@example.org' --", "x' OR email LIKE '%", '%'] as $typed) {
            $this->assertNull($accounts->find($typed));
            $this->assertFalse($accounts->verify($typed, 'a-real-password'));
        }
    }

    public function test_a_ban_reaches_the_account_and_its_game_accounts_and_is_lifted_again(): void
    {
        $made = (new ArgusAccounts($this->db))->create('b@example.org', 'a-password-1');
        $bans = new ArgusModeration($this->db);
        $bans->ban($made->id, 3600, "spam'); DROP TABLE account; --", "Admin'--");
        $this->assertTrue($bans->isBanned($made->id));
        $this->assertSame(1, $this->db->table('account_banned')->where('active', 1)->count());
        $this->assertSame("spam'); DROP TABLE account; --", $bans->bans()[0]['reason']);
        $this->assertTrue((new ArgusAccounts($this->db))->findById($made->id)->banned);

        $bans->unban($made->id);
        $this->assertFalse($bans->isBanned($made->id));
        $this->assertSame(0, $this->db->table('account_banned')->where('active', 1)->count());
    }
}
