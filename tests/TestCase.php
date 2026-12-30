<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Every page needs a login, so tests run as the owner unless they set this to false.
     */
    protected bool $signInAsOwner = true;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->signInAsOwner && in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            $this->actingAs(User::factory()->owner()->create());
        }
    }
}
