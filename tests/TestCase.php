<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function turnstileToken(): string
    {
        return 'test-turnstile-token-'.bin2hex(random_bytes(8));
    }
}
