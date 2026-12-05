<?php

namespace App\Game;

use RuntimeException;

/**
 * The command reached the game server but no answer the site understands came back (it took too long, or the
 * connection broke): the command may or may not have run. Whoever sent it must not act as if it had failed.
 */
class ConsoleUnclear extends RuntimeException {}
