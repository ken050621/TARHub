<?php
/**
 * Base Data Mapper ORM Class
 *
 * Implements shared object-relational mapping mechanics on top of PDO:
 * row hydration into PHP Entities, entity extraction into SQL parameters,
 * per-mapper identity map caching, and prepared CRUD operations.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

use InvalidArgumentException;
use PDO;
use PDOStatement;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

abstract class BaseMapper
{
    protected Database $db;

    /** @var array<int, BaseEntity> */
    protected array $identityMap = [];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    abstract protected function getTableName(): string;

    /**
     * Hydrate a database row array into a concrete Entity object.
     */
    abstract protected function hydrate(array $row): BaseEntity;

    /**
     * Extract an Entity object into an associative [column => value] map
     * excluding the auto-increment primary key `id` and auto timestamps.
     *
     * @return array<string, mixed>
     */
    abstract protected function extract(BaseEntity $entity): array;

    protected function getPrimaryKeyColumn(): string
    {
        return 'id';
    }

    public function clearIdentityMap(): void
    {
        $this->identityMap = [];
    }

    /**
     * Retrieve a single Entity by primary key (uses identity map cache).
     */
    public function findById(int $id): ?BaseEntity
    {
        if (isset($this->identityMap[$id])) {
            return $this->identityMap[$id];
        }

        $table = $this->assertIdentifier($this->getTableName());
        $pk = $this->assertIdentifier($this->getPrimaryKeyColumn());

        $sql = sprintf('SELECT * FROM `%s` WHERE `%s` = :id LIMIT 1', $table, $pk);
        $stmt = $this->execute($sql, ['id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return $this->registerInIdentityMap($this->hydrate($row));
    }

    /**
     * Retrieve all Entities from the table.
     *
     * @return array<int, BaseEntity>
     */
    public function findAll(string $orderBy = 'id ASC', ?int $limit = null): array
    {
        return $this->findWhere('1 = 1', [], $orderBy, $limit);
    }

    /**
     * Retrieve a filtered list of Entities using bound parameters.
     * Note: $whereSql and $orderBy must only originate from trusted Mapper code.
     *
     * @return array<int, BaseEntity>
     */
    protected function findWhere(
        string $whereSql,
        array $params = [],
        string $orderBy = 'id ASC',
        ?int $limit = null
    ): array {
        $table = $this->assertIdentifier($this->getTableName());
        $safeOrder = $this->assertOrderBy($orderBy);

        $sql = sprintf('SELECT * FROM `%s` WHERE %s ORDER BY %s', $table, $whereSql, $safeOrder);
        if ($limit !== null) {
            if ($limit < 1) {
                throw new InvalidArgumentException('Query limit must be positive.');
            }
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $stmt = $this->execute($sql, $params);
        $entities = [];
        while (($row = $stmt->fetch()) !== false) {
            $entities[] = $this->registerInIdentityMap($this->hydrate($row));
        }

        return $entities;
    }

    /**
     * Retrieve a single Entity matching a trusted WHERE clause.
     */
    protected function findOneWhere(string $whereSql, array $params = [], string $orderBy = 'id ASC'): ?BaseEntity
    {
        $results = $this->findWhere($whereSql, $params, $orderBy, 1);
        return $results[0] ?? null;
    }

    /**
     * Insert a new Entity and populate its generated primary key.
     */
    public function insert(BaseEntity $entity): int
    {
        $data = $this->extract($entity);
        if ($data === []) {
            throw new InvalidArgumentException('Cannot insert an entity with no mapped columns.');
        }

        $table = $this->assertIdentifier($this->getTableName());
        $columns = [];
        $placeholders = [];
        $params = [];

        foreach ($data as $col => $value) {
            $safeCol = $this->assertIdentifier($col);
            $columns[] = '`' . $safeCol . '`';
            $placeholders[] = ':' . $safeCol;
            $params[$safeCol] = $value;
        }

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $this->execute($sql, $params);
        $newId = (int) $this->db->getConnection()->lastInsertId();
        $entity->setId($newId);
        $this->registerInIdentityMap($entity);

        return $newId;
    }

    /**
     * Update an existing persisted Entity by primary key.
     */
    public function update(BaseEntity $entity): bool
    {
        if (!$entity->isPersisted()) {
            throw new InvalidArgumentException('Cannot update an unpersisted entity without an ID.');
        }

        $data = $this->extract($entity);
        if ($data === []) {
            return false;
        }

        $table = $this->assertIdentifier($this->getTableName());
        $pk = $this->assertIdentifier($this->getPrimaryKeyColumn());
        $assignments = [];
        $params = ['_pk_id' => $entity->getId()];

        foreach ($data as $col => $value) {
            $safeCol = $this->assertIdentifier($col);
            $assignments[] = sprintf('`%s` = :%s', $safeCol, $safeCol);
            $params[$safeCol] = $value;
        }

        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE `%s` = :_pk_id',
            $table,
            implode(', ', $assignments),
            $pk
        );

        $stmt = $this->execute($sql, $params);
        $this->registerInIdentityMap($entity);
        return $stmt->rowCount() >= 0;
    }

    /**
     * Delete a record by primary key when domain rules allow deletion.
     */
    public function deleteById(int $id): bool
    {
        $table = $this->assertIdentifier($this->getTableName());
        $pk = $this->assertIdentifier($this->getPrimaryKeyColumn());
        $sql = sprintf('DELETE FROM `%s` WHERE `%s` = :id', $table, $pk);

        $stmt = $this->execute($sql, ['id' => $id]);
        unset($this->identityMap[$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Execute a prepared PDO statement with typed parameter binding.
     */
    protected function execute(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $paramName = str_starts_with((string) $key, ':') ? (string) $key : ':' . $key;
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_INT,
                default         => PDO::PARAM_STR,
            };
            $boundVal = is_bool($value) ? ($value ? 1 : 0) : $value;
            $stmt->bindValue($paramName, $boundVal, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    protected function registerInIdentityMap(BaseEntity $entity): BaseEntity
    {
        $id = $entity->getId();
        if ($id !== null && $id > 0) {
            $this->identityMap[$id] = $entity;
        }
        return $entity;
    }

    protected function hydrateBaseFields(BaseEntity $entity, array $row): void
    {
        $entity->setId(isset($row['id']) ? (int) $row['id'] : null);
        $entity->setCreatedAt(isset($row['created_at']) ? (string) $row['created_at'] : null);
        $entity->setUpdatedAt(isset($row['updated_at']) ? (string) $row['updated_at'] : null);
    }

    private function assertIdentifier(string $name): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            throw new InvalidArgumentException('Invalid SQL identifier: ' . $name);
        }
        return $name;
    }

    private function assertOrderBy(string $orderBy): string
    {
        $clauses = array_map('trim', explode(',', $orderBy));
        $validated = [];
        foreach ($clauses as $clause) {
            if (!preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*)(?:\s+(ASC|DESC))?$/i', $clause, $m)) {
                throw new InvalidArgumentException('Invalid ORDER BY clause.');
            }
            $dir = isset($m[2]) ? strtoupper($m[2]) : 'ASC';
            $validated[] = '`' . $m[1] . '` ' . $dir;
        }
        return implode(', ', $validated);
    }
}
