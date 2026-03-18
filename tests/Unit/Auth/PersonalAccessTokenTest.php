<?php

namespace Tests\Unit\Auth;

use App\Models\Auth\PersonalAccessToken;
use PHPUnit\Framework\TestCase;

class PersonalAccessTokenTest extends TestCase
{
    public function test_it_casts_abilities_to_json_for_persistence(): void
    {
        $token = new PersonalAccessToken();

        $token->abilities = ['access', 'refresh'];

        $this->assertSame('["access","refresh"]', $token->getAttributes()['abilities']);
        $this->assertSame(['access', 'refresh'], $token->abilities);
    }
}
