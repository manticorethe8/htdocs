<?php
/**
 * Database Connection Manager
 * Washington Healthcare EMDM
 * PDO singleton with error handling and prepared statements.
 */

require_once __DIR__ . '/env.php';

class Database {
    /** @var PDO|null Singleton PDO instance */
    private static ?PDO $instance = null;

    /** @var array Database configuration */
    private static array $config = [];

    /**
     * Private constructor to prevent instantiation.
     */
    private function __construct() {}

    /**
     * Get the singleton PDO connection instance.
     * Creates connection on first call.
     *
     * @return PDO
     * @throws PDOException
     */
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$instance;
    }

    /**
     * Establish database connection using environment config.
     *
     * @return void
     * @throws PDOException
     */
    private static function connect(): void {
        self::$config = Env::getDatabaseConfig();

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            self::$config['host'],
            self::$config['port'],
            self::$config['database'],
            self::$config['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . self::$config['charset'] . " COLLATE " . self::$config['collation'],
        ];

        try {
            self::$instance = new PDO(
                $dsn,
                self::$config['username'],
                self::$config['password'],
                $options
            );
           
        } catch (PDOException $e) {
            error_log("[DB CONNECTION ERROR] " . $e->getMessage());
            if (APP_DEBUG) {
                throw $e;
            }
            throw new PDOException("Database connection failed. Please contact IT support.");
        }
        
    }

    /**
     * Execute a prepared statement with parameters.
     *
     * @param string $sql SQL query with placeholders
     * @param array $params Parameters to bind
     * @return PDOStatement
     * @throws PDOException
     */
    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch a single row.
     *
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return array|null
     */
    public static function fetchOne(string $sql, array $params = []): ?array {
        $stmt = self::query($sql, $params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Fetch all rows.
     *
     * @param string $sql SQL query
     * @param array $params Parameters
     * @return array
     */
    public static function fetchAll(string $sql, array $params = []): array {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Get the last inserted ID.
     *
     * @return string
     */
    public static function lastInsertId(): string {
        return self::getConnection()->lastInsertId();
    }

    /**
     * Begin a database transaction.
     *
     * @return bool
     */
    public static function beginTransaction(): bool {
        return self::getConnection()->beginTransaction();
    }

    /**
     * Commit a transaction.
     *
     * @return bool
     */
    public static function commit(): bool {
        return self::getConnection()->commit();
    }

    /**
     * Rollback a transaction.
     *
     * @return bool
     */
    public static function rollback(): bool {
        return self::getConnection()->rollBack();
    }

    /**
     * Check if currently inside a transaction.
     *
     * @return bool
     */
    public static function inTransaction(): bool {
        return self::getConnection()->inTransaction();
    }

    /**
     * Close the database connection.
     *
     * @return void
     */
    public static function close(): void {
        self::$instance = null;
    }
}
