<?php
/**
 * CsrfValidationException
 *
 * Raised when a mutating financial request lacks a valid CSRF token or uses an
 * unexpected HTTP method. Maps to HTTP 403 Forbidden.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class CsrfValidationException extends RuntimeException
{
}
