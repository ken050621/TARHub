<?php
/** @var callable(mixed): string $e */
/** @var int $code */
/** @var string $message */
?>
<div style="max-width:520px;margin:48px auto;text-align:center;">
    <div class="card">
        <span class="badge badge-danger mono" style="margin-bottom:10px;">HTTP <?= $e($code) ?></span>
        <h1>Something went wrong</h1>
        <p class="muted"><?= $e($message) ?></p>
        <a href="/" class="btn btn-primary" style="margin-top:12px;">Return to Explore</a>
    </div>
</div>
