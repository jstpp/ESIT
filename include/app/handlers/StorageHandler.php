<?php

final class StorageHandler
{
    private static function env(string $name, string $default = ''): string
    {
        return $_ENV[$name] ?? (($value = getenv($name)) === false ? $default : $value);
    }

    private static function isS3(): bool
    {
        return match (strtolower(self::env('STORAGE_DRIVER', 'local'))) {
            'local' => false,
            's3' => true,
            default => throw new RuntimeException('Invalid storage driver.')
        };
    }

    private static function validateKey(string $key): string
    {
        if (!preg_match('~\A[a-zA-Z0-9_-][a-zA-Z0-9._-]*(?:/[a-zA-Z0-9_-][a-zA-Z0-9._-]*)*\z~', $key)) {
            throw new InvalidArgumentException('Invalid storage key.');
        }
        return $key;
    }

    private static function s3(): \Aws\S3\S3Client
    {
        static $client;
        if ($client === null) {
            require_once dirname(__DIR__, 3) . '/public/app/modules/composer/vendor/autoload.php';
            $config = [
                'version' => 'latest',
                'region' => self::env('S3_REGION', 'eu-central-1'),
                'use_path_style_endpoint' => filter_var(self::env('S3_PATH_STYLE'), FILTER_VALIDATE_BOOLEAN)
            ];
            if (self::env('S3_ENDPOINT') !== '') {
                $config['endpoint'] = self::env('S3_ENDPOINT');
            }
            if (self::env('AWS_ACCESS_KEY_ID') !== '') {
                $config['credentials'] = [
                    'key' => self::env('AWS_ACCESS_KEY_ID'),
                    'secret' => self::env('AWS_SECRET_ACCESS_KEY')
                ];
                if (self::env('AWS_SESSION_TOKEN') !== '') {
                    $config['credentials']['token'] = self::env('AWS_SESSION_TOKEN');
                }
            }
            $client = new \Aws\S3\S3Client($config);
            $client->registerStreamWrapper();
        }
        return $client;
    }

    private static function bucket(): string
    {
        $bucket = self::env('S3_BUCKET');
        if (!preg_match('~\A[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]\z~', $bucket)) {
            throw new RuntimeException('Invalid or missing S3_BUCKET.');
        }
        return $bucket;
    }

    private static function s3Object(string $key): array
    {
        return ['Bucket' => self::bucket(), 'Key' => self::validateKey($key)];
    }

    private static function readPath(string $key): string
    {
        if (!self::isS3()) {
            return self::objectPath($key);
        }
        self::s3();
        return 's3://' . self::bucket() . '/' . self::validateKey($key);
    }

    public static function objectPath(string $key): string
    {
        if (self::isS3()) {
            throw new RuntimeException('S3 objects do not have local paths.');
        }
        self::validateKey($key);

        $root = $_ENV['STORAGE_LOCAL_ROOT'] ?? (getenv('STORAGE_LOCAL_ROOT') ?: dirname(__DIR__, 3) . '/storage');
        $root = rtrim($root, '/');

        if (!str_starts_with($root, '/')) {
            throw new InvalidArgumentException('Use an absolute storage root.');
        }

        foreach (explode('/', $key) as $part) {
            $root .= '/' . $part;
            if (is_link($root)) {
                throw new InvalidArgumentException('Symbolic link in storage path.');
            }
        }
        return $root;
    }

    public static function contentDir(string $area, int $id): string
    {
        $areas = ['alg', 'ctf-public', 'ctf-private', 'submissions', 'video'];
        if ($id < 1 || !in_array($area, $areas, true)) {
            throw new InvalidArgumentException('Invalid content path.');
        }
        return "content/$area/$id";
    }

