<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function turnstileToken(string $prefix = 'test'): string
    {
        return $prefix.'-'.bin2hex(random_bytes(8));
    }
}
