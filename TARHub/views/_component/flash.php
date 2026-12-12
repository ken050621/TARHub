<?php
/** @var callable(mixed): string $e */
/** @var list<array{type: string, message: string}> $flashes */
require_once __DIR__ . '/icons.php';
?>
<?php if ($flashes !== []): ?>
    <section class="flash-stack" aria-label="Feedback">
        <?php foreach ($flashes as $flash):
            [$tone, $label, $icon] = match ($flash['type']) {
                'success' => ['success', 'Success', 'check'],
                'error' => ['error', 'Needs attention', 'error'],
                'warning' => ['warning', 'Warning', 'warning'],
                default => ['info', 'Update', 'info'],
            };
        ?>
            <div class="flash flash-<?= $e($tone) ?>" data-flash="<?= $e($tone) ?>">
                <span class="flash-icon"><?= tarhub_icon($icon) ?></span>
                <div class="flash-content" data-flash-content>
                    <strong class="flash-label"><?= $e($label) ?></strong>
                    <p class="flash-message"><?= $e($flash['message']) ?></p>
                </div>
                <button type="button" class="flash-dismiss" data-flash-dismiss aria-label="Dismiss <?= $e(strtolower($label)) ?> message" hidden>
                    <?= tarhub_icon('close') ?>
                </button>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
