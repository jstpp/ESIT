<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WorkerResultTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../Support/WorkerFunctions.php';
    }

    private string $root;
    private array $env;

    protected function setUp(): void
    {
        $this->env = $_ENV;
        $this->root = sys_get_temp_dir() . '/esit-worker-test-' . bin2hex(random_bytes(12));
        self::assertTrue(mkdir($this->root, 0700));
        $_ENV['STORAGE_DRIVER'] = 'local';
        $_ENV['STORAGE_LOCAL_ROOT'] = $this->root;

        foreach (['content/alg/10/out', 'content/submissions/20/time', 'content/submissions/20/output'] as $dir) {
            self::assertTrue(StorageHandler::mkdir($dir, 0700, true));
        }
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
        if (isset($this->root) && is_dir($this->root)) {
            StorageHandler::deleteLocalDirectory($this->root);
        }
        unset($GLOBALS['anws_correct'], $GLOBALS['anws_wrong'], $GLOBALS['anws_resource'], $GLOBALS['anws_syserror']);
    }

    #[DataProvider('evaluations')]
    public function testEvaluatesAndWeightsResults(
        string $lang,
        string $expected,
        ?string $actual,
        int $returnCode,
        int $savedReturnCode,
        array $counts,
        string $status = 'ok'
    ): void {
        self::assertSame(strlen($expected), StorageHandler::put('content/alg/10/out/1.out', $expected));
        self::assertSame(2, StorageHandler::put('content/submissions/20/time/1.log', "1\n"));
        if ($actual !== null) {
            self::assertSame(strlen($actual), StorageHandler::put('content/submissions/20/output/1.log', $actual));
        }

        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())
            ->method('execute')
            ->with(self::callback(static function (array $params) use ($counts, $savedReturnCode): bool {
                self::assertSame(20, $params['sid']);
                self::assertSame(1, $params['tid']);
                self::assertSame($savedReturnCode, $params['returncode']);
                self::assertSame($counts, [$params['ac'], $params['aw'], $params['ar'], $params['ae']]);
                return true;
            }))
            ->willReturn(true);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())
            ->method('prepare')
            ->with(self::stringContains('INSERT INTO RESULTS'))
            ->willReturn($statement);

        $keys = ['anws_correct', 'anws_wrong', 'anws_resource', 'anws_syserror'];
        foreach ($keys as $key) {
            $GLOBALS[$key] = 0;
        }

        $weight = 6;
        evaluate([
            'submission_id' => 20,
            'problem_id' => 10,
            'submission_lang' => $lang,
            'status' => $status,
            'tests' => [['TEST_ID' => 1, 'weight' => $weight, 'returncode' => $returnCode]]
        ], $pdo);

        $total = array_sum($counts);
        foreach ($keys as $index => $key) {
            self::assertEqualsWithDelta($counts[$index] / $total * $weight, $GLOBALS[$key], 0.000001);
        }
    }

    public static function evaluations(): iterable
    {
        yield 'correct' => ['cpp', "a\nb\n", "a\nb\n", 0, 0, [2, 0, 0, 0]];
        yield 'partial' => ['cpp', "a\nb\n", "a\nx\n", 0, 0, [1, 1, 0, 0]];
        yield 'missing line' => ['cpp', "a\nb\n", "a\n", 0, 0, [1, 1, 0, 0]];
        yield 'extra line' => ['cpp', "a\nb\n", "a\nb\nx\n", 0, 0, [2, 1, 0, 0]];
        yield 'line endings' => ['cpp', "a\nb\n", "a\r\nb\r\n", 0, 0, [2, 0, 0, 0]];
        yield 'execution error' => ['cpp', "a\nb\n", null, 1, 1, [0, 2, 0, 0]];
        yield 'resource error' => ['cpp', "a\nb\n", null, 137, 137, [0, 0, 2, 0]];
        yield 'system error' => ['cpp', "a\nb\n", null, 255, 255, [0, 0, 0, 1]];
        yield 'worker failed' => ['cpp', "a\n", null, 0, 255, [0, 0, 0, 1], 'fail'];
        yield 'output missing' => ['cpp', "a\n", null, 0, 255, [0, 0, 0, 1]];
        yield 'output too large' => ['cpp', "a\n", str_repeat('x', 2 * 1024 * 1024 + 1), 0, 137, [0, 0, 1, 0]];
        yield 'SQL reordered rows' => ['sql', '{"columns":1,"rows":[[1],[2]]}', '{"columns":1,"rows":[[2],[1]]}', 0, 0, [2, 0, 0, 0]];
        yield 'SQL partial' => ['sql', '{"columns":1,"rows":[[1],[2]]}', '{"columns":1,"rows":[[1],[3]]}', 0, 0, [1, 1, 0, 0]];
    }
}
