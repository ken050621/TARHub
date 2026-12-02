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
$assetBase = ($baseUrl === '' || $baseUrl === '/') ? '' : $baseUrl;
$homeUrl = $assetBase . '/';
$withChrome = !empty($hasLayout);
?>
<?php if (!$withChrome): ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Page Not Found — TARHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="<?php echo $e($assetBase); ?>/assets/css/tarhub-finance.css" rel="stylesheet" />
</head>
<body class="p-4 p-md-5" style="background:var(--th-canvas,#F6F7F8)">
<?php endif; ?>
<div class="th-card p-5 text-center mx-auto" style="max-width: 560px;">
  <div class="th-kicker mb-2">HTTP 404</div>
  <h1 class="h3 fw-bold mb-2">Page Not Found</h1>
  <p class="text-muted small mb-4">
    The requested route (<code><?php echo $e($requestedPath ?? '/'); ?></code>) is not registered in TARHub.
  </p>
  <a href="<?php echo $e($homeUrl); ?>" class="btn btn-th-primary">Return to TARHub</a>
</div>
<?php if (!$withChrome): ?>
</body>
</html>
<?php endif; ?>
