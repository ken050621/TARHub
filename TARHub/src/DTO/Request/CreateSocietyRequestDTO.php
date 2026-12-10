<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;

final readonly class CreateSocietyRequestDTO
{
    public function __construct(
        public int $ownerUserId,
        public string $name,
        public string $description,
        public string $category,
        public bool $submitNow,
    ) {
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post, int $ownerUserId): self
    {
        $name = trim((string) ($post['name'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $category = trim((string) ($post['category'] ?? 'Technology'));
        $submitNow = ((string) ($post['submit_mode'] ?? 'draft')) === 'submit';

        if ($name === '' || $description === '') {
            throw WebException::unprocessable('Society name and description are required.');
        }

        return new self($ownerUserId, $name, $description, $category !== '' ? $category : 'Technology', $submitNow);
    }
}
