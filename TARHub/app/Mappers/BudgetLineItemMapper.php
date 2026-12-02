<?php
/**
 * BudgetLineItem Data Mapper
 *
 * Maps `budget_line_items` rows to BudgetLineItem entities.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\BudgetLineItem;
use Core\BaseEntity;
use Core\BaseMapper;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class BudgetLineItemMapper extends BaseMapper
{
    protected function getTableName(): string
    {
        return 'budget_line_items';
    }

    protected function hydrate(array $row): BudgetLineItem
    {
        $entity = new BudgetLineItem();
        $this->hydrateBaseFields($entity, $row);
        $entity->setEventBudgetId((int) $row['event_budget_id']);
        $entity->setCategoryName((string) $row['category_name']);
        $entity->setAllocatedAmount((string) $row['allocated_amount']);
        $entity->setSortOrder((int) $row['sort_order']);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var BudgetLineItem $entity */
        return [
            'event_budget_id'  => $entity->getEventBudgetId(),
            'category_name'    => $entity->getCategoryName(),
            'allocated_amount' => $entity->getAllocatedAmount(),
            'sort_order'       => $entity->getSortOrder(),
        ];
    }

    /**
     * @return array<int, BudgetLineItem>
     */
    public function findByEventBudgetId(int $eventBudgetId): array
    {
        return $this->findWhere(
            '`event_budget_id` = :ebid',
            ['ebid' => $eventBudgetId],
            'sort_order ASC, id ASC'
        );
    }

    /**
     * Lock and re-hydrate a category line item inside a transaction, bypassing stale cache.
     */
    public function findByIdForUpdate(int $id): ?BudgetLineItem
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('findByIdForUpdate() must be executed inside an active database transaction.');
        }

        unset($this->identityMap[$id]);
        $sql = 'SELECT * FROM `budget_line_items` WHERE `id` = :id LIMIT 1 FOR UPDATE';
        $row = $this->execute($sql, ['id' => $id])->fetch();
        if ($row === false) {
            return null;
        }

        /** @var BudgetLineItem $entity */
        $entity = $this->registerInIdentityMap($this->hydrate($row));
        return $entity;
    }
}
