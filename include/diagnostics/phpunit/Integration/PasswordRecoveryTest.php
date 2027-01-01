<?php

declare(strict_types=1);

require_once __DIR__ . '/../Support/IsolatedMariaDbTestCase.php';
require_once __DIR__ . '/../../../app/handlers/RecoveryFunctionsHandler.php';

final class PasswordRecoveryTest extends IsolatedMariaDbTestCase
{
    private const MAIL = 'user@example.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo->exec('CREATE TEMPORARY TABLE PASSWORD_RECOVERY (
            REQUEST_ID INT AUTO_INCREMENT PRIMARY KEY,
            token VARCHAR(255) NOT NULL,
            mail VARCHAR(255) NOT NULL,
            expiration_time DATETIME NOT NULL DEFAULT (CURRENT_TIMESTAMP + INTERVAL 12 HOUR)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    }

    public function testGeneratedTokenCanBeUsedOnlyOnce(): void
    {
        $token = RecoveryFunctionsHandler::generate_recovery_token(self::MAIL);
        self::assertNotSame('', $token);
        self::assertTrue(RecoveryFunctionsHandler::verify_recovery_token(self::MAIL, $token));
        self::assertFalse(RecoveryFunctionsHandler::verify_recovery_token(self::MAIL, $token));
    }

    public function testWrongTokenOrMailDoesNotConsumeValidToken(): void
    {
        $this->pdo->prepare('INSERT INTO PASSWORD_RECOVERY (token, mail) VALUES (?, ?)')->execute(['valid-token', self::MAIL]);
        self::assertFalse(RecoveryFunctionsHandler::verify_recovery_token(self::MAIL, 'wrong-token'));
        self::assertFalse(RecoveryFunctionsHandler::verify_recovery_token('other@example.test', 'valid-token'));
        self::assertTrue(RecoveryFunctionsHandler::verify_recovery_token(self::MAIL, 'valid-token'));
    }

    public function testExpiredTokenIsRejected(): void
    {
        $this->pdo->prepare('INSERT INTO PASSWORD_RECOVERY (token, mail, expiration_time) VALUES (?, ?, CURRENT_TIMESTAMP - INTERVAL 1 SECOND)')->execute(['expired-token', self::MAIL]);
        self::assertFalse(RecoveryFunctionsHandler::verify_recovery_token(self::MAIL, 'expired-token'));
    }
}
