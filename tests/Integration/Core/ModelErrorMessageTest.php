<?php

declare(strict_types=1);

namespace Tests\Integration\Core;

use App\Core\Model;
use App\Models\Role;
use Tests\IntegrationTestCase;

class ModelErrorMessageTest extends IntegrationTestCase
{
    private string $logFile;
    private string|false $previousLog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logFile = tempnam(sys_get_temp_dir(), 'modelerr');
        $this->previousLog = ini_set('error_log', $this->logFile);
    }

    protected function tearDown(): void
    {
        ini_set('error_log', $this->previousLog === false ? '' : $this->previousLog);
        @unlink($this->logFile);
        parent::tearDown();
    }

    public function test_pdo_failure_exposes_generic_message_and_logs_detail(): void
    {
        $model = new class () extends Model {
            protected $table = 'zz_missing_table';
        };

        $this->assertFalse($model->find(1));

        $this->assertSame(Model::GENERIC_ERROR, $model->getLastError());
        $this->assertStringNotContainsString('zz_missing_table', $model->getLastError());
        $this->assertStringNotContainsString('SQLSTATE', $model->getLastError());
        $this->assertStringContainsString('zz_missing_table', (string) file_get_contents($this->logFile));
    }

    public function test_business_message_is_preserved(): void
    {
        $role = new Role();

        $this->assertFalse($role->create(['name' => 'Administrator', 'description' => '']));

        $this->assertSame('A role with this name already exists.', $role->getLastError());
        $this->assertSame('', (string) file_get_contents($this->logFile));
    }
}
