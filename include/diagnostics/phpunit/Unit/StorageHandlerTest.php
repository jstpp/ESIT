<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StorageHandlerTest extends TestCase
{
    private string $root;
    private string $output;
    private array $env;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/esit-phpunit-' . bin2hex(random_bytes(12));
        self::assertTrue(mkdir($this->root, 0700));
        $this->env = $_ENV;
        $_ENV['STORAGE_DRIVER'] = 'local';
        $_ENV['STORAGE_LOCAL_ROOT'] = $this->root;
        $this->output = $this->root . '/out';
        self::assertTrue(mkdir($this->output, 0700));
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
        if (isset($this->root) && is_dir($this->root)) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $file) {
                if ($file->isDir() && !$file->isLink()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }
            rmdir($this->root);
        }
    }

    private function zip(array $entries): string
    {
        $path = $this->root . '/fixture.zip';
        $zip = new ZipArchive();
        self::assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        foreach ($entries as $name => $data) {
            self::assertTrue($zip->addFromString($name, $data));
        }
        self::assertTrue($zip->close());
        return $path;
    }

    public function testRoundTripBinaryFile(): void
    {
        $path = 'data.bin';
        $bytes = "ESIT\x00\xff";
        self::assertSame(strlen($bytes), StorageHandler::put($path, $bytes));
        self::assertTrue(StorageHandler::exists($path));
        self::assertSame(strlen($bytes), StorageHandler::size($path));
        self::assertSame($bytes, StorageHandler::get($path));
        self::assertTrue(StorageHandler::delete($path));
        self::assertFalse(StorageHandler::exists($path));
    }

    public function testFopenReadsCorrectContent(): void
    {
        $path = 'file.txt';
        file_put_contents(StorageHandler::objectPath($path), 'ESIT');
        $stream = StorageHandler::fopen($path, 'rb');
        self::assertIsResource($stream);
        try {
            self::assertSame('ESIT', stream_get_contents($stream));
        } finally {
            fclose($stream);
        }
    }

    public function testReadfileOutputsStorageObject(): void
    {
        self::assertSame(4, StorageHandler::put('download.txt', 'ESIT'));
        $this->expectOutputString('ESIT');
        self::assertSame(4, StorageHandler::readfile('download.txt'));
    }

    public function testCopyDirectoryPreservesNestedContent(): void
    {
        mkdir($this->root . '/source/nested', 0700, true);
        file_put_contents($this->root . '/source/nested/file.txt', 'payload');
        self::assertTrue(StorageHandler::copyDirectory('source', 'copy'));
        self::assertSame('payload', file_get_contents($this->root . '/copy/nested/file.txt'));
    }

    public function testDeleteDirectoryRemovesTree(): void
    {
        mkdir($this->root . '/tree/nested', 0700, true);
        file_put_contents($this->root . '/tree/nested/file.txt', 'payload');
        self::assertTrue(StorageHandler::deleteDirectory('tree'));
        self::assertDirectoryDoesNotExist($this->root . '/tree');
        self::assertFalse(StorageHandler::deleteDirectory('missing'));
    }

    public function testExtractsValidZip(): void
    {
        $path = $this->zip(['hello.txt' => 'hello', 'nested/data.txt' => 'data']);
        self::assertTrue(StorageHandler::extractZip($path, $this->output));
        self::assertSame('hello', file_get_contents($this->output . '/hello.txt'));
        self::assertSame('data', file_get_contents($this->output . '/nested/data.txt'));
    }

    public function testRejectsCorruptZip(): void
    {
        $path = $this->root . '/corrupt.zip';
        file_put_contents($path, 'not a zip archive');
        self::assertFalse(StorageHandler::extractZip($path, $this->output));
    }

    public function testRejectsMissingDestination(): void
    {
        self::assertFalse(StorageHandler::extractZip(
            $this->zip(['file.txt' => 'data']),
            $this->root . '/absent'
        ));
    }

    public function testObjectPathWithLocalBackend(): void
    {
        $key = StorageHandler::contentDir('alg', 42) . '/pdf/42.pdf';
        self::assertSame('content/alg/42/pdf/42.pdf', $key);
        self::assertSame($this->root . '/' . $key, StorageHandler::objectPath($key));
        self::assertTrue(StorageHandler::mkdir(dirname($key), 0700, true));
        self::assertSame(4, StorageHandler::put($key, 'ESIT'));
        self::assertSame('ESIT', StorageHandler::get($key));
        $this->expectException(InvalidArgumentException::class);
        StorageHandler::objectPath('../outside.bin');
    }

    public function testAbsolutePathIsNotAKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        StorageHandler::get($this->root . '/file.txt');
    }

    public function testWorkerArchiveLayout(): void
    {
        $root = StorageHandler::contentDir('alg', 42);
        foreach (['in/1.in', 'out/1.out', 'sqlite/1.sqlite', 'pdf/42.pdf'] as $name) {
            self::assertTrue(StorageHandler::mkdir($root . '/' . dirname($name), 0700, true));
            self::assertSame(4, StorageHandler::put($root . '/' . $name, 'ESIT'));
        }
        $bytes = StorageHandler::zipDirectories($root, ['in', 'out', 'sqlite']);
        self::assertSame(strlen($bytes), StorageHandler::put('worker.zip', $bytes));
        $zip = new ZipArchive();
        self::assertTrue($zip->open(StorageHandler::objectPath('worker.zip')));
        try {
            foreach (['in/1.in', 'out/1.out', 'sqlite/1.sqlite'] as $name) {
                self::assertSame('ESIT', $zip->getFromName($name));
            }
            self::assertFalse($zip->locateName('pdf/42.pdf'));
        } finally {
            $zip->close();
        }
    }

    #[DataProvider('unsafeNames')]
    public function testRejectsTraversal(string $entry): void
    {
        $path = $this->zip([$entry => 'outside']);
        self::assertFalse(StorageHandler::extractZip($path, $this->output));
        self::assertFileDoesNotExist($this->root . '/outside.txt');
        self::assertSame(['.', '..'], scandir($this->output));
    }

    public static function unsafeNames(): array
    {
        return [
            'parent directory' => ['../outside.txt'],
            'backslash traversal' => ['..\\outside.txt'],
            'nested parent' => ['nested/../../outside.txt'],
            'parent segment' => ['nested/..'],
            'absolute' => ['/outside.txt'],
        ];
    }

    #[DataProvider('limits')]
    public function testRejectsArchiveExceedingLimits(int $maxFiles, int $maxUncompressed, int $maxZip): void
    {
        $path = $this->zip(['one.txt' => 'abcd', 'two.txt' => 'efgh']);
        self::assertFalse(StorageHandler::extractZip($path, $this->output, $maxFiles, $maxUncompressed, $maxZip));
        self::assertSame(['.', '..'], scandir($this->output));
    }

    public static function limits(): array
    {
        return [
            'entry count' => [1, 100000, 100000],
            'uncompressed size' => [10, 7, 100000],
            'compressed size' => [10, 100000, 1],
        ];
    }
}
