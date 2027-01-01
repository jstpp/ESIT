<?php

final class StorageHandler
{
    public static function objectPath(string $key): string
    {
        $driver = strtolower($_ENV['STORAGE_DRIVER'] ?? (getenv('STORAGE_DRIVER') ?: 'local'));

        if ($driver !== 'local') {
            throw new RuntimeException('Only local storage is implemented.');
        }
        if (!preg_match('~\A[a-zA-Z0-9_-][a-zA-Z0-9._-]*(?:/[a-zA-Z0-9_-][a-zA-Z0-9._-]*)*\z~', $key)) {
            throw new InvalidArgumentException('Invalid storage key.');
        }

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
        $args[0] = self::objectPath($args[0]);
        return file_put_contents(...$args);
    }

    public static function upload(string $source, string $key): bool
    {
        return move_uploaded_file($source, self::objectPath($key));
    }

    public static function get(...$args): string|false
    {
        $args[0] = self::objectPath($args[0]);
        return file_get_contents(...$args);
    }

    public static function exists($key): bool
    {
        $key = self::objectPath($key);
        return is_file($key);
    }

    public static function delete($key): bool
    {
        $key = self::objectPath($key);
        return unlink($key);
    }

    public static function size($key): int|false
    {
        $key = self::objectPath($key);
        return filesize($key);
    }

    public static function fopen(...$args)
    {
        $args[0] = self::objectPath($args[0]);
        return fopen(...$args);
    }

    public static function readfile(string $key): int|false
    {
        return readfile(self::objectPath($key));
    }

    public static function mkdir(...$args): bool
    {
        $args[0] = self::objectPath($args[0]);
        return mkdir(...$args);
    }

    public static function copyDirectory(
        string $src,
        string $dst
    ): bool {
        if ($src === $dst || str_starts_with($dst, $src . '/') || str_starts_with($src, $dst . '/')) {
            return false;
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
        try {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot open archive.');
            }
            try {
                foreach ($directories as $name) {
                    $dir = self::objectPath("$key/$name");
                    if (!is_dir($dir)) {
                        continue;
                    }
                    if (!$zip->addEmptyDir($name)) {
                        throw new RuntimeException('Cannot add directory.');
                    }
                    foreach (new FilesystemIterator($dir) as $file) {
                        if (!$file->isFile() || $file->isLink()) {
                            continue;
                        }
                        if (!$zip->addFile($file->getPathname(), $name . '/' . $file->getFilename())) {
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
