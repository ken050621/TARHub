<?php
/** @var callable(mixed): string $e */
/** @var list<array{type: string, message: string}> $flashes */
foreach ($flashes as $f):
    $cls = match ($f['type']) {
        'success' => 'flash-success',
        'error'   => 'flash-error',
        default   => 'flash-info',
    };
?>
    <div class="flash <?= $cls ?>" role="status"><?= $e($f['message']) ?></div>
<?php endforeach; ?>
