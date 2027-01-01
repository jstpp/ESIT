<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

abstract class IsolatedMariaDbTestCase extends TestCase
{
    protected ?PDO $pdo = null;
    private bool $hadPdo = false;
    private mixed $previousPdo = null;

    protected function setUp(): void
    {
        $dsn = getenv('ESIT_TEST_DSN');
        if ($dsn === false || $dsn === '') {
            self::markTestSkipped('Set ESIT_TEST_DSN to an isolated local MariaDB instance.');
        }
        if (!preg_match('/^mysql:host=(127\.0\.0\.1|localhost);port=[0-9]+;dbname=esit_phpunit;charset=utf8mb4$/D', $dsn)) {
            self::fail('Refusing to connect: DSN must point to local esit_phpunit.');
        }
        $user = getenv('ESIT_TEST_DB_USER');
        $password = getenv('ESIT_TEST_DB_PASSWORD');
        if ($user !== 'esit_test' || $password === false) {
            self::fail('Use dedicated esit_test credentials.');
        }
        $this->pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $this->hadPdo = array_key_exists('pdo', $GLOBALS);
        $this->previousPdo = $GLOBALS['pdo'] ?? null;
        $GLOBALS['pdo'] = $this->pdo;
    }

    protected function tearDown(): void
    {
        if ($this->pdo !== null) {
            if ($this->hadPdo) {
                $GLOBALS['pdo'] = $this->previousPdo;
            } else {
                unset($GLOBALS['pdo']);
            }
        }
        $this->pdo = null;
    }
}
