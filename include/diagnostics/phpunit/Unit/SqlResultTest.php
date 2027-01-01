<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SqlResultTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../Support/WorkerFunctions.php';
    }

    private static function encodeResult(array $rows, int $columns = 1): string
    {
        return json_encode(
            ['columns' => $columns, 'rows' => $rows],
            JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION
        );
    }

    #[DataProvider('comparisons')]
    public function testCompareResults(string $expected, string $actual, array $counts): void
    {
        self::assertSame($counts, compare_sql_results($expected, $actual));
    }

    public static function comparisons(): iterable
    {
        yield 'same rows' => [self::encodeResult([[1], [2]]), self::encodeResult([[1], [2]]), [2, 0]];
        yield 'different order' => [self::encodeResult([[1], [2]]), self::encodeResult([[2], [1]]), [2, 0]];
        yield 'missing row' => [self::encodeResult([[1], [2]]), self::encodeResult([[1]]), [1, 1]];
        yield 'extra row' => [self::encodeResult([[1]]), self::encodeResult([[1], [2]]), [1, 1]];
        yield 'duplicate rows count' => [self::encodeResult([[1], [1]]), self::encodeResult([[1]]), [1, 1]];
        yield 'different values' => [self::encodeResult([[1]]), self::encodeResult([[2]]), [0, 1]];
        yield 'empty results' => [self::encodeResult([]), self::encodeResult([]), [1, 0]];
        yield 'empty actual' => [self::encodeResult([[1]]), self::encodeResult([]), [0, 1]];
        yield 'column count' => [self::encodeResult([[1, 2]], 2), self::encodeResult([[1]]), [0, 1]];
        yield 'column order' => [self::encodeResult([[1, 2]], 2), self::encodeResult([[2, 1]], 2), [0, 1]];
        yield 'null differs from empty string' => [self::encodeResult([[null]]), self::encodeResult([['']]), [0, 1]];
        yield 'integer differs from text' => [self::encodeResult([[1]]), self::encodeResult([['1']]), [0, 1]];
        yield 'integer differs from real' => [self::encodeResult([[1]]), self::encodeResult([[1.0]]), [0, 1]];
        yield 'same real' => [self::encodeResult([[1.5]]), self::encodeResult([[1.5]]), [1, 0]];
        yield 'same blob' => [self::encodeResult([[['blob_hex' => '00ff']]]), self::encodeResult([[['blob_hex' => '00ff']]]), [1, 0]];
        yield 'blob differs from text' => [self::encodeResult([[['blob_hex' => '00ff']]]), self::encodeResult([['00ff']]), [0, 1]];
    }

    #[DataProvider('invalidResults')]
    public function testRejectsInvalidResult(string $json, string $exception): void
    {
        $this->expectException($exception);
        sql_result_signature($json);
    }

    public static function invalidResults(): iterable
    {
        yield 'malformed JSON' => ['{', JsonException::class];
        yield 'not an object' => ['[]', InvalidArgumentException::class];
        yield 'missing rows' => ['{"columns":1}', InvalidArgumentException::class];
        yield 'extra field' => ['{"columns":1,"rows":[],"extra":0}', InvalidArgumentException::class];
        yield 'zero columns' => [self::encodeResult([], 0), InvalidArgumentException::class];
        yield 'too many columns' => [self::encodeResult([], 101), InvalidArgumentException::class];
        yield 'too many rows' => [self::encodeResult(array_fill(0, 10001, [1])), InvalidArgumentException::class];
        yield 'wrong width' => [self::encodeResult([[1, 2]]), InvalidArgumentException::class];
        yield 'boolean' => [self::encodeResult([[true]]), InvalidArgumentException::class];
        yield 'array value' => [self::encodeResult([[[1]]]), InvalidArgumentException::class];
        yield 'invalid blob' => [self::encodeResult([[['blob_hex' => 'zz']]]), InvalidArgumentException::class];
        yield 'odd blob length' => [self::encodeResult([[['blob_hex' => 'a']]]), InvalidArgumentException::class];
        yield 'oversized JSON' => [str_repeat(' ', 1024 * 1024 + 1), RuntimeException::class];
    }
}
