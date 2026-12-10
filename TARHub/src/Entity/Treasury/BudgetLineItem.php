<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Entity\Treasury;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'budget_line_items')]
#[ORM\UniqueConstraint(name: 'uniq_budget_line_cat', columns: ['event_budget_id', 'category_name'])]
class BudgetLineItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: EventBudget::class)]
    #[ORM\JoinColumn(name: 'event_budget_id', nullable: false, onDelete: 'CASCADE')]
    private EventBudget $eventBudget;

    #[ORM\Column(name: 'category_name', type: 'string', length: 80)]
    private string $categoryName;

    #[ORM\Column(name: 'allocated_amount', type: 'decimal', precision: 12, scale: 2)]
    private string $allocatedAmount;

    public function __construct(EventBudget $eventBudget, string $categoryName, string $allocatedAmount)
    {
        $this->eventBudget = $eventBudget;
        $this->categoryName = trim($categoryName);
        $this->allocatedAmount = $allocatedAmount;
    }

    public function getId(): ?int { return $this->id; }
    public function getEventBudget(): EventBudget { return $this->eventBudget; }
    public function getCategoryName(): string { return $this->categoryName; }
    public function getAllocatedAmount(): string { return $this->allocatedAmount; }
}
