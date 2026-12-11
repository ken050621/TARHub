<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Request DTO)
 */

namespace App\DTO\Request;

use App\Entity\Auth\Society;
use App\Exception\WebException;

final readonly class CreateSocietyRequestDTO
{
    public function __construct(
        public int $ownerUserId,
        public string $name,
        public string $description,
        public string $category,
        public bool $submitNow,
        public string $location = Society::DEFAULT_LOCATION,
    ) {
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post, int $ownerUserId): self
    {
        $name = trim((string) ($post['name'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $category = trim((string) ($post['category'] ?? 'Academic & Computing'));
        $location = trim((string) ($post['location'] ?? Society::DEFAULT_LOCATION));
        $submitNow = ((string) ($post['submit_mode'] ?? 'draft')) === 'submit';

        if ($name === '' || $description === '') {
            throw WebException::unprocessable('Society name and description are required.');
        }

        if (!mb_check_encoding($category, 'UTF-8') || mb_strlen($category, 'UTF-8') < 2 || mb_strlen($category, 'UTF-8') > 80) {
            throw WebException::unprocessable('Society category must be between 2 and 80 characters.');
        }

        if ($location === '' || !mb_check_encoding($location, 'UTF-8') || mb_strlen($location, 'UTF-8') > 180) {
            throw WebException::unprocessable('Enter a location of 180 characters or fewer.');
        }

        return new self($ownerUserId, $name, $description, $category !== '' ? $category : 'Technology', $submitNow, $location);
    }
}
