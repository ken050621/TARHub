<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;

final readonly class RegisterRequestDTO
{
    public function __construct(
        public string $name,
        public string $email,
        public string $studentId,
        public string $password,
    ) {
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post): self
    {
        $name = trim((string) ($post['name'] ?? ''));
        $email = strtolower(trim((string) ($post['email'] ?? '')));
        $studentId = strtoupper(trim((string) ($post['student_id'] ?? '')));
        $password = (string) ($post['password'] ?? '');
        $confirm = (string) ($post['confirm_password'] ?? '');

        if ($name === '') {
            throw WebException::unprocessable('Full name is required.');
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw WebException::unprocessable('Please enter a valid email address.');
        }
        if (strlen($password) < 8) {
            throw WebException::unprocessable('Password must be at least 8 characters.');
        }
        if ($password !== $confirm) {
            throw WebException::unprocessable('Passwords do not match.');
        }
        if ($studentId === '') {
            $studentId = 'TAR' . strtoupper(bin2hex(random_bytes(3)));
        }

        return new self($name, $email, $studentId, $password);
    }
}
