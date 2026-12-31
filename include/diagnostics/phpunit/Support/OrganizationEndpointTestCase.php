<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

abstract class OrganizationEndpointTestCase extends TestCase
{
    protected function outcome(string $endpoint, array $case): string
    {
        $process = proc_open(
            [PHP_BINARY, '-d', 'display_errors=stderr', __DIR__ . '/../Fixtures/organization-endpoint.php',
                $endpoint, base64_encode(json_encode($case, JSON_THROW_ON_ERROR))],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);
        self::assertSame(0, $status, $stderr);
        self::assertSame('', trim($stderr), 'Unexpected PHP diagnostic: ' . $stderr);
        $response = json_decode($stdout, true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('outcome', $response);
        return $response['outcome'];
    }
}
