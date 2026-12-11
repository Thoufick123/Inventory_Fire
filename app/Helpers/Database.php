<?php
/**
 * Database Helper — PDO Singleton
 * Provides a single database connection with transaction support.
 */

class Database {
    private static ?PDO $instance = null;

    /**
     * Error codes indicating MySQL connection was lost or timed out.
     */
    private const GONE_AWAY_ERRORS = [2006, 2013, 2002, 2003, 1053];

    /**
     * Get the PDO connection instance (singleton).
     */
    public static function getInstance(bool $forceReconnect = false): PDO {
        if (self::$instance === null || $forceReconnect) {
            self::$instance = null;
            $config = require __DIR__ . '/../../config/database.php';
            $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
            
            try {
                self::$instance = new PDO($dsn, $config['username'], $config['password'], $config['options'] ?? []);
                self::$instance->exec("SET time_zone = '+05:30'");
            } catch (PDOException $e) {
                error_log("Database connection failed: " . $e->getMessage());
                if (function_exists('env') && env('APP_DEBUG', false)) {
                    throw new PDOException("Database connection failed: " . $e->getMessage(), (int)$e->getCode(), $e);
                }
                throw new PDOException("Database connection could not be established. Please ensure MySQL service is running in XAMPP.", 2002, $e);
            }
        }
        return self::$instance;
    }

    /**
     * Explicitly reconnect to the database.
     */
    public static function reconnect(): PDO {
        return self::getInstance(true);
    }

