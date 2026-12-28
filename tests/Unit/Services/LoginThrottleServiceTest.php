<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\LoginThrottleService;
use Tests\TestCase;

class LoginThrottleServiceTest extends TestCase
{
    public function test_compensationCosts_older_cost_adds_up_to_current_work(): void
    {
        $costs = LoginThrottleService::compensationCosts($this->bcrypt(10));

        $this->assertSame(range(10, PASSWORD_BCRYPT_DEFAULT_COST - 1), $costs);
        $this->assertSame(
            2 ** PASSWORD_BCRYPT_DEFAULT_COST,
            2 ** 10 + array_sum(array_map(static fn (int $cost): int => 2 ** $cost, $costs))
        );
    }

    public function test_compensationCosts_current_or_higher_cost_returns_empty(): void
    {
        $this->assertSame([], LoginThrottleService::compensationCosts($this->bcrypt(PASSWORD_BCRYPT_DEFAULT_COST)));
        $this->assertSame([], LoginThrottleService::compensationCosts($this->bcrypt(PASSWORD_BCRYPT_DEFAULT_COST + 1)));
    }

    public function test_compensationCosts_non_bcrypt_hash_returns_empty(): void
    {
        $this->assertSame([], LoginThrottleService::compensationCosts('not-a-hash'));
    }

    // Solo la cabecera importa para leer el coste; así no se calcula ningún hash.
    private function bcrypt(int $cost): string
    {
        return sprintf('$2y$%02d$%s', $cost, str_repeat('a', 53));
    }
}
