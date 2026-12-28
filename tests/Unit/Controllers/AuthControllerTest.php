<?php

declare(strict_types=1);

namespace Tests\Unit\Controllers;

use App\Controllers\AuthController;
use ReflectionClassConstant;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    public function test_dummy_hash_cost_matches_password_default(): void
    {
        $hash = (new ReflectionClassConstant(AuthController::class, 'DUMMY_HASH'))->getValue();

        $this->assertSame(60, strlen($hash));
        $this->assertFalse(password_needs_rehash($hash, PASSWORD_DEFAULT));
    }
}
