<?php

final class StorageHandler
{
    public static function put(...$args): int|false
    {
        return file_put_contents(...$args);
    }

    public static function get(...$args): string|false
    {
        return file_get_contents(...$args);
    }

    public static function exists($key): bool
    {
        return is_file($key);
    }

    public static function delete($key): bool
    {
        return unlink($key);
    }

    public static function size($key): int|false
    {
        return filesize($key);
    }

    public static function fopen(...$args)
    {
        return fopen(...$args);
    }

    public static function copyDirectory(
        string $src,
        string $dst
    ): bool {
        $dir = opendir($src);
        try {
            mkdir($dst, 0755, true);
        } catch (Throwable $t) {
            extended_exception_handler($t);
            closedir($dir);
            return false;
        }

        try {
            while (false !== ($file = readdir($dir))) {
                if (($file != '.') && ($file != '..')) {
                    if (is_dir($src . '/' . $file)) {
                        self::copyDirectory($src . '/' . $file, $dst . '/' . $file);
                    } else {
                        copy($src . '/' . $file, $dst . '/' . $file);
                    }
                }
            }
            closedir($dir);
        } catch (Throwable $t) {
            extended_exception_handler($t);
            closedir($dir);
            return false;
        }
        return true;
    }

    public static function deleteDirectory(string $dir): bool
    {
        if (!is_dir($dir)) {
            return false;
        }

        $files = array_diff(scandir($dir), array('.', '..'));

        foreach ($files as $file) {
            $path = "$dir/$file";
            (is_dir($path) && !is_link($path)) ? self::deleteDirectory($path) : self::delete($path);
        }

        return rmdir($dir);
    }

    public static function extractZip(
        string $path,
        string $dest,
        int $max_files = 10000,
        int $max_uncompressed_size = 1024 * 1024 * 512,
        int $max_zip_size = 1024 * 1024 * 128
    ): bool {

        $file_size = self::size($path);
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

            if (strpos($filename, '../') !== false || strpos($filename, '..\\') !== false) {
                $zip->close();
                return false;
            }

            if (strpos($filename, '/') === 0 || strpos($filename, '\\') === 0) {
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
