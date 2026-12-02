<?php
/**
 * HTTP 404 Not Found View
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$homeUrl = ($baseUrl === '' || $baseUrl === '/') ? '/' : $baseUrl . '/';
?>
<div class="th-card p-5 text-center mx-auto" style="max-width: 560px;">
  <div class="th-kicker mb-2">HTTP 404</div>
  <h1 class="h3 fw-bold mb-2">Page Not Found</h1>
  <p class="text-muted small mb-4">
    The requested route (<code><?php echo $e($requestedPath ?? '/'); ?></code>) is not registered in TARHub.
  </p>
  <a href="<?php echo $e($homeUrl); ?>" class="btn btn-th-primary">Return to TARHub Foundation</a>
</div>
