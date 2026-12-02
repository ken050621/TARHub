<?php
/**
 * AuthenticationException
 *
 * Thrown when a protected financial action or receipt endpoint is requested
 * without an authenticated user session. Maps to HTTP 401 Unauthorized.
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

class AuthenticationException extends RuntimeException
{
}
