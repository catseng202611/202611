<?php
declare(strict_types=1);

function openGuestbookDatabase(): SQLite3
{
    try {
        $path = getenv('SQLITE_DB_PATH');
        if ($path === false || trim($path) === '' || preg_match('/[\x00-\x1f\x7f]/', $path)) {
            throw new RuntimeException();
        }

        $windows = PHP_OS_FAMILY === 'Windows';
        if ($windows) {
            $path = str_replace('\\', '/', $path);
        }
        if (($windows && !preg_match('~^[A-Za-z]:/~', $path)) ||
            (!$windows && !str_starts_with($path, '/'))) {
            throw new RuntimeException();
        }

        $directory = @realpath(dirname($path));
        $name = basename($path);
        if ($directory === false || !is_dir($directory) || in_array($name, ['', '.', '..'], true)
            || ($windows && (str_contains($name, ':') || rtrim($name, ' .') !== $name))) {
            throw new RuntimeException();
        }

        $file = $directory . DIRECTORY_SEPARATOR . $name;
        if (@is_link($file) || (@file_exists($file) && !@is_file($file))) {
            throw new RuntimeException();
        }

        $public = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';
        $root = @realpath($public) ?: $public;
        $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($windows ? strncasecmp($file, $prefix, strlen($prefix)) === 0 : str_starts_with($file, $prefix)) {
            throw new RuntimeException();
        }

        $db = @new SQLite3($file);
        $db->enableExceptions(true);
        if (!$db->exec('PRAGMA foreign_keys = ON') || $db->querySingle('PRAGMA foreign_keys') !== 1) {
            throw new RuntimeException();
        }
        return $db;
    } catch (Throwable $error) {
        http_response_code(500);
        exit("資料庫連線失敗。\n");
    }
}
