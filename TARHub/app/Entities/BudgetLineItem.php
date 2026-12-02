<?php
/**
 * BudgetLineItem Entity
 *
 * Represents a category sub-allocation belonging to an EventBudget.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Entities;

use Core\BaseEntity;
use Core\Money;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class BudgetLineItem extends BaseEntity
{
    private int $eventBudgetId = 0;
    private ?EventBudget $eventBudget = null;
    private string $categoryName = '';
    private string $allocatedAmount = '0.00';
    private int $sortOrder = 0;

    public function getEventBudgetId(): int
    {
        return $this->eventBudgetId;
    }

    public function setEventBudgetId(int $eventBudgetId): void
    {
        $this->eventBudgetId = $eventBudgetId;
    }

    public function getEventBudget(): ?EventBudget
    {
        return $this->eventBudget;
    }

    public function setEventBudget(?EventBudget $eventBudget): void
    {
        $this->eventBudget = $eventBudget;
        if ($eventBudget !== null && $eventBudget->getId() !== null) {
            $this->eventBudgetId = $eventBudget->getId();
        }
    }

    public function getCategoryName(): string
    {
        return $this->categoryName;
    }

    public function setCategoryName(string $categoryName): void
    {
        $this->categoryName = trim($categoryName);
    }

    public function getAllocatedAmount(): string
    {
        return $this->allocatedAmount;
    }

    public function setAllocatedAmount(string|int $allocatedAmount): void
    {
        $norm = Money::normalize($allocatedAmount);
        if (Money::compare($norm, '0.00') < 0) {
            throw new InvalidArgumentException('Line-item allocated amount cannot be negative.');
        }
        $this->allocatedAmount = $norm;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): void
    {
        $this->sortOrder = max(0, $sortOrder);
    }
}