    public static function put(...$args): int|false
    {
        if (self::isS3()) {
            if (count($args) !== 2) {
                throw new InvalidArgumentException('S3 put accepts a key and data.');
            }
            [$key, $data] = $args;
            $object = self::s3Object($key);
            if (is_string($data)) {
                self::s3()->putObject($object + ['Body' => $data]);
                return strlen($data);
            }
            if (!is_resource($data)) {
                throw new InvalidArgumentException('S3 put requires a string or resource.');
            }
            $stream = fopen('php://temp', 'w+b');
            if ($stream === false) {
                return false;
            }
            try {
                $bytes = stream_copy_to_stream($data, $stream);
                if ($bytes === false || !rewind($stream)) {
                    return false;
                }
                self::s3()->putObject($object + ['Body' => $stream]);
                return $bytes;
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }
        $args[0] = self::objectPath($args[0]);
        return file_put_contents(...$args);
    }

    public static function upload(string $source, string $key): bool
    {
        if (self::isS3()) {
            if (!is_uploaded_file($source)) {
                return false;
            }
            self::s3()->putObject(self::s3Object($key) + ['SourceFile' => $source]);
            return true;
        }
        return move_uploaded_file($source, self::objectPath($key));
    }

    public static function get(...$args): string|false
    {
        if (self::isS3()) {
            if (count($args) !== 1) {
                throw new InvalidArgumentException('S3 get accepts a key.');
            }
            try {
                return (string)self::s3()->getObject(self::s3Object($args[0]))['Body'];
            } catch (\Aws\S3\Exception\S3Exception $e) {
                if ($e->getStatusCode() === 404) {
                    return false;
                }
                throw $e;
            }
        }
        $args[0] = self::objectPath($args[0]);
        return file_get_contents(...$args);
    }

    public static function exists($key): bool
    {
        if (self::isS3()) {
            return self::size($key) !== false;
        }
        $key = self::objectPath($key);
        return is_file($key);
    }

    public static function delete($key): bool
    {
        if (self::isS3()) {
            self::s3()->deleteObject(self::s3Object($key));
            return true;
        }
        $key = self::objectPath($key);
        return unlink($key);
    }

    public static function size($key): int|false
    {
        if (self::isS3()) {
            try {
                return (int)self::s3()->headObject(self::s3Object($key))['ContentLength'];
            } catch (\Aws\S3\Exception\S3Exception $e) {
                if ($e->getStatusCode() === 404) {
                    return false;
                }
                throw $e;
            }
        }
        $key = self::objectPath($key);
        return is_file($key) ? filesize($key) : false;
    }

    public static function fopen(...$args)
    {
        if (self::isS3() && !in_array($args[1], ['r', 'rb'], true)) {
            throw new InvalidArgumentException('Use put() for S3 writes.');
        }
        $args[0] = self::readPath($args[0]);
        return fopen(...$args);
    }

    public static function readfile(string $key): int|false
    {
        return readfile(self::readPath($key));
    }

    public static function mkdir(...$args): bool
    {
        if (self::isS3()) {
            $object = self::s3Object($args[0]);
            $object['Key'] .= '/.esit-dir';
            self::s3()->putObject($object + ['Body' => '']);
            return true;
        }
        $args[0] = self::objectPath($args[0]);
        return mkdir(...$args);
    }

    public static function isDirectory(string $key): bool
    {
        if (!self::isS3()) {
            return is_dir(self::objectPath($key));
        }
        $result = self::s3()->listObjectsV2([
            'Bucket' => self::bucket(), 'Prefix' => self::validateKey($key) . '/', 'MaxKeys' => 1
        ]);
        return !empty($result['Contents']);
    }

    private static function s3Keys(string $key, bool $recursive = true): iterable
    {
        $args = ['Bucket' => self::bucket(), 'Prefix' => self::validateKey($key) . '/'];
        if (!$recursive) {
            $args['Delimiter'] = '/';
        }
        foreach (self::s3()->getPaginator('ListObjectsV2', $args) as $page) {
            foreach ($page['Contents'] ?? [] as $object) {
                yield $object['Key'];
            }
        }
    }

    public static function listFiles(string $key): array
    {
        $files = [];
        if (self::isS3()) {
            foreach (self::s3Keys($key, false) as $object) {
                $name = substr($object, strlen($key) + 1);
                if ($name !== '' && $name !== '.esit-dir' && !str_contains($name, '/')) {
                    $files[] = $name;
                }
            }
        } else {
            $dir = self::objectPath($key);
            if (!is_dir($dir)) {
                return [];
            }
            foreach (new FilesystemIterator($dir) as $file) {
                if ($file->isFile() && !$file->isLink()) {
                    $files[] = $file->getFilename();
                }
            }
        }
        sort($files, SORT_STRING);
        return $files;
    }

    public static function copyDirectory(
        string $src,
        string $dst
    ): bool {
        if ($src === $dst || str_starts_with($dst, $src . '/') || str_starts_with($src, $dst . '/')) {
            return false;
        }
        if (self::isS3()) {
            self::validateKey($dst);
            $found = false;
            foreach (self::s3Keys($src) as $key) {
                self::s3()->copyObject([
                    'Bucket' => self::bucket(),
                    'Key' => $dst . substr($key, strlen($src)),
                    'CopySource' => implode('/', array_map('rawurlencode', explode('/', self::bucket() . '/' . $key)))
                ]);
                $found = true;
            }
            return $found;
        }
        return self::copyLocalDirectory(self::objectPath($src), self::objectPath($dst));
    }

    private static function copyLocalDirectory(string $source, string $target): bool
    {
        if (is_link($source) || is_link($target) || !is_dir($source)) {
            return false;
        }
        if (!is_dir($target) && !mkdir($target, 0750, true)) {
            return false;
        }

        $files = scandir($source);

        if ($files === false) {
            return false;
        }

        foreach (array_diff($files, ['.', '..']) as $file) {
            $path = "$source/$file";
            $dest = "$target/$file";
            if (is_link($path) || is_link($dest)) {
                return false;
            }
            $success = is_dir($path) ? self::copyLocalDirectory($path, $dest) : copy($path, $dest);
            if (!$success) {
                return false;
            }
        }
        return true;
    }

    public static function deleteDirectory(string $key): bool
    {
        if (self::isS3()) {
            $keys = iterator_to_array(self::s3Keys($key), false);
            foreach (array_chunk($keys, 1000) as $chunk) {
                $result = self::s3()->deleteObjects([
                    'Bucket' => self::bucket(),
                    'Delete' => ['Objects' => array_map(static fn($object) => ['Key' => $object], $chunk), 'Quiet' => true]
                ]);
                if (!empty($result['Errors'])) {
                    return false;
                }
            }
            return $keys !== [];
        }
        return self::deleteLocalDirectory(self::objectPath($key));
    }

    public static function deleteLocalDirectory(string $dir): bool
    {
        if (is_link($dir) || !is_dir($dir)) {
            return false;
        }
        $files = scandir($dir);
        if ($files === false) {
            return false;
        }

        foreach (array_diff($files, ['.', '..']) as $file) {
            $path = "$dir/$file";
            $success = is_dir($path) && !is_link($path) ? self::deleteLocalDirectory($path) : unlink($path);
            if (!$success) {
                return false;
            }
        }

        return rmdir($dir);
    }

    public static function zipDirectories(string $key, array $directories): string
    {
        $path = tempnam(sys_get_temp_dir(), 'esit-zip-');
        if ($path === false) {
            throw new RuntimeException('Cannot create archive.');
        }
        $temporary = [];
        try {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot open archive.');
            }
            try {
                foreach ($directories as $name) {
                    $dir = "$key/$name";
                    if (!self::isDirectory($dir)) {
                        continue;
                    }
                    if (!$zip->addEmptyDir($name)) {
                        throw new RuntimeException('Cannot add directory.');
                    }
                    foreach (self::listFiles($dir) as $file) {
                        if (self::isS3()) {
                            $source = tempnam(sys_get_temp_dir(), 'esit-object-');
                            if ($source === false) {
                                throw new RuntimeException('Cannot create temporary file.');
                            }
                            $temporary[] = $source;
                            self::s3()->getObject(['Bucket' => self::bucket(), 'Key' => "$dir/$file", 'SaveAs' => $source]);
                        } else {
                            $source = self::objectPath($dir) . '/' . $file;
                        }
                        if (!$zip->addFile($source, "$name/$file")) {
                            throw new RuntimeException('Cannot add file.');
                        }
                    }
                }
            } finally {
                $closed = $zip->close();
            }
            if (!$closed || !is_file($path) || ($bytes = file_get_contents($path)) === false || $bytes === '') {
                throw new RuntimeException('Cannot read archive.');
            }
            return $bytes;
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
            foreach ($temporary as $file) {
                unlink($file);
            }
        }
    }

