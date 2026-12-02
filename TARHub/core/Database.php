<?php
/**
 * Reusable PDO Database Access Layer
 *
 * Wraps a centralized PDO MySQL 8.4 connection with exception error mode,
 * native prepared statements, utf8mb4 encoding, and transaction controls.
 * Only Mapper classes should interact with Database directly.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

use PDO;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class Database
{
    private array $config;
    private ?PDO $pdo = null;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Return the active PDO instance, establishing it lazily on first use.
     */
    public function getConnection(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $driver = (string) ($this->config['driver'] ?? 'mysql');
        if ($driver !== 'mysql') {
            throw new RuntimeException('Unsupported database driver configured.');
        }

        $host = (string) ($this->config['host'] ?? '127.0.0.1');
        $port = (int) ($this->config['port'] ?? 3306);
        $dbname = (string) ($this->config['dbname'] ?? 'tarhub');
        $charset = (string) ($this->config['charset'] ?? 'utf8mb4');
        $username = (string) ($this->config['username'] ?? '');
        $password = (string) ($this->config['password'] ?? '');

        $dsn = sprintf('%s:host=%s;port=%d;dbname=%s;charset=%s', $driver, $host, $port, $dbname, $charset);

        $this->pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);

        return $this->pdo;
    }

    public function beginTransaction(): bool
    {
        return $this->getConnection()->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->getConnection()->commit();
    }

    public function rollBack(): bool
    {
        $pdo = $this->getConnection();
        return $pdo->inTransaction() ? $pdo->rollBack() : false;
    }

    public function inTransaction(): bool
    {
        return $this->getConnection()->inTransaction();
    }

    /**
     * Execute a callable inside a database transaction, respecting an outer
     * active transaction if one is already open (e.g., inside test rollbacks).
     *
     * @template T
     * @param callable(self): T $callback
     * @return T
     */
    public function transactional(callable $callback): mixed
    {
        $started = !$this->inTransaction();
        if ($started) {
            $this->beginTransaction();
        }

        try {
            $result = $callback($this);
            if ($started) {
                $this->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if ($started && $this->inTransaction()) {
                $this->rollBack();
            }
            throw $e;
        }
    }
}
