<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../Support/ContentAccessTestCase.php';

final class ContentAuthorizationRegressionTest extends ContentAccessTestCase
{
    #[DataProvider('readOnlyCases')]
    public function testReadAccessDoesNotBypassSubmissionRules(array $changes, int $attempts, int $mode): void
    {
        EsitTestAuth::$permissions = ['main.channels.20.read'];
        $pdo = $this->database(self::publishedProblem($changes), $attempts);
        self::assertFalse(ContentAccessHandler::canSubmitSolution($pdo, 10, [1], $mode));
    }

    public static function readOnlyCases(): array
    {
        return [
            'attempt limit' => [[], 3, 1],
            'archived task' => [['isarchived' => 1], 0, 1],
            'archived channel' => [['channel_archived' => 1], 0, 1],
            'unpublished task' => [['publish_time' => '2999-01-01 00:00:00'], 0, 1],
            'incompatible task type' => [['type' => 5], 0, 1],
            'silent without permission' => [[], 0, 2],
            'recheck without permission' => [[], 0, 3],
        ];
    }

    public function testMissingContentIsRejectedWithoutPhpWarning(): void
    {
        $pdo = $this->database(false);
        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            self::assertFalse(ContentAccessHandler::canSubmitSolution($pdo, 10, [1]));
        } finally {
            restore_error_handler();
        }
    }

    public function testReadAccessStillAllowsNormalValidSubmission(): void
    {
        EsitTestAuth::$permissions = ['main.channels.20.read'];
        self::assertTrue(ContentAccessHandler::canSubmitSolution($this->database(self::publishedProblem()), 10, [1]));
    }
}
