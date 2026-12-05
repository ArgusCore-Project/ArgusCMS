<?php

namespace Tests\Unit;

use App\Game\Srp6;
use PHPUnit\Framework\TestCase;

/** The verifiers against values from a second, independent implementation of the servers' maths. */
class Srp6Test extends TestCase
{
    private function salt(): string
    {
        return implode('', array_map('chr', range(0, 31)));
    }

    public function test_game_account_verifier(): void
    {
        $this->assertSame('eb51132dbc465052ee84665b9c593333b844cc689f398f77b9fb0bea23fc427f', bin2hex(Srp6::game('1#1', 'TestPass1', $this->salt())));
        $this->assertSame(32, strlen(Srp6::game('1#1', 'testpass1', $this->salt())));
        $this->assertSame(Srp6::game('1#1', 'TESTPASS1', $this->salt()), Srp6::game('1#1', 'testpass1', $this->salt()), 'game passwords ignore case');
    }

    public function test_battle_net_verifier_version_2(): void
    {
        $this->assertSame('0f0d1d3ade8010dc15b91a5aae2e139a0a5c325e0a3240e0461681c9fca1bd5f77abfbe9cd99e600f68bf0b8b715f1b1e1f170e11f1e6f1c524a6bc757e95c966004da53c8e597d9097787f3eee2c5009aaac2bd248e58f852078123b13c384b750971612070666d673904e05ff2b473e3ac216deac9a54648dbb8af1810cccd439170ca7a1211b7c0eadedad77ca436b95f411299e99a68ae6acc6213bdbffeb6fc4ca42cd3a70dda257c69c79e354705b42d8bdec7ae08669d490c961d2eed7f0c59bd996fd1cfaa3a93e862b0e035f9b342eed1628a5abb0d0a2e13eb6f3730c82163617918cda32eabb5359ae152ce25dba2a2b7a8601d9f837fcd681da8', bin2hex(Srp6::bnetV2('player@example.com', 'Secret-Pass1', $this->salt())));
        $this->assertSame(Srp6::bnetV2('PLAYER@example.com', 'Secret-Pass1', $this->salt()), Srp6::bnetV2('player@example.com', 'Secret-Pass1', $this->salt()), 'the address ignores case');
        $this->assertNotSame(Srp6::bnetV2('player@example.com', strtoupper('Secret-Pass1'), $this->salt()), Srp6::bnetV2('player@example.com', 'Secret-Pass1', $this->salt()), 'the password does not');
    }

    /** The derived number is read as signed: this password gives a negative one. */
    public function test_battle_net_verifier_with_a_negative_number(): void
    {
        $this->assertSame('1f0492ab1a1929df6f398c288f3b874e0b0aaf36873b79bdc6a6159ac47a9196ffe6ea53d61ce9ae8fb48327f6771a7570be10dbe144b0c7dbb9379064f67d5256b7177a3373bdf1fd3758bd38f755db0ab0c97160a5918806a2a548ca937752ecd331a460d95b22c67f3f40620b32815030032cad5c6bc89f02a2f82fab0d3112f8c1a8a9e306979b96557ff906aba7a0b14acfed314362bbcfeae6bde4ac0af58f25e550f50ebe6a633a78583432c0fea0ee788296000b660789e247795572cd035d6acac53c7bcda0e168368b5168ac3d310130ed59336adfa571dfa381f940c1360ce006117427a1338524659d2cbeb63e97ad08678b918dd48a8da5c765', bin2hex(Srp6::bnetV2('player@example.com', 'Secret-Pass0', $this->salt())));
    }

    public function test_same_ignores_trailing_zero_bytes(): void
    {
        $this->assertTrue(Srp6::same("ab\0\0", 'ab'));
        $this->assertFalse(Srp6::same('ab', 'ac'));
    }
}
