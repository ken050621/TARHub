<?php
/**
 * Base Entity Class
 *
 * Provides shared identity and timestamp properties for domain entities.
 * Entities are completely independent of PDO and SQL.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

abstract class BaseEntity
{
    protected ?int $id = null;
    protected ?string $createdAt = null;
    protected ?string $updatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function isPersisted(): bool
    {
        return $this->id !== null && $this->id > 0;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }
}
