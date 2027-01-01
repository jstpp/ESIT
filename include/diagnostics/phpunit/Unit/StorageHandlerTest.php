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
        self::assertTrue(StorageHandler::isDirectory($root . '/in'));
        self::assertSame(['1.in'], StorageHandler::listFiles($root . '/in'));
        $bytes = StorageHandler::zipDirectories($root, ['in', 'out', 'sqlite']);
        self::assertSame(strlen($bytes), StorageHandler::put('worker.zip', $bytes));
        self::assertTrue(StorageHandler::extractStorageZip('worker.zip', 'out'));
        self::assertSame('ESIT', StorageHandler::get('out/in/1.in'));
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

    public function testPublicContentDelivery(): void
    {
        foreach (
            [
            'portal/resources/1/1.pdf' => 'public-pdf',
            'content/alg/1/pdf/1.pdf' => 'private-pdf'
            ] as $key => $body
        ) {
            self::assertTrue(StorageHandler::mkdir(dirname($key), 0700, true));
            self::assertSame(strlen($body), StorageHandler::put($key, $body));
        }
        $endpoint = realpath(dirname(__DIR__, 3) . '/app/content_delivery/get_content.php');
        self::assertNotFalse($endpoint);
        $script = <<<'PHP'
$_ENV['STORAGE_DRIVER'] = 'local';
$_ENV['STORAGE_LOCAL_ROOT'] = $argv[2];
$_SERVER['SCRIPT_FILENAME'] = $argv[1];
$_SERVER['REQUEST_METHOD'] = $argv[3];
$_SERVER['REQUEST_URI'] = $argv[4];
$_GET = ['mode' => 'pdffile', 'cid' => '1'];
ob_start();
register_shutdown_function(static function (): void {
    echo json_encode([http_response_code() ?: 200, ob_get_clean()], JSON_THROW_ON_ERROR);
});
require $argv[1];
PHP;
        foreach (
            [
            ['GET', '/include/resources/1/1.pdf', [200, 'public-pdf']],
            ['HEAD', '/include/resources/1/1.pdf', [200, '']],
            ['GET', '/content/alg/1/pdf/1.pdf?mode=pdffile&cid=1', [404, '']],
            ['GET', '/include/resources/1/%2e%2e/1.pdf', [404, '']],
            ['POST', '/include/resources/1/1.pdf', [405, '']]
            ] as [$method, $uri, $expected]
        ) {
            $process = proc_open(
                [PHP_BINARY, '-d', 'display_errors=stderr', '-r', $script, $endpoint, $this->root, $method, $uri],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes
            );
            self::assertIsResource($process);
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process), $stderr);
            self::assertSame('', trim($stderr), $uri);
            self::assertSame($expected, json_decode($stdout, true, 512, JSON_THROW_ON_ERROR), $uri);
        }
    }
}
