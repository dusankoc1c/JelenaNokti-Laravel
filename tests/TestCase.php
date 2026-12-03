<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // Prijavljuje admina (jedini korisnik u sistemu je admin)
    protected function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->create());
    }
}
