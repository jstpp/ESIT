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

        $root = 'phpunit/' . bin2hex(random_bytes(16));
        $key = "$root/file.bin";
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
            $this->expectOutputString('updated');
            self::assertSame(7, StorageHandler::readfile($key));

            self::assertTrue(StorageHandler::delete($key));
            self::assertFalse(StorageHandler::exists($key));
            self::assertTrue(StorageHandler::mkdir("$root/alg/in", 0750, true));
            self::assertTrue(StorageHandler::mkdir("$root/alg/out", 0750, true));
            self::assertSame(4, StorageHandler::put("$root/alg/in/1.in", 'ESIT'));
            self::assertSame(['1.in'], StorageHandler::listFiles("$root/alg/in"));
            self::assertTrue(StorageHandler::copyDirectory("$root/alg", "$root/copy"));
            self::assertTrue(StorageHandler::isDirectory("$root/copy/out"));
            self::assertSame('ESIT', StorageHandler::get("$root/copy/in/1.in"));

            $bytes = StorageHandler::zipDirectories("$root/alg", ['in', 'out']);
            self::assertSame(strlen($bytes), StorageHandler::put("$root/worker.zip", $bytes));
            self::assertTrue(StorageHandler::extractStorageZip("$root/worker.zip", "$root/result"));
            self::assertSame('ESIT', StorageHandler::get("$root/result/in/1.in"));
            self::assertTrue(StorageHandler::isDirectory("$root/result/out"));

            $temporary = tempnam(sys_get_temp_dir(), 'esit-test-');
            self::assertNotFalse($temporary);
            try {
                $zip = new ZipArchive();
                self::assertTrue($zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE));
                self::assertTrue($zip->addFromString('misc/Main$Inner.class', 'class'));
                self::assertTrue($zip->close());
                $bytes = file_get_contents($temporary);
                self::assertIsString($bytes);
                self::assertSame(strlen($bytes), StorageHandler::put("$root/java.zip", $bytes));
                self::assertTrue(StorageHandler::extractStorageZip("$root/java.zip", "$root/result"));
                self::assertSame(['Main$Inner.class'], StorageHandler::listFiles("$root/result/misc"));
                self::assertTrue($zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE));
                self::assertTrue($zip->addFromString('../escape.txt', 'invalid'));
                self::assertTrue($zip->close());
                $bytes = file_get_contents($temporary);
                self::assertIsString($bytes);
                self::assertSame(strlen($bytes), StorageHandler::put("$root/invalid.zip", $bytes));
                self::assertFalse(StorageHandler::extractStorageZip("$root/invalid.zip", "$root/result"));
                self::assertFalse(StorageHandler::exists("$root/escape.txt"));
            } finally {
                unlink($temporary);
            }
        } finally {
            StorageHandler::deleteDirectory($root);
        }
        self::assertFalse(StorageHandler::isDirectory($root));
    }
}
