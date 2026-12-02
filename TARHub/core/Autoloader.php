<?php
/**
 * TARHub Lightweight PSR-4 Style Project Autoloader
 *
 * Maps Core\* classes to TARHub/core/ and App\* classes to TARHub/app/
 * following the one-class-per-file assignment standard.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class Autoloader
{
    /**
     * Register the class autoloader with SPL.
     */
    public static function register(): void
    {
        spl_autoload_register(static function (string $class): void {
            $prefixes = [
                'Core\\' => TARHUB_ROOT . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR,
                'App\\'  => TARHUB_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR,
            ];

            foreach ($prefixes as $prefix => $baseDir) {
                if (strncmp($class, $prefix, strlen($prefix)) === 0) {
                    $relative = substr($class, strlen($prefix));
                    $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
                    if (is_file($file)) {
                        require_once $file;
                    }
                    return;
                }
            }
        });
    }
}
