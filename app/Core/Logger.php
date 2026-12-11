<?php
namespace App\Core;

class Logger
{
    private static string $logFile = __DIR__ . '/../../storage/logs/app.log';

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function debug(string $message, array $context = []): void
    {
        self::write('DEBUG', $message, $context);
    }

    private static function write(string $level, string $message, array $context = []): void
    {
        $dir = dirname(self::$logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $date = date('Y-m-d H:i:s');
        $ctxStr = empty($context) ? '' : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
        $logLine = sprintf("[%s] [%s] %s%s%s", $date, $level, $message, $ctxStr, PHP_EOL);

        file_put_contents(self::$logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
}
