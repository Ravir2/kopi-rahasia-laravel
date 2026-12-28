<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Ephemeral test-only admin seed password so production config carries no hardcoded fallback.
        if (blank(config('kopi.admin.password'))) {
            config(['kopi.admin.password' => 'TestOnly!AdminPass2026']);
        }
    }
}