    public static function extractStorageZip(string $key, string $destination): bool
    {
        if (!self::isS3()) {
            return self::extractZip(self::objectPath($key), self::objectPath($destination));
        }
        self::validateKey($destination);
        $size = self::size($key);
        if ($size === false || $size > 128 * 1024 * 1024) {
            return false;
        }
        $tmp = sys_get_temp_dir() . '/esit-extract-' . bin2hex(random_bytes(16));
        if (!mkdir($tmp, 0700)) {
            return false;
        }
        try {
            $archive = "$tmp/archive.zip";
            $output = "$tmp/output";
            if (!mkdir($output, 0700)) {
                return false;
            }
            self::s3()->getObject(self::s3Object($key) + ['SaveAs' => $archive]);
            if (!self::extractZip($archive, $output)) {
                return false;
            }
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($output, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($files as $file) {
                $target = $destination . '/' . substr($file->getPathname(), strlen($output) + 1);
                $object = ['Bucket' => self::bucket(), 'Key' => $target];
                if ($file->isDir()) {
                    $object['Key'] .= '/.esit-dir';
                    self::s3()->putObject($object + ['Body' => '']);
                } else {
                    self::s3()->putObject($object + ['SourceFile' => $file->getPathname()]);
                }
            }
            return true;
        } finally {
            self::deleteLocalDirectory($tmp);
        }
    }

    public static function extractZip(
        string $path,
        string $dest,
        int $max_files = 10000,
        int $max_uncompressed_size = 1024 * 1024 * 512,
        int $max_zip_size = 1024 * 1024 * 128
    ): bool {

        if (str_contains($path, '://') || str_contains($dest, '://') || !is_file($path) || !is_dir($dest)) {
            return false;
        }
        $file_size = filesize($path);
        if ($file_size === false || $file_size > $max_zip_size) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return false;
        }

        $real_base_dir = realpath($dest);
        if ($real_base_dir === false) {
            $zip->close();
            return false;
        }

        if ($zip->numFiles > $max_files) {
            $zip->close();
            return false;
        }

        $total_size = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $filename = $zip->getNameIndex($i);

            if ($stat === false || $filename === false) {
                $zip->close();
                return false;
            }

            if (preg_match('~(?:^|/)\.\.?(?:/|$)~', $filename) || str_contains($filename, '\\') || str_contains($filename, ':')) {
                $zip->close();
                return false;
            }

            if (strpos($filename, '/') === 0 || strpos($filename, '\\') === 0) {
                $zip->close();
                return false;
            }

            $target = $real_base_dir;
            foreach (explode('/', rtrim($filename, '/')) as $part) {
                $target .= '/' . $part;
                if (is_link($target)) {
                    $zip->close();
                    return false;
                }
            }
            if (
                $zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === ZipArchive::OPSYS_UNIX
                && !in_array(($attributes >> 16) & 0170000, [0, 0100000, 0040000], true)
            ) {
                $zip->close();
                return false;
            }

            $size = (int)($stat['size'] ?? 0);
            if ($size < 0) {
                $zip->close();
                return false;
            }

            $total_size += $size;
            if ($total_size > $max_uncompressed_size) {
                $zip->close();
                return false;
            }
        }

        $success = $zip->extractTo($real_base_dir);
        $zip->close();
        return $success;
    }
}
