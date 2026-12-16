<?php
/**
 * Structured Application Logger
 * Writes severity-tagged log entries with request correlation IDs to storage/logs/app.log.
 */

class Logger {
    private static ?string $correlationId = null;

    public static function correlationId(): string {
        if (self::$correlationId === null) {
            self::$correlationId = bin2hex(random_bytes(8));
        }
        return self::$correlationId;
    }

    public static function log(string $level, string $message, array $context = []): void {
        $logDir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }

        // Redact common sensitive keys
        foreach (['password', 'password_hash', 'token', '_csrf_token', 'api_secret'] as $sensitive) {
            if (array_key_exists($sensitive, $context)) {
                $context[$sensitive] = '[REDACTED]';
            }
        }

        $entry = [
            'ts'             => date('c'),
            'level'          => strtoupper($level),
            'correlation_id' => self::correlationId(),
            'message'        => $message,
            'context'        => $context,
        ];

        @file_put_contents(
            $logDir . '/app.log',
            json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    public static function info(string $message, array $context = []): void {
        self::log('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void {
        self::log('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void {
        self::log('ERROR', $message, $context);
    }
}
