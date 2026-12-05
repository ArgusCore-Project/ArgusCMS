<?php

namespace App\Game\Contracts;

/** The game server's remote console (SOAP for the TrinityCore family). */
interface Console
{
    /** Runs a console command and returns what the server answered. @throws \RuntimeException when it cannot be reached */
    public function run(string $command): string;
}
