<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

use App\Models\User;
use Tests\IntegrationTestCase;

class PasswordRehashTest extends IntegrationTestCase
{
    private const PASSWORD = ' secret with spaces ';

    private User $userModel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userModel = new User();
    }

    public function test_rehash_password_if_needed_old_cost_upgrades_hash_and_revokes_remember_token(): void
    {
        $old = $this->storeHash(password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 10]));

        $this->assertTrue($this->userModel->rehashPasswordIfNeeded(2, self::PASSWORD, $old));

        $row = $this->userModel->find(2);
        $this->assertNotSame($old, $row['password']);
        $this->assertFalse(password_needs_rehash($row['password'], PASSWORD_DEFAULT));
        $this->assertTrue(password_verify(self::PASSWORD, $row['password']));
        $this->assertNull($row['remember_token']);
    }

    public function test_rehash_password_if_needed_current_hash_leaves_row_untouched(): void
    {
        $current = $this->storeHash(password_hash(self::PASSWORD, PASSWORD_DEFAULT));

        $this->assertFalse($this->userModel->rehashPasswordIfNeeded(2, self::PASSWORD, $current));

        $row = $this->userModel->find(2);
        $this->assertSame($current, $row['password']);
        $this->assertNotNull($row['remember_token']);
    }

    public function test_rehash_password_if_needed_null_byte_password_returns_false(): void
    {
        $old = $this->storeHash(password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 10]));

        $this->assertFalse($this->userModel->rehashPasswordIfNeeded(2, self::PASSWORD . "\0x", $old));
        $this->assertSame($old, $this->userModel->find(2)['password']);
    }

    public function test_rehash_password_if_needed_superseded_hash_keeps_newer_password(): void
    {
        $verified = password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 10]);
        $changed  = $this->storeHash(password_hash('changed meanwhile', PASSWORD_DEFAULT));

        $this->assertFalse($this->userModel->rehashPasswordIfNeeded(2, self::PASSWORD, $verified, $newHash));

        $row = $this->userModel->find(2);
        $this->assertNull($newHash);
        $this->assertSame($changed, $row['password']);
        $this->assertNotNull($row['remember_token']);
    }

    public function test_set_remember_token_superseded_hash_stores_nothing(): void
    {
        $verified = password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 10]);
        $this->storeHash(password_hash('changed meanwhile', PASSWORD_DEFAULT));

        $stored = $this->userModel->setRememberToken(2, str_repeat('b', 64), '2099-01-01 00:00:00', $verified);

        $this->assertFalse($stored);
        $this->assertSame(str_repeat('a', 64), $this->userModel->find(2)['remember_token']);
    }

    private function storeHash(string $hash): string
    {
        self::$pdo->prepare('UPDATE users SET password = ? WHERE id = 2')->execute([$hash]);
        $this->userModel->setRememberToken(2, str_repeat('a', 64), '2099-01-01 00:00:00');

        return $hash;
    }
}
