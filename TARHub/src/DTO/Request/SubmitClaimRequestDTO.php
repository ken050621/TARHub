<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;
use App\Utils\MoneyMath;

final readonly class SubmitClaimRequestDTO
{
    public function __construct(
        public int $budgetId,
        public int $claimantId,
        public string $categoryName,
        public string $amount,
        public string $description,
        public string $payoutBank,
        public ?int $lineItemId = null,
    ) {
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post, int $claimantId): self
    {
        $budgetId = (int) ($post['budget_id'] ?? 0);
        $amount = MoneyMath::normalize($post['amount'] ?? '0.00');
        $description = trim((string) ($post['description'] ?? ''));
        $category = trim((string) ($post['category_name'] ?? 'Logistics'));

        if ($budgetId <= 0 || $description === '') {
            throw WebException::unprocessable('Event budget and expense description are required.');
        }
        if (MoneyMath::cmp($amount, '0.00') <= 0) {
            throw WebException::unprocessable('Claim amount must be greater than RM 0.00.');
        }

        $lineId = (int) ($post['line_item_id'] ?? 0);
        return new self(
            $budgetId,
            $claimantId,
            $category !== '' ? $category : 'Logistics',
            $amount,
            $description,
            trim((string) ($post['payout_bank'] ?? '')),
            $lineId > 0 ? $lineId : null,
        );
    }
}
