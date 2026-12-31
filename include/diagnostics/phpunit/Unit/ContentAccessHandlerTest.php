<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../Support/ContentAccessTestCase.php';

final class ContentAccessHandlerTest extends ContentAccessTestCase
{
    public function testTransactionIsRequired(): void
    {
        $this->expectException(LogicException::class);
        ContentAccessHandler::canSubmitSolution($this->database(self::publishedProblem(), inTransaction: false), 10, [1]);
    }

    public function testAnonymousUserCannotSubmit(): void
    {
        EsitTestAuth::$loggedIn = false;
        self::assertFalse(ContentAccessHandler::canSubmitSolution($this->database(self::publishedProblem()), 10, [1]));
    }

    public function testMissingUserCannotSubmit(): void
    {
        self::assertFalse(ContentAccessHandler::canSubmitSolution($this->database(self::publishedProblem(), userExists: false), 10, [1]));
    }

    #[DataProvider('invalidIdentifiers')]
    public function testRejectsInvalidInput(int $id, int $mode): void
    {
        self::assertFalse(ContentAccessHandler::canSubmitSolution($this->database(self::publishedProblem()), $id, [1], $mode));
    }

    public static function invalidIdentifiers(): array
    {
        return [
            'zero problem' => [0, 1],
            'negative problem' => [-1, 1],
            'invalid mode' => [10, 4],
        ];
    }

    #[DataProvider('normalSubmissions')]
    public function testNormalSubmission(array $changes, int $attempts, bool $expected): void
    {
        $pdo = $this->database(self::publishedProblem($changes), $attempts);
        self::assertSame($expected, ContentAccessHandler::canSubmitSolution($pdo, 10, [1]));
    }

    public static function normalSubmissions(): array
    {
        return [
            'first attempt' => [[], 0, true],
            'last allowed attempt' => [[], 2, true],
            'limit reached' => [[], 3, false],
            'limit exceeded' => [[], 4, false],
            'archived problem' => [['isarchived' => 1], 0, false],
            'archived channel' => [['channel_archived' => 1], 0, false],
            'incorrect type' => [['type' => 5], 0, false],
            'future content' => [['publish_time' => '2999-01-01 00:00:00'], 0, false],
            'future set' => [['set_publish' => '2999-01-01 00:00:00'], 0, false],
            'future channel' => [['channel_publish' => '2999-01-01 00:00:00'], 0, false],
            'invalid date' => [['publish_time' => 'invalid-date'], 0, false],
        ];
    }

    #[DataProvider('specialModes')]
    public function testSpecialSubmissionModes(int $mode, int $type, array $permissions, bool $expected): void
    {
        EsitTestAuth::$permissions = $permissions;
        $pdo = $this->database(self::publishedProblem(['type' => $type]));
        self::assertSame($expected, ContentAccessHandler::canSubmitSolution($pdo, 10, [$type], $mode));
    }

    public static function specialModes(): array
    {
        return [
            'silent denied' => [2, 1, [], false],
            'silent allowed' => [2, 1, ['main.solutions.exec.silent'], true],
            'recheck denied' => [3, 1, [], false],
            'algorithm recheck' => [3, 1, ['main.solutions.exec.recheck'], true],
            'SQL recheck' => [3, 8, ['main.solutions.exec.recheck'], true],
            'unsupported recheck' => [3, 5, ['main.solutions.exec.recheck'], false],
        ];
    }

    #[DataProvider('availabilityCases')]
    public function testProblemsetAvailability(array|false $set, bool $expected): void
    {
        $result = ContentAccessHandler::checkProblemsetAvailability(30, $this->database(false, problemset: $set));
        self::assertSame($expected, $result['is_available']);
    }

    public static function availabilityCases(): array
    {
        return [
            'not found' => [false, false],
            'malformed JSON' => [['channel_id' => 20, 'depends_on' => '{'], false],
            'no prerequisite' => [['channel_id' => 20, 'depends_on' => '{"type":"none"}'], true],
            'empty prerequisite set' => [['channel_id' => 20, 'depends_on' => '{"type":"set","id":31}', 'title' => 'Prerequisite'], false],
        ];
    }

    #[DataProvider('prerequisiteScores')]
    public function testPrerequisiteRequiresHalfPointsOnEveryTask(array $scores, bool $expected): void
    {
        $pdo = $this->database(
            false,
            problemset: ['channel_id' => 20, 'depends_on' => '{"type":"set","id":31}', 'title' => 'Prerequisite'],
            prerequisiteProblems: [['CONTENT_ID' => 11, 'maxpoints' => 100], ['CONTENT_ID' => 12, 'maxpoints' => 100]],
            scores: $scores
        );
        self::assertSame($expected, ContentAccessHandler::checkProblemsetAvailability(30, $pdo)['is_available']);
    }

    public static function prerequisiteScores(): array
    {
        return [
            'both pass' => [[11 => 50, 12 => 100], true],
            'one fails' => [[11 => 100, 12 => 49], false],
            'not graded' => [[11 => 100, 12 => -1], false],
            'missing attempt' => [[11 => 100], false],
        ];
    }

    public function testSilentPreviewWithChannelReadAccess(): void
    {
        EsitTestAuth::$permissions = [
            'main.channels.20.read',
            'main.solutions.exec.silent'
        ];

        $pdo = $this->database(
            self::publishedProblem([
                'publish_time' => '2999-01-01 00:00:00'
            ])
        );

        self::assertTrue(
            ContentAccessHandler::canSubmitSolution(
                $pdo,
                10,
                [1],
                2
            )
        );
    }
}
