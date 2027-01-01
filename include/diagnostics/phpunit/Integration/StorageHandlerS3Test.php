<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class StorageHandlerS3Test extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testS3RoundTrip(): void
    {
        $endpoint = getenv('ESIT_TEST_S3_ENDPOINT');
        if (!$endpoint) {
            self::markTestSkipped('Start the isolated S3 test server first.');
        }
        self::assertContains($endpoint, ['http://s3:8333', 'http://127.0.0.1:8333']);

        # Never use production S3 configuration for this test:)
        $_ENV = array_replace($_ENV, [
            'STORAGE_DRIVER' => 's3',
            'S3_ENDPOINT' => $endpoint,
            'S3_BUCKET' => 'esit-test',
            'S3_REGION' => 'us-east-1',
            'S3_PATH_STYLE' => 'true',
            'AWS_ACCESS_KEY_ID' => 'esit-test',
            'AWS_SECRET_ACCESS_KEY' => 'esit-test-secret',
            'AWS_SESSION_TOKEN' => ''
        ]);

        $key = 'phpunit/' . bin2hex(random_bytes(16)) . '.bin';
        $data = "ESIT\x00\xff";
        try {
            self::assertFalse(StorageHandler::exists($key));
            self::assertSame(strlen($data), StorageHandler::put($key, $data));
            self::assertTrue(StorageHandler::exists($key));
            self::assertSame(strlen($data), StorageHandler::size($key));
            self::assertSame($data, StorageHandler::get($key));

            $input = fopen('php://temp', 'w+b');
            self::assertIsResource($input);
            try {
                fwrite($input, 'updated');
                rewind($input);
                self::assertSame(7, StorageHandler::put($key, $input));
                self::assertIsResource($input);
            } finally {
                if (is_resource($input)) {
                    fclose($input);
                }
            }

            $stream = StorageHandler::fopen($key, 'rb');
            self::assertIsResource($stream);
            try {
                self::assertSame('updated', stream_get_contents($stream));
            } finally {
                fclose($stream);
            }
            self::assertSame(7, StorageHandler::size($key));
        } finally {
            StorageHandler::delete($key);
        }
        self::assertFalse(StorageHandler::exists($key));
    }
}
