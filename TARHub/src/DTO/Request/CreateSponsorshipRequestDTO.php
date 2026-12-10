<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;
use App\Utils\MoneyMath;

final readonly class CreateSponsorshipRequestDTO
{
    public function __construct(
        public int $societyId,
        public ?int $budgetId,
        public string $sponsorName,
        public string $sponsorshipType,
        public string $pledgedAmount,
        public string $liaisonEmail,
        public string $bankAccount,
    ) {
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post, int $societyId): self
    {
        $name = trim((string) ($post['sponsor_name'] ?? ''));
        $email = trim((string) ($post['liaison_email'] ?? ''));
        $bank = trim((string) ($post['bank_account'] ?? ''));
        $pledged = MoneyMath::normalize($post['pledged_amount'] ?? '0.00');

        if ($name === '' || $email === '' || $bank === '') {
            throw WebException::unprocessable('Sponsor name, liaison email, and bank account are required.');
        }
        if (MoneyMath::cmp($pledged, '0.00') <= 0) {
            throw WebException::unprocessable('Pledged amount must be greater than RM 0.00.');
        }

        $bid = (int) ($post['budget_id'] ?? 0);
        return new self(
            $societyId,
            $bid > 0 ? $bid : null,
            $name,
            ((string) ($post['sponsorship_type'] ?? 'cash')) === 'in_kind' ? 'in_kind' : 'cash',
            $pledged,
            $email,
            $bank,
        );
    }
}