    /**
     * Ping the database connection to check if active.
     */
    public static function ping(): bool {
        try {
            self::getInstance()->query('SELECT 1');
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    private static int $transactionDepth = 0;
    private static array $tableColsCache = [];
    private static array $tableIndexesCache = [];
    private static array $ensuredColumns = [];
    private static array $ensuredIndexes = [];
    private static bool $schemaCacheLoaded = false;

    private static function getSchemaCachePath(): string {
        $dbKey = ($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1')
            . '|' . ($_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: 'default');
        return __DIR__ . '/../../storage/cache/schema_meta_' . substr(md5((string)$dbKey), 0, 10) . '.json';
    }

    private static function loadSchemaCache(): void {
        if (self::$schemaCacheLoaded) {
            return;
        }
        self::$schemaCacheLoaded = true;
        $path = self::getSchemaCachePath();
        if (is_file($path)) {
            $data = json_decode((string)@file_get_contents($path), true);
            if (is_array($data)) {
                self::$ensuredColumns = $data['columns'] ?? [];
                self::$ensuredIndexes = $data['indexes'] ?? [];
            }
        }
    }

    private static function saveSchemaCache(): void {
        $path = self::getSchemaCachePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(
            $path,
            json_encode(['columns' => self::$ensuredColumns, 'indexes' => self::$ensuredIndexes]),
            LOCK_EX
        );
    }

    public static function clearSchemaCache(): void {
        self::$ensuredColumns = [];
        self::$ensuredIndexes = [];
        self::$tableColsCache = [];
        self::$tableIndexesCache = [];
        self::$schemaCacheLoaded = false;
        $path = self::getSchemaCachePath();
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Check if currently in a transaction.
     */
    public static function inTransaction(): bool {
        try {
            return self::getInstance()->inTransaction();
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Begin a database transaction (supports nested calls via SAVEPOINT).
     */
    public static function beginTransaction(): bool {
        if (self::$transactionDepth === 0 || !self::inTransaction()) {
            self::$transactionDepth = 1;
            return self::getInstance()->beginTransaction();
        }
        self::$transactionDepth++;
        $sp = 'sp_' . self::$transactionDepth;
        self::getInstance()->exec("SAVEPOINT {$sp}");
        return true;
    }

    /**
     * Commit the current transaction (releases SAVEPOINT on nested calls, commits on outermost layer).
     */
    public static function commit(): bool {
        if (self::$transactionDepth > 1) {
            $sp = 'sp_' . self::$transactionDepth;
            self::$transactionDepth--;
            if (self::inTransaction()) {
                self::getInstance()->exec("RELEASE SAVEPOINT {$sp}");
            }
            return true;
        }
        self::$transactionDepth = 0;
        if (self::inTransaction()) {
            return self::getInstance()->commit();
        }
        return true;
    }

    /**
     * Roll back the current transaction (rolls back to SAVEPOINT on nested calls).
     */
    public static function rollback(): bool {
        if (self::$transactionDepth > 1) {
            $sp = 'sp_' . self::$transactionDepth;
            self::$transactionDepth--;
            if (self::inTransaction()) {
                self::getInstance()->exec("ROLLBACK TO SAVEPOINT {$sp}");
            }
            return true;
        }
        self::$transactionDepth = 0;
        if (self::inTransaction()) {
            return self::getInstance()->rollBack();
        }
        return true;
    }

    /**
     * Check if an exception represents a disconnected or gone-away MySQL server.
     */
    private static function isConnectionLost(PDOException $e): bool {
        $msg = strtolower($e->getMessage());
        $code = (int)($e->errorInfo[1] ?? $e->getCode());

        if (in_array($code, self::GONE_AWAY_ERRORS, true)) {
            return true;
        }

        return str_contains($msg, 'server has gone away')
            || str_contains($msg, 'lost connection')
            || str_contains($msg, 'failed to connect')
            || str_contains($msg, 'error while sending')
            || str_contains($msg, 'packets out of order');
    }

    /**
     * Execute a query with prepared statement and return the statement.
     * Auto-reconnects and retries once if connection went away (and not in transaction).
     */
    public static function query(string $sql, array $params = []): PDOStatement {
        try {
            $stmt = self::getInstance()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Database Error: " . $e->getMessage() . " | SQL: " . $sql);
            // If connection was lost and we are not in a transaction, retry once after reconnecting
            if (self::$transactionDepth === 0 && self::isConnectionLost($e)) {
                error_log("Database connection lost. Reconnecting and retrying query: " . substr($sql, 0, 80));
                self::reconnect();
                $stmt = self::getInstance()->prepare($sql);
                $stmt->execute($params);
                return $stmt;
            }
            throw $e;
        }
    }

    /**
     * Fetch a single row.
     */
    public static function fetchOne(string $sql, array $params = []): ?array {
        $stmt = self::query($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Alias for fetchOne.
     */
    public static function fetch(string $sql, array $params = []): ?array {
        return self::fetchOne($sql, $params);
    }

    /**
     * Fetch a single column value from the first row.
     */
    public static function fetchColumn(string $sql, array $params = [], int $column = 0): mixed {
        return self::query($sql, $params)->fetchColumn($column);
    }

    /**
     * Fetch a single scalar value from the first row (alias for fetchColumn).
     */
    public static function fetchValue(string $sql, array $params = [], int $column = 0): mixed {
        return self::fetchColumn($sql, $params, $column);
    }

    /**
     * Fetch all rows.
     */
    public static function fetchAll(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Execute an insert/update/delete and return affected rows.
     */
    public static function execute(string $sql, array $params = []): int {
        return self::query($sql, $params)->rowCount();
    }

    /**
     * Get the last inserted ID.
     */
    public static function lastInsertId(): string {
        return self::getInstance()->lastInsertId();
    }

    /**
     * Ensure a column exists in a table (idempotent schema helper with per-request metadata cache).
     */
    public static function ensureColumn(string $table, string $column, string $definition): void {
        self::loadSchemaCache();
        if (isset(self::$ensuredColumns[$table][$column])) {
            return;
        }
        if (self::inTransaction()) {
            error_log("Database::ensureColumn skipped for {$table}.{$column} because a transaction is active.");
            return;
        }
        try {
            if (!isset(self::$tableColsCache[$table])) {
                self::$tableColsCache[$table] = array_flip(
                    array_column(self::fetchAll("DESCRIBE `$table`"), 'Field')
                );
            }
            if (!isset(self::$tableColsCache[$table][$column])) {
                self::execute("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
                self::$tableColsCache[$table][$column] = true;
            }
            self::$ensuredColumns[$table][$column] = true;
            self::saveSchemaCache();
        } catch (Throwable $e) {
            error_log("Database::ensureColumn failed for {$table}.{$column}: " . $e->getMessage());
        }
    }

    /**
     * Ensure an index exists on a table (idempotent schema helper with persistent metadata cache).
     */
    public static function ensureIndex(string $table, string $indexName, string $columnsSql): void {
        self::loadSchemaCache();
        if (isset(self::$ensuredIndexes[$table][$indexName])) {
            return;
        }
        if (self::inTransaction()) {
            error_log("Database::ensureIndex skipped for {$table}.{$indexName} because a transaction is active.");
            return;
        }
        try {
            if (!isset(self::$tableIndexesCache[$table])) {
                self::$tableIndexesCache[$table] = array_flip(
                    array_column(self::fetchAll("SHOW INDEX FROM `$table`"), 'Key_name')
                );
            }
            if (!isset(self::$tableIndexesCache[$table][$indexName])) {
                self::execute("ALTER TABLE `$table` ADD INDEX `$indexName` ($columnsSql)");
                self::$tableIndexesCache[$table][$indexName] = true;
            }
            self::$ensuredIndexes[$table][$indexName] = true;
            self::saveSchemaCache();
        } catch (Throwable $e) {
            error_log("Database::ensureIndex failed for {$table}.{$indexName}: " . $e->getMessage());
        }
    }

    /**
     * Prevent cloning.
     */
    private function __clone() {}
}
