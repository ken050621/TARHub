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
    <div class="flash <?= $cls ?>" role="status" data-flash>
        <span class="flash-message"><?= $e($f['message']) ?></span>
        <button type="button" class="flash-dismiss" data-flash-dismiss aria-label="Dismiss notification">&times;</button>
    </div>
<?php endforeach; ?>
