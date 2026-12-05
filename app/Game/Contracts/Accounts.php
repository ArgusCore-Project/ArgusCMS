<?php

namespace App\Game\Contracts;

use App\Game\Data\GameAccount;

/** Players' accounts on the game server. Passwords go in as typed; the driver stores them the way its server reads them. */
interface Accounts
{
    public function find(string $email): ?GameAccount;

    public function findById(int $id): ?GameAccount;

    /** @throws \RuntimeException when the address is taken or not acceptable to the server */
    public function create(string $email, string $password): GameAccount;

    public function verify(string $email, string $password): bool;

    public function setPassword(int $id, string $password): void;

    /** The longest password the server takes. */
    public function maxPasswordLength(): int;
}
