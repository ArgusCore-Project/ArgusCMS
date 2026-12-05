<?php

namespace App\Game\Contracts;

use App\Models\Realm;

/**
 * Everything the site knows about a game server goes through a driver, so the site itself never names a table of
 * the emulator. ArgusCore's driver ships with the CMS; a module adds another with
 * app(GameManager::class)->extend('key', fn () => new MyDriver).
 */
interface GameDriver
{
    /** A short key: "arguscore". */
    public function key(): string;

    /** The name people read: "ArgusCore (Legion 7.3.5)". */
    public function label(): string;

    public function accounts(): Accounts;

    public function characters(Realm $realm): Characters;

    public function moderation(): Moderation;

    /** The realm's remote console, or null when the realm has none set up. */
    public function console(Realm $realm): ?Console;

    /** The realms the game's own login database lists: [['id' => 1, 'name' => ..., 'address' => ..., 'port' => 8085], ...] */
    public function realmList(): array;

    /** What is missing or wrong with the login database, as sentences; empty when it can be used. */
    public function checkLogin(): array;

    /** The same for a realm's characters database. */
    public function checkCharacters(Realm $realm): array;
}
