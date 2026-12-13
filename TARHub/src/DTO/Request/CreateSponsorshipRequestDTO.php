<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;
use App\Utils\DataMasker;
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
        $rawBank = (string) ($post['bank_account'] ?? '');
        $pledged = MoneyMath::normalize($post['pledged_amount'] ?? '0.00');

        if ($name === '' || $email === '' || $rawBank === '') {
            throw WebException::unprocessable('Sponsor name, liaison email, and bank account are required.');
        }
        if (!DataMasker::isDigitsOnlyBankAccount($rawBank)) {
            throw WebException::unprocessable('Bank account number must contain digits only (0-9, max 60 digits), with no letters, spaces, or punctuation.');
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
            $rawBank,
        );
    }
}
