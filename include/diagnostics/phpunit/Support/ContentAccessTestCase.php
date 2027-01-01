<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

abstract class ContentAccessTestCase extends TestCase
{
    protected function setUp(): void
    {
        EsitTestAuth::reset();
    }

    protected function tearDown(): void
    {
        EsitTestAuth::reset();
        $_SESSION = [];
    }

    protected static function publishedProblem(array $overrides = []): array
    {
        return array_replace([
            'CONTENT_ID' => 10,
            'type' => 1,
            'channel_id' => 20,
            'problemset' => 30,
            'isarchived' => 0,
            'channel_archived' => 0,
            'publish_time' => '2000-01-01 00:00:00',
            'set_publish' => '2000-01-01 00:00:00',
            'channel_publish' => '2000-01-01 00:00:00',
            'author_id' => 'another-user',
            'maxattempts' => 3,
        ], $overrides);
    }

    /** Query-specific stubs deliberately exercise real ContentAccessHandler code. */
    protected function database(
        array|false $problem,
        int $attempts = 0,
        array|false|null $problemset = null,
        bool $inTransaction = true,
        bool $userExists = true,
        array $prerequisiteProblems = [],
        array $scores = []
    ): PDO {
        $pdo = $this->createStub(PDO::class);
        $pdo->method('inTransaction')->willReturn($inTransaction);
        $pdo->method('prepare')->willReturnCallback(function (string $sql) use (
            $problem,
            $attempts,
            $problemset,
            $userExists,
            $prerequisiteProblems,
            $scores
        ): PDOStatement {
            $statement = $this->createStub(PDOStatement::class);
            $statement->method('execute')->willReturn(true);
            if (str_contains($sql, 'SELECT USER_ID FROM USERS')) {
                $statement->method('fetchColumn')->willReturn($userExists ? EsitTestAuth::USER_ID : false);
            } elseif (str_contains($sql, 'FROM CONTENT') && str_contains($sql, 'JOIN PROBLEMSETS')) {
                $statement->method('fetch')->willReturn($problem);
            } elseif (str_contains($sql, 'SELECT * FROM PROBLEMSETS')) {
                $statement->method('fetch')->willReturn($problemset ?? [
                    'SET_ID' => 30, 'channel_id' => 20, 'depends_on' => '{"type":"none"}', 'title' => 'Test set',
                ]);
            } elseif (str_contains($sql, 'SELECT CONTENT_ID, maxpoints FROM CONTENT')) {
                $statement->method('fetchAll')->willReturn($prerequisiteProblems);
            } elseif (str_contains($sql, 'SELECT MAX(score)')) {
                $statement = $this->createStub(PDOStatement::class);
                $active = null;
                $statement->method('execute')->willReturnCallback(function (?array $params = null) use (&$active): bool {
                    $active = $params['pid'] ?? null;
                    return true;
                });
                $statement->method('fetch')->willReturnCallback(function () use (&$active, $scores): array {
                    return ['maxscore' => $scores[$active] ?? null];
                });
            } elseif (str_contains($sql, 'SELECT COUNT(*) FROM SUBMISSIONS')) {
                $statement->method('fetchColumn')->willReturn($attempts);
            } else {
                throw new LogicException('Unrecognised query in fixture: ' . $sql);
            }
            return $statement;
        });
        return $pdo;
    }
}
