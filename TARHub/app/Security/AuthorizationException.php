<?php
/**
 * AuthorizationException
 *
 * Thrown when an authenticated user lacks the required role or ownership to
 * perform a financial action, decrypt sensitive data, or access a receipt.
 * Maps to HTTP 403 Forbidden.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Security;

use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class AuthorizationException extends RuntimeException
{
}
